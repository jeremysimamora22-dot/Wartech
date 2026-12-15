<?php
// Fungsi bantu yang dipakai semua endpoint. Cukup: require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
session_start();

/* ---------- Respons JSON ---------- */
function respond(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function fail(string $pesan, int $code = 400): void { respond(['ok' => false, 'pesan' => $pesan], $code); }
function ok(array $data = []): void { respond(['ok' => true] + $data); }

set_exception_handler(function (Throwable $e) {
    error_log($e);
    fail('Terjadi kesalahan di server' . (DEBUG ? ': ' . $e->getMessage() : '.'), 500);
});

/* ---------- Input & akses ---------- */
function wajib_method(string $m): void {
    if ($_SERVER['REQUEST_METHOD'] !== $m) fail('Method harus ' . $m . '.', 405);
}
function input(): array {
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false) {
        $j = json_decode(file_get_contents('php://input'), true);
        return is_array($j) ? $j : [];
    }
    return $_POST;
}
function user_login(): ?array { return $_SESSION['user'] ?? null; }
function wajib_login(): array {
    if (empty($_SESSION['user'])) fail('Silakan login dulu.', 401);
    return $_SESSION['user'];
}
function wajib_admin(): array {
    $u = wajib_login();
    if ($u['role'] !== 'admin') fail('Khusus admin.', 403);
    return $u;
}
function bilangan(mixed $v, int $min = 0): ?int {
    $r = filter_var(is_string($v) ? trim($v) : $v, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
    return $r === false ? null : $r;
}

/* ---------- Upload file (P13) ---------- */
// Validasi ukuran + tipe asli file (bukan cuma ekstensi), nama diacak, mengembalikan path web.
function simpan_upload(array $file, string $subfolder, int $maxBytes = MAX_UPLOAD_BYTES): string {
    $izin = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        fail('Upload file gagal (kode ' . ($file['error'] ?? '?') . ').');
    }
    if ($file['size'] > $maxBytes) fail('Ukuran gambar maksimal ' . round($maxBytes / 1048576, 1) . ' MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($izin[$mime])) fail('File harus berupa gambar JPG, PNG, atau WEBP.');
    $nama = bin2hex(random_bytes(8)) . '.' . $izin[$mime];
    $dir  = UPLOAD_DIR . '/' . $subfolder;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $nama)) fail('Gagal menyimpan file.', 500);
    return UPLOAD_WEB . '/' . $subfolder . '/' . $nama;
}
// Hapus file hanya jika berada di folder uploads (gambar bawaan di folder img/ tidak disentuh)
function hapus_upload(?string $path): void {
    if (!$path || strpos($path, UPLOAD_WEB . '/') !== 0) return;
    $real = realpath(UPLOAD_DIR . '/' . substr($path, strlen(UPLOAD_WEB) + 1));
    $base = realpath(UPLOAD_DIR);
    if ($real && $base && strpos($real, $base) === 0 && is_file($real)) unlink($real);
}

/* ---------- QRIS dinamis (opsional, lihat QRIS_STATIC di config.php) ---------- */
// Format QRIS = deretan TLV: tag(2) + panjang(2) + isi. CRC16-CCITT di akhir (tag 63).
function qris_crc16(string $s): string {
    $crc = 0xFFFF;
    for ($i = 0, $n = strlen($s); $i < $n; $i++) {
        $crc ^= ord($s[$i]) << 8;
        for ($b = 0; $b < 8; $b++) {
            $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
            $crc &= 0xFFFF;
        }
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}
function qris_parse(string $s): array {
    $out = []; $i = 0; $n = strlen($s);
    while ($i + 4 <= $n) {
        $tag = substr($s, $i, 2);
        $len = (int) substr($s, $i + 2, 2);
        $val = substr($s, $i + 4, $len);
        if (strlen($val) !== $len) return [];
        $out[] = [$tag, $val];
        $i += 4 + $len;
    }
    return $i === $n ? $out : [];
}
// Ubah QRIS statis milik toko menjadi QRIS dinamis berisi nominal (tag 01 = 12, tag 54 = nominal)
function qris_dinamis(string $static, int $nominal): ?string {
    $tags = qris_parse(trim($static));
    if (!$tags) return null;
    $baru = [];
    foreach ($tags as [$t, $v]) {
        if ($t === '63' || $t === '54') continue;
        if ($t === '01') $v = '12';
        $baru[] = [$t, $v];
    }
    $baru[] = ['54', (string) $nominal];
    usort($baru, fn($a, $b) => strcmp($a[0], $b[0]));
    $body = '';
    foreach ($baru as [$t, $v]) $body .= $t . str_pad((string) strlen($v), 2, '0', STR_PAD_LEFT) . $v;
    $body .= '6304';
    return $body . qris_crc16($body);
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/transaksi_lib.php';
