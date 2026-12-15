<?php
// Laporan penjualan ke PDF (P14, library FPDF). Admin. Filter: ?dari=...&sampai=...
// Letakkan folder fpdf di: wartech-login/api/fpdf/fpdf.php
require_once __DIR__ . '/../helpers.php';
wajib_method('GET');
wajib_admin();

$fpdfPath = __DIR__ . '/../fpdf/fpdf.php';
if (!is_file($fpdfPath)) fail('Library FPDF belum ada. Salin folder fpdf (dari praktikum P14) ke api/fpdf/.', 500);
require_once $fpdfPath;

function t(string $s): string { return iconv('UTF-8', 'windows-1252//TRANSLIT', $s) ?: $s; } // FPDF memakai Latin-1

class LaporanPDF extends FPDF {
    public string $periode = '';
    function Header() {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 8, 'Laporan Penjualan WarTech', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 6, t($this->periode), 0, 1, 'C');
        $this->Ln(3);
        $this->SetFont('Arial', 'B', 10);
        $this->SetFillColor(230, 230, 230);
        foreach ([[42, 'No Transaksi'], [36, 'Tanggal'], [44, 'Nama'], [18, 'Sumber'], [16, 'Metode'], [34, 'Total (Rp)']] as [$w, $h]) {
            $this->Cell($w, 8, $h, 1, 0, 'C', true);
        }
        $this->Ln();
    }
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Halaman ' . $this->PageNo(), 0, 0, 'C');
    }
}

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

$pdf = new LaporanPDF();
$pdf->periode = ($dari || $sampai) ? 'Periode: ' . ($dari ?: '...') . ' s/d ' . ($sampai ?: '...') : 'Semua periode';
$pdf->AddPage();
$pdf->SetFont('Arial', '', 9);
$jumlah = 0;
while ($r = $hasil->fetch_assoc()) {
    $jumlah += (int) $r['total'];
    $pdf->Cell(42, 7, $r['nomor'], 1);
    $pdf->Cell(36, 7, $r['created_at'], 1);
    $pdf->Cell(44, 7, t(mb_substr($r['nama'], 0, 22)), 1);
    $pdf->Cell(18, 7, $r['sumber'], 1, 0, 'C');
    $pdf->Cell(16, 7, $r['metode'], 1, 0, 'C');
    $pdf->Cell(34, 7, number_format((int) $r['total'], 0, ',', '.'), 1, 1, 'R');
}
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(156, 8, 'Total omzet', 1, 0, 'R');
$pdf->Cell(34, 8, number_format($jumlah, 0, ',', '.'), 1, 1, 'R');

$pdf->Output('I', 'Laporan_Penjualan_WarTech.pdf');
