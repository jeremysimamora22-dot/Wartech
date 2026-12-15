<?php
// Login dengan email ATAU username (P11 session + P12 password_verify)
require_once __DIR__ . '/../helpers.php';
wajib_method('POST');

$in  = input();
$idf = strtolower(trim($in['idf'] ?? ''));
$pw  = (string) ($in['password'] ?? '');

$s = $koneksi->prepare('SELECT id, nama, email, username, password, role FROM users WHERE LOWER(email) = ? OR LOWER(username) = ? LIMIT 1');
$s->bind_param('ss', $idf, $idf);
$s->execute();
$u = $s->get_result()->fetch_assoc();

if ($idf === '' || !$u || !password_verify($pw, $u['password'])) fail('Email/username atau password salah.', 401);

session_regenerate_id(true);
$_SESSION['user'] = ['id' => (string) $u['id'], 'nama' => $u['nama'], 'email' => $u['email'], 'username' => $u['username'], 'role' => $u['role']];
ok(['user' => $_SESSION['user']]);
