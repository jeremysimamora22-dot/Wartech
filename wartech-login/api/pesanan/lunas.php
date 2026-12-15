<?php
// Admin menandai pembayaran QRIS sudah lunas. JSON: { no }
require_once __DIR__ . '/../helpers.php';
wajib_method('POST');
wajib_admin();

$no = trim((string) (input()['no'] ?? ''));
$t = trx_ambil($koneksi, $no);
if (!$t)                    fail('Transaksi tidak ditemukan.', 404);
if ($t['status'] === 'batal') fail('Transaksi sudah dibatalkan.', 422);

$u = $koneksi->prepare('UPDATE transaksi SET lunas = 1 WHERE nomor = ?');
$u->bind_param('s', $no);
$u->execute();
ok(['trx' => trx_ambil($koneksi, $no)]);
