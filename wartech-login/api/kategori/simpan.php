<?php
// Tambah / ubah kategori (admin). JSON: { "id": "3" (kosong = baru), "nama": "Minuman" }
require_once __DIR__ . '/../helpers.php';
wajib_method('POST');
wajib_admin();

$in   = input();
$id   = bilangan($in['id'] ?? 0, 0) ?? 0;
$nama = trim($in['nama'] ?? '');
if ($nama === '')            fail('Nama kategori wajib diisi.');
if (mb_strlen($nama) > 50)   fail('Nama kategori maksimal 50 karakter.');

$d = $koneksi->prepare('SELECT id FROM kategori WHERE nama = ? AND id <> ?');
$d->bind_param('si', $nama, $id);
$d->execute();
if ($d->get_result()->num_rows > 0) fail('Nama kategori sudah ada.', 409);

if ($id > 0) {
    $u = $koneksi->prepare('UPDATE kategori SET nama = ? WHERE id = ?');
    $u->bind_param('si', $nama, $id);
    $u->execute();
} else {
    $i = $koneksi->prepare('INSERT INTO kategori (nama) VALUES (?)');
    $i->bind_param('s', $nama);
    $i->execute();
    $id = $koneksi->insert_id;
}
ok(['kategori' => ['id' => (string) $id, 'nama' => $nama]]);
