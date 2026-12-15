<?php
// Pengaturan dasar WarTech.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'wartech');

date_default_timezone_set('Asia/Jakarta');   // WIB (Batam)
define('DB_TZ', '+07:00');

// true = pesan error server ditampilkan (cocok untuk belajar). Ganti false saat dipakai sungguhan.
define('DEBUG', true);

// Upload (P13): foto produk
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('UPLOAD_WEB',  'api/uploads');          // path relatif dari folder wartech-login
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);   // 2 MB

// QRIS dinamis (OPSIONAL). Scan gambar QRIS toko dengan pembaca QR biasa, tempel teks hasilnya (diawali 000201...)
// di antara tanda kutip. Jika diisi, QR di halaman pesanan otomatis berisi nominal pesanan.
// Jika dikosongkan, halaman pesanan tetap memakai gambar img/qris.png seperti sebelumnya.
define('QRIS_STATIC', '');

// Login dengan Google (OPSIONAL). Isi dengan Client ID dari Google Cloud Console, contoh:
// '1234567890-abcdefg.apps.googleusercontent.com'. Kosong = tombol Google tidak aktif.
// Client ID boleh publik; JANGAN pernah menaruh Client Secret di sini (tidak dibutuhkan).
define('GOOGLE_CLIENT_ID', '222613274644-in8jmkllifvh13httvo1mrb0m7ka3poj.apps.googleusercontent.com');
