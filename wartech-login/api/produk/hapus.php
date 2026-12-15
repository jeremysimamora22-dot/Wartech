<?php
// Hapus produk (P10 delete). Jika produk sudah pernah dipakai di transaksi, tidak dihapus tetapi dinonaktifkan
// supaya riwayat transaksi tetap utuh. Khusus admin, memakai POST (bukan link GET).
require_once __DIR__ . '/../helpers.php';
wajib_method('POST');
wajib_admin();

$id = bilangan(input()['id'] ?? 0, 1);
if ($id === null) fail('ID produk tidak valid.');

$s = $koneksi->prepare('SELECT gambar FROM produk WHERE id = ?');
$s->bind_param('i', $id);
$s->execute();
$p = $s->get_result()->fetch_assoc();
if (!$p) fail('Produk tidak ditemukan.', 404);

$c = $koneksi->prepare('SELECT COUNT(*) AS n FROM transaksi_item WHERE produk_id = ?');
$c->bind_param('i', $id);
$c->execute();
if ((int) $c->get_result()->fetch_assoc()['n'] > 0) {
    $u = $koneksi->prepare('UPDATE produk SET aktif = 0 WHERE id = ?');
    $u->bind_param('i', $id);
    $u->execute();
    ok(['dinonaktifkan' => true]);
}

$d = $koneksi->prepare('DELETE FROM produk WHERE id = ?');
$d->bind_param('i', $id);
$d->execute();
hapus_upload($p['gambar']);
ok(['dinonaktifkan' => false]);
