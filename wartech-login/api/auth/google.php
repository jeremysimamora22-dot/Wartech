<?php
// Login / daftar lewat akun Google, dipicu oleh tombol "Login dengan Google" milik WarTech (Google Identity Services, token client).
// GET  : mengembalikan Client ID (dipakai login.js untuk mengaktifkan tombol)
// POST : { access_token } -> token DIVERIFIKASI ke Google di server, lalu login / buat akun pelanggan
require_once __DIR__ . '/../helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') ok(['clientId' => GOOGLE_CLIENT_ID]);
wajib_method('POST');
if (GOOGLE_CLIENT_ID === '') fail('Login Google belum diaktifkan (GOOGLE_CLIENT_ID di api/config.php masih kosong).', 503);

function http_get_json(string $url, array $header = []): ?array {
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_HTTPHEADER => $header]);
        $body = curl_exec($c);
        $err  = curl_error($c);
        curl_close($c);
        if ($body === false) throw new RuntimeException('Tidak bisa menghubungi Google: ' . $err);
    } else {
        $ctx  = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true, 'header' => implode("\r\n", $header)]]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) throw new RuntimeException('Tidak bisa menghubungi Google (aktifkan ekstensi curl di php.ini).');
    }
    $j = json_decode($body, true);
    return is_array($j) ? $j : null;
}

$token = (string) (input()['access_token'] ?? '');
if ($token === '' || strlen($token) > 4096) fail('Token Google tidak ditemukan.');

try {
    $info = http_get_json('https://oauth2.googleapis.com/tokeninfo?access_token=' . urlencode($token));
    // Pemeriksaan wajib: token memang untuk aplikasi KITA, belum kedaluwarsa, dan emailnya terverifikasi
    if (!$info || isset($info['error']))                                  fail('Token Google tidak valid atau sudah kedaluwarsa.', 401);
    if (($info['aud'] ?? '') !== GOOGLE_CLIENT_ID)                        fail('Token Google bukan untuk aplikasi ini.', 401);
    if ((int) ($info['expires_in'] ?? 0) <= 0)                            fail('Token Google sudah kedaluwarsa.', 401);
    if (!in_array($info['email_verified'] ?? '', ['true', true], true))   fail('Email Google belum terverifikasi.', 401);
    $email = strtolower(trim($info['email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))                       fail('Email dari Google tidak valid.', 401);
    $profil = http_get_json('https://www.googleapis.com/oauth2/v3/userinfo', ['Authorization: Bearer ' . $token]);   // hanya untuk nama
} catch (RuntimeException $e) { fail($e->getMessage(), 502); }

$s = $koneksi->prepare('SELECT id, nama, email, username, role FROM users WHERE LOWER(email) = ? LIMIT 1');
$s->bind_param('s', $email);
$s->execute();
$u = $s->get_result()->fetch_assoc();

if ($u) {
    // Akun admin sengaja hanya boleh login dengan password
    if ($u['role'] === 'admin') fail('Akun admin harus login dengan username dan password, bukan Google.', 403);
} else {
    $nama = trim((string) ($profil['name'] ?? ''));
    if (mb_strlen($nama) < 2) $nama = strstr($email, '@', true) ?: $email;
    $nama = mb_substr($nama, 0, 100);
    $hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);   // password acak: akun ini hanya masuk lewat Google
    $i = $koneksi->prepare("INSERT INTO users (nama, email, username, password, role) VALUES (?, ?, ?, ?, 'pelanggan')");
    $i->bind_param('ssss', $nama, $email, $email, $hash);
    $i->execute();
    $u = ['id' => $koneksi->insert_id, 'nama' => $nama, 'email' => $email, 'username' => $email, 'role' => 'pelanggan'];
}

session_regenerate_id(true);
$_SESSION['user'] = ['id' => (string) $u['id'], 'nama' => $u['nama'], 'email' => $u['email'], 'username' => $u['username'], 'role' => $u['role']];
ok(['user' => $_SESSION['user']]);
