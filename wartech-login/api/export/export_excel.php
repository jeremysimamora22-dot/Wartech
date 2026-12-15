<?php
// Laporan penjualan ke Excel (P14). Admin. Hanya transaksi berstatus Selesai (sama seperti halaman Laporan).
// Filter: ?dari=2026-12-01&sampai=2026-12-31
require_once __DIR__ . '/../helpers.php';
wajib_method('GET');
wajib_admin();

$dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
$sql = "SELECT nomor, created_at, nama, sumber, metode, total FROM transaksi WHERE status = 'selesai'";
$tipe = ''; $par = [];
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari))   { $sql .= ' AND DATE(created_at) >= ?'; $tipe .= 's'; $par[] = $dari; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) { $sql .= ' AND DATE(created_at) <= ?'; $tipe .= 's'; $par[] = $sampai; }
$sql .= ' ORDER BY id DESC';
$s = $koneksi->prepare($sql);
if ($par) $s->bind_param($tipe, ...$par);
$s->execute();
$hasil = $s->get_result();

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename=Laporan_Penjualan_WarTech.xls');

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
echo "\xEF\xBB\xBF<table border='1'><thead><tr><th>No Transaksi</th><th>Tanggal</th><th>Nama</th><th>Sumber</th><th>Metode</th><th>Total (Rp)</th></tr></thead><tbody>";
$jumlah = 0;
while ($r = $hasil->fetch_assoc()) {
    $jumlah += (int) $r['total'];
    echo '<tr><td>' . $e($r['nomor']) . '</td><td>' . $e($r['created_at']) . '</td><td>' . $e($r['nama']) . '</td><td>' . $e($r['sumber']) .
         '</td><td>' . $e($r['metode']) . '</td><td>' . (int) $r['total'] . '</td></tr>';
}
echo "<tr><td colspan='5'><b>Total omzet</b></td><td><b>$jumlah</b></td></tr></tbody></table>";
exit;
