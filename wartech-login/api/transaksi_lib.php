<?php
// Logika transaksi yang dipakai checkout (online) dan kasir. Bentuk JSON sama persis dengan yang
// dipakai frontend (no, tanggal, nama, items[], lunas, stokKembali, ...).

const ALUR_STATUS = ['menunggu' => ['diproses', 'batal'], 'diproses' => ['siap', 'batal'], 'siap' => ['selesai', 'batal']];

function trx_format(mysqli $db, array $rows): array {
    if (!$rows) return [];
    $ids = implode(',', array_map(fn($r) => (int) $r['id'], $rows));   // angka dari database, aman
    $peta = [];
    $q = $db->query("SELECT transaksi_id, produk_id, kode, nama, harga, qty, catatan FROM transaksi_item WHERE transaksi_id IN ($ids) ORDER BY id");
    while ($d = $q->fetch_assoc()) {
        $peta[$d['transaksi_id']][] = [
            'id' => $d['produk_id'] === null ? '' : (string) $d['produk_id'], 'kode' => $d['kode'], 'nama' => $d['nama'],
            'harga' => (int) $d['harga'], 'qty' => (int) $d['qty'], 'catatan' => $d['catatan'],
        ];
    }
    $out = [];
    foreach ($rows as $r) {
        $t = [
            'no' => $r['nomor'], 'tanggal' => date('c', strtotime($r['created_at'])), 'nama' => $r['nama'], 'telp' => $r['telp'],
            'meja' => $r['meja'], 'catatan' => $r['catatan'], 'sumber' => $r['sumber'], 'metode' => $r['metode'], 'status' => $r['status'],
            'lunas' => (bool) $r['lunas'], 'total' => (int) $r['total'], 'items' => $peta[$r['id']] ?? [],
            'stokKembali' => (bool) $r['stok_kembali'], 'userId' => $r['user_id'] === null ? null : (string) $r['user_id'],
            'alasan' => $r['alasan'], 'bayar' => (int) $r['bayar'],
        ];
        if (QRIS_STATIC !== '' && $r['metode'] === 'qris' && !$r['lunas'] && $r['status'] !== 'batal') {
            $t['qris'] = qris_dinamis(QRIS_STATIC, (int) $r['total']);
        }
        $out[] = $t;
    }
    return $out;
}
function trx_ambil(mysqli $db, string $nomor): ?array {
    $s = $db->prepare('SELECT * FROM transaksi WHERE nomor = ?');
    $s->bind_param('s', $nomor);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    return $r ? trx_format($db, [$r])[0] : null;
}

/* Membuat transaksi. $o: nama, telp, meja, catatan, sumber (kasir|online), metode (tunai|qris),
   status, lunas, bayar, user_id, items:[{id, qty, catatan}]. Melempar RuntimeException jika tidak valid. */
