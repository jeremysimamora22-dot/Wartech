<?php
// Pendaftaran akun sudah ditiadakan: akun hanya Kasir/Admin dan Pemilik (dibuat lewat database), tidak ada pendaftaran publik.
require_once __DIR__ . '/../helpers.php';
fail('Pendaftaran akun sudah ditiadakan.', 410);
