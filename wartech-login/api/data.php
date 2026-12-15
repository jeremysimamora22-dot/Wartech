<?php
// Satu endpoint untuk memuat data halaman: akun yang login, kategori, produk, dan transaksi.
//  - admin     : semua transaksi (500 terbaru) dan semua produk
//  - pelanggan : transaksi miliknya + nomor yang dikirim lewat ?mine= / ?no=
//  - tamu      : hanya nomor yang dikirim lewat ?mine= (dari riwayat di browsernya) / ?no=
require_once __DIR__ . '/helpers.php';
wajib_method('GET');
$user = user_login();
$admin = $user && $user['role'] === 'admin';

$kategori = [];
$r = $koneksi->query('SELECT id, nama FROM kategori ORDER BY id');
while ($k = $r->fetch_assoc()) $kategori[] = ['id' => (string) $k['id'], 'nama' => $k['nama']];

$produk = [];
$r = $koneksi->query('SELECT id, kode, nama, kategori_id, harga, stok, gambar, deskripsi, aktif, unggulan FROM produk' . ($admin ? '' : ' WHERE aktif = 1') . ' ORDER BY id');
while ($p = $r->fetch_assoc()) {
    $produk[] = ['id' => (string) $p['id'], 'kode' => $p['kode'], 'nama' => $p['nama'], 'kategoriId' => (string) $p['kategori_id'],
        'harga' => (int) $p['harga'], 'stok' => (int) $p['stok'], 'gambar' => $p['gambar'], 'deskripsi' => $p['deskripsi'],
        'aktif' => (bool) $p['aktif'], 'unggulan' => (bool) $p['unggulan']];
}

if ($admin) {
    $rows = $koneksi->query('SELECT * FROM transaksi ORDER BY id DESC LIMIT 500')->fetch_all(MYSQLI_ASSOC);
} else {
    $nos = [];
    foreach (array_merge(explode(',', (string) ($_GET['mine'] ?? '')), [(string) ($_GET['no'] ?? '')]) as $n) {
        $n = strtoupper(trim($n));
        if ($n !== '' && preg_match('/^[A-Z0-9-]{6,30}$/', $n)) $nos[$n] = true;
    }
    $nos = array_slice(array_keys($nos), 0, 40);
    $cond = []; $tipe = ''; $par = [];
    if ($user) { $cond[] = 'user_id = ?'; $tipe .= 'i'; $par[] = (int) $user['id']; }
    if ($nos)  { $cond[] = 'nomor IN (' . implode(',', array_fill(0, count($nos), '?')) . ')'; $tipe .= str_repeat('s', count($nos)); array_push($par, ...$nos); }
    $rows = [];
    if ($cond) {
        $s = $koneksi->prepare('SELECT * FROM transaksi WHERE ' . implode(' OR ', $cond) . ' ORDER BY id DESC LIMIT 200');
        $s->bind_param($tipe, ...$par);
        $s->execute();
        $rows = $s->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

ok(['user' => $user, 'kategori' => $kategori, 'produk' => $produk, 'trx' => trx_format($koneksi, $rows), 'qrisDinamis' => QRIS_STATIC !== '']);
