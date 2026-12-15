<?php
// Tambah / ubah produk (P9 insert, P10 update, P13 upload gambar, P14 cek kode ganda). Khusus admin.
// multipart/form-data: id (kosong = baru), kode, nama, kategoriId, harga, stok, deskripsi, gambar (teks path/URL),
//                      file (upload gambar, opsional), aktif (1/0), unggulan (1/0)
require_once __DIR__ . '/../helpers.php';
wajib_method('POST');
wajib_admin();

$id        = bilangan($_POST['id'] ?? 0, 0) ?? 0;
$kode      = trim($_POST['kode'] ?? '');
$nama      = trim($_POST['nama'] ?? '');
$katId     = bilangan($_POST['kategoriId'] ?? '', 1);
$harga     = bilangan($_POST['harga'] ?? '', 0);
$stok      = bilangan($_POST['stok'] ?? '', 0);
$deskripsi = mb_substr(trim($_POST['deskripsi'] ?? ''), 0, 255);
$gambarTxt = trim($_POST['gambar'] ?? '');
$aktif     = ($_POST['aktif'] ?? '1') === '1' ? 1 : 0;
$unggulan  = ($_POST['unggulan'] ?? '0') === '1' ? 1 : 0;

if ($katId === null)                         fail('Tambahkan kategori dulu di menu Kategori.');
if ($kode === '' || mb_strlen($kode) > 30)   fail('Kode produk wajib diisi (maks. 30 karakter).');
if ($nama === '' || mb_strlen($nama) > 100)  fail('Nama produk wajib diisi.');
if ($harga === null)                         fail('Harga harus bilangan bulat 0 atau lebih.');
if ($stok === null)                          fail('Stok harus bilangan bulat 0 atau lebih.');

$k = $koneksi->prepare('SELECT id FROM kategori WHERE id = ?');
$k->bind_param('i', $katId);
$k->execute();
if ($k->get_result()->num_rows === 0) fail('Kategori tidak ditemukan.');

$d = $koneksi->prepare('SELECT id FROM produk WHERE kode = ? AND id <> ?');
$d->bind_param('si', $kode, $id);
$d->execute();
if ($d->get_result()->num_rows > 0) fail('Kode sudah dipakai produk lain.', 409);

$lama = null;
if ($id > 0) {
    $s = $koneksi->prepare('SELECT gambar FROM produk WHERE id = ?');
    $s->bind_param('i', $id);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if (!$row) fail('Produk tidak ditemukan.', 404);
    $lama = $row['gambar'];
}

// Gambar: file upload menang; kalau tidak ada, pakai teks path/URL yang aman
if (isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
    $gambar = simpan_upload($_FILES['file'], 'produk');
} elseif ($gambarTxt === '') {
    $gambar = '';
} elseif (strpos($gambarTxt, '..') === false && preg_match('~^(img/[\w\-./ ]+|api/uploads/produk/[\w\-.]+|https?://\S+)$~i', $gambarTxt)) {
    $gambar = $gambarTxt;
} else {
    fail('Alamat gambar tidak valid. Pakai upload file, path img/..., atau URL https://...');
}

if ($id > 0) {
    $u = $koneksi->prepare('UPDATE produk SET kode=?, nama=?, kategori_id=?, harga=?, stok=?, gambar=?, deskripsi=?, aktif=?, unggulan=? WHERE id=?');
    $u->bind_param('ssiiissiii', $kode, $nama, $katId, $harga, $stok, $gambar, $deskripsi, $aktif, $unggulan, $id);
    $u->execute();
    if ($lama !== null && $lama !== $gambar) hapus_upload($lama);
} else {
    $i = $koneksi->prepare('INSERT INTO produk (kode, nama, kategori_id, harga, stok, gambar, deskripsi, aktif, unggulan) VALUES (?,?,?,?,?,?,?,?,?)');
    $i->bind_param('ssiiissii', $kode, $nama, $katId, $harga, $stok, $gambar, $deskripsi, $aktif, $unggulan);
    $i->execute();
    $id = $koneksi->insert_id;
}
ok(['id' => (string) $id, 'gambar' => $gambar]);