function buat_transaksi(mysqli $db, array $o): array {
    $items = $o['items'] ?? [];
    if (!is_array($items) || !$items) throw new RuntimeException('Pilih minimal satu item.');

    $gabung = [];
    foreach ($items as $it) {
        $id  = bilangan($it['id'] ?? 0, 1);
        $qty = bilangan($it['qty'] ?? 0, 1);
        if ($id === null) throw new RuntimeException('Ada menu yang sudah tidak tersedia.');
        if ($qty === null || $qty > 1000) throw new RuntimeException('Jumlah harus bilangan bulat lebih dari 0.');
        $gabung[$id]['qty'] = ($gabung[$id]['qty'] ?? 0) + $qty;
        if (!isset($gabung[$id]['catatan'])) $gabung[$id]['catatan'] = mb_substr(trim((string) ($it['catatan'] ?? '')), 0, 120);
    }
    ksort($gabung); // urutan kunci konsisten -> menghindari deadlock

    $db->begin_transaction();
    try {
        $baris = []; $total = 0;
        $sp = $db->prepare('SELECT id, kode, nama, harga, stok, aktif FROM produk WHERE id = ? FOR UPDATE');
        $su = $db->prepare('UPDATE produk SET stok = stok - ? WHERE id = ?');
        foreach ($gabung as $id => $g) {
            $sp->bind_param('i', $id);
            $sp->execute();
            $p = $sp->get_result()->fetch_assoc();
            if (!$p || !$p['aktif']) throw new RuntimeException('Ada menu yang sudah tidak tersedia.');
            if ($g['qty'] > $p['stok']) throw new RuntimeException('Stok ' . $p['nama'] . ' tidak cukup (tersisa ' . $p['stok'] . ').');
            $total += (int) $p['harga'] * $g['qty'];
            $baris[] = [(int) $p['id'], $p['kode'], $p['nama'], (int) $p['harga'], $g['qty'], $g['catatan']];
            $su->bind_param('ii', $g['qty'], $id);
            $su->execute();
        }
        if (!empty($o['kasir_bayar_wajib']) && $o['bayar'] < $total) throw new RuntimeException('Uang yang diterima kurang dari total.');

        $nomor = ''; $trxId = 0;
        $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        for ($i = 0; $i < 6 && !$trxId; $i++) {
            $acak = '';
            for ($k = 0; $k < 5; $k++) $acak .= $abjad[random_int(0, strlen($abjad) - 1)];
            $nomor = 'TRX-' . date('Ymd') . '-' . $acak;
            try {
                $ins = $db->prepare('INSERT INTO transaksi (nomor, user_id, nama, telp, meja, catatan, sumber, metode, status, lunas, total, bayar) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
                $ins->bind_param('sisssssssiii', $nomor, $o['user_id'], $o['nama'], $o['telp'], $o['meja'], $o['catatan'],
                    $o['sumber'], $o['metode'], $o['status'], $o['lunas'], $total, $o['bayar']);
                $ins->execute();
                $trxId = $db->insert_id;
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() !== 1062) throw $e;   // 1062 = nomor kebetulan kembar, coba lagi
            }
        }
        if (!$trxId) throw new RuntimeException('Gagal membuat nomor transaksi, coba lagi.');

        $ii = $db->prepare('INSERT INTO transaksi_item (transaksi_id, produk_id, kode, nama, harga, qty, catatan) VALUES (?,?,?,?,?,?,?)');
        foreach ($baris as [$pid, $kode, $nama, $harga, $qty, $cat]) {
            $ii->bind_param('iissiis', $trxId, $pid, $kode, $nama, $harga, $qty, $cat);
            $ii->execute();
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    return trx_ambil($db, $nomor);
}

/* Ubah status sesuai alur. 'batal' wajib beralasan & mengembalikan stok (sekali saja). */
function ubah_status_transaksi(mysqli $db, string $nomor, string $status, string $alasan): array {
    $db->begin_transaction();
    try {
        $s = $db->prepare('SELECT id, status, stok_kembali FROM transaksi WHERE nomor = ? FOR UPDATE');
        $s->bind_param('s', $nomor);
        $s->execute();
        $t = $s->get_result()->fetch_assoc();
        if (!$t) throw new RuntimeException('Transaksi tidak ditemukan.');
        if (!in_array($status, ALUR_STATUS[$t['status']] ?? [], true)) throw new RuntimeException('Perubahan status tidak valid.');

        if ($status === 'batal') {
            $alasan = mb_substr(trim($alasan), 0, 120);
            if ($alasan === '') throw new RuntimeException('Alasan pembatalan wajib diisi.');
            if (!$t['stok_kembali']) {
                $k = $db->prepare('UPDATE produk p JOIN transaksi_item i ON i.produk_id = p.id SET p.stok = p.stok + i.qty WHERE i.transaksi_id = ?');
                $k->bind_param('i', $t['id']);
                $k->execute();
            }
            $u = $db->prepare("UPDATE transaksi SET status = 'batal', alasan = ?, stok_kembali = 1 WHERE id = ?");
            $u->bind_param('si', $alasan, $t['id']);
        } elseif ($status === 'selesai') {
            $u = $db->prepare("UPDATE transaksi SET status = 'selesai', lunas = 1 WHERE id = ?");
            $u->bind_param('i', $t['id']);
        } else {
            $u = $db->prepare('UPDATE transaksi SET status = ? WHERE id = ?');
            $u->bind_param('si', $status, $t['id']);
        }
        $u->execute();
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
    return trx_ambil($db, $nomor);
}
