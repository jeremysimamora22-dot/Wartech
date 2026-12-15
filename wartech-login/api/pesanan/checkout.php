<?php
// Pesanan online dari checkout.html (boleh tanpa login). Harga & stok SELALU divalidasi di server.
// JSON: { nama, telp, meja, catatan, metode:'tunai'|'qris', items:[{id, qty, catatan}] }
require_once __DIR__ . '/../helpers.php';
wajib_method('POST');
$user = user_login();

$in     = input();
$nama   = mb_substr(trim((string) ($in['nama'] ?? '')), 0, 100);
$telp   = trim((string) ($in['telp'] ?? ''));
$metode = $in['metode'] ?? 'tunai';
if (mb_strlen($nama) < 2)                                   fail('Nama minimal 2 karakter.');
if ($telp !== '' && !preg_match('/^[0-9+\-\s]{8,16}$/', $telp)) fail('Nomor telepon tidak valid.');
if (!in_array($metode, ['tunai', 'qris'], true))            fail('Metode pembayaran tidak valid.');

try {
    $t = buat_transaksi($koneksi, [
        'nama' => $nama, 'telp' => $telp, 'meja' => mb_substr(trim((string) ($in['meja'] ?? '')), 0, 40),
        'catatan' => mb_substr(trim((string) ($in['catatan'] ?? '')), 0, 200),
        'sumber' => 'online', 'metode' => $metode, 'status' => 'menunggu', 'lunas' => 0, 'bayar' => 0,
        'user_id' => $user ? (int) $user['id'] : null, 'items' => $in['items'] ?? [],
    ]);
} catch (RuntimeException $e) { fail($e->getMessage(), 422); }

ok(['trx' => $t]);
