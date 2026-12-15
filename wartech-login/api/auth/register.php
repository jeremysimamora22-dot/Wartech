<?php
// Daftar akun pelanggan (P12: password_hash). Role selalu 'pelanggan', tidak pernah diambil dari input.
// Setelah berhasil, langsung login (sama seperti perilaku frontend sebelumnya).
require_once __DIR__ . '/../helpers.php';
wajib_method('POST');

$in    = input();
$nama  = trim($in['nama'] ?? '');
$email = strtolower(trim($in['email'] ?? ''));
$pass  = (string) ($in['password'] ?? '');

if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) fail('Nama minimal 2 karakter.');
if (!filter_var($email, FILTER_VALIDATE_EMAIL))     fail('Email tidak valid.');
if (strlen($pass) < 6)                              fail('Password minimal 6 karakter.');

// Validasi data ganda (P14)
$cek = $koneksi->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
$cek->bind_param('ss', $email, $email);
$cek->execute();
if ($cek->get_result()->num_rows > 0) fail('Email sudah terdaftar.', 409);

$hash = password_hash($pass, PASSWORD_DEFAULT);
$ins  = $koneksi->prepare("INSERT INTO users (nama, email, username, password, role) VALUES (?, ?, ?, ?, 'pelanggan')");
$ins->bind_param('ssss', $nama, $email, $email, $hash);
$ins->execute();

session_regenerate_id(true);
$_SESSION['user'] = ['id' => (string) $koneksi->insert_id, 'nama' => $nama, 'email' => $email, 'username' => $email, 'role' => 'pelanggan'];
ok(['user' => $_SESSION['user']]);
