<?php
// Hapus kategori (admin). Ditolak jika masih dipakai produk.
require_once __DIR__ . '/../helpers.php';
wajib_method('POST');
wajib_admin();

$id = bilangan(input()['id'] ?? 0, 1);
if ($id === null) fail('ID kategori tidak valid.');

$c = $koneksi->prepare('SELECT COUNT(*) AS n FROM produk WHERE kategori_id = ?');
$c->bind_param('i', $id);
$c->execute();
$n = (int) $c->get_result()->fetch_assoc()['n'];
if ($n > 0) fail('Kategori masih dipakai ' . $n . ' produk. Pindahkan atau hapus produknya dulu.', 409);

$d = $koneksi->prepare('DELETE FROM kategori WHERE id = ?');
$d->bind_param('i', $id);
$d->execute();
ok();
