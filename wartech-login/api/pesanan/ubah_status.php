<?php
// Admin mengubah status: menunggu -> diproses -> siap -> selesai (atau batal + alasan, stok kembali).
// JSON: { no, status, alasan }
require_once __DIR__ . '/../helpers.php';
wajib_method('POST');
wajib_admin();

$in = input();
try {
    $t = ubah_status_transaksi($koneksi, trim((string) ($in['no'] ?? '')), (string) ($in['status'] ?? ''), (string) ($in['alasan'] ?? ''));
} catch (RuntimeException $e) { fail($e->getMessage(), 422); }

ok(['trx' => $t]);
