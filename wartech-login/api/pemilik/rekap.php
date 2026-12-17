<?php
// Rekap penjualan khusus PEMILIK (hanya baca). Hanya transaksi berstatus Selesai.
// GET: ?jenis=harian|bulanan &dari=YYYY-MM-DD &sampai=YYYY-MM-DD &tahun=YYYY
// Letakkan di: wartech-login/api/pemilik/rekap.php
require_once __DIR__ . '/../helpers.php';
wajib_method('GET');

$u = $_SESSION['user'] ?? null;
if (!$u)                                fail('Silakan login dulu.', 401);
if (($u['role'] ?? '') !== 'pemilik')   fail('Halaman ini khusus pemilik.', 403);

$jenis = ($_GET['jenis'] ?? 'harian') === 'bulanan' ? 'bulanan' : 'harian';
if ($jenis === 'bulanan') {
    $tahun = (int) ($_GET['tahun'] ?? date('Y'));
    if ($tahun < 2000 || $tahun > 2100) $tahun = (int) date('Y');
    $dari = "$tahun-01-01"; $sampai = "$tahun-12-31";
} else {
    $dari   = $_GET['dari']   ?? '';
    $sampai = $_GET['sampai'] ?? '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari))   $dari   = date('Y-m-01');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = date('Y-m-d');
}
$per = $jenis === 'bulanan' ? "DATE_FORMAT(t.created_at, '%Y-%m')" : 'DATE(t.created_at)';
$rentang = "t.status = 'selesai' AND DATE(t.created_at) BETWEEN ? AND ?";

// 1) jumlah transaksi + omzet per periode
$s = $koneksi->prepare("SELECT $per AS k, COUNT(*) AS trx, SUM(t.total) AS omzet FROM transaksi t WHERE $rentang GROUP BY k ORDER BY k");
$s->bind_param('ss', $dari, $sampai);
$s->execute();
$rows = [];
foreach ($s->get_result() as $r) $rows[$r['k']] = ['k' => $r['k'], 'trx' => (int) $r['trx'], 'item' => 0, 'omzet' => (int) $r['omzet']];

// 2) item terjual per periode
$s = $koneksi->prepare("SELECT $per AS k, SUM(ti.qty) AS item FROM transaksi t JOIN transaksi_item ti ON ti.transaksi_id = t.id WHERE $rentang GROUP BY k");
$s->bind_param('ss', $dari, $sampai);
$s->execute();
foreach ($s->get_result() as $r) if (isset($rows[$r['k']])) $rows[$r['k']]['item'] = (int) $r['item'];

// 3) produk terjual (urut dari terbanyak)
$s = $koneksi->prepare("SELECT ti.kode, ti.nama, SUM(ti.qty) AS qty, SUM(ti.qty * ti.harga) AS omzet FROM transaksi t JOIN transaksi_item ti ON ti.transaksi_id = t.id WHERE $rentang GROUP BY ti.kode, ti.nama ORDER BY qty DESC, ti.nama");
$s->bind_param('ss', $dari, $sampai);
$s->execute();
$produk = [];
foreach ($s->get_result() as $r) $produk[] = ['kode' => $r['kode'], 'nama' => $r['nama'], 'qty' => (int) $r['qty'], 'omzet' => (int) $r['omzet']];

ok(['jenis' => $jenis, 'rows' => array_values($rows), 'produk' => $produk]);
