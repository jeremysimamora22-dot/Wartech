<?php
// Transaksi dari halaman Kasir (admin): langsung Selesai & Lunas, stok berkurang.
// JSON: { nama, bayar, items:[{id, qty}] }
require_once __DIR__ . '/../helpers.php';
wajib_method('POST');
$admin = wajib_admin();

$in    = input();
$nama  = mb_substr(trim((string) ($in['nama'] ?? '')), 0, 100);
$bayar = bilangan($in['bayar'] ?? 0, 0);
if ($bayar === null) fail('Uang yang diterima tidak valid.');

try {
    $t = buat_transaksi($koneksi, [
        'nama' => $nama !== '' ? $nama : 'Umum', 'telp' => '', 'meja' => '', 'catatan' => '',
        'sumber' => 'kasir', 'metode' => 'tunai', 'status' => 'selesai', 'lunas' => 1, 'bayar' => $bayar,
        'kasir_bayar_wajib' => true, 'user_id' => (int) $admin['id'], 'items' => $in['items'] ?? [],
    ]);
} catch (RuntimeException $e) { fail($e->getMessage(), 422); }

ok(['trx' => $t]);
