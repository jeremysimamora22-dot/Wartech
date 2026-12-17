<?php
// Login Google sudah ditiadakan: akun hanya Kasir/Admin dan Pemilik (dibuat lewat database), tidak ada pendaftaran publik.
require_once __DIR__ . '/../helpers.php';
fail('Login Google sudah ditiadakan.', 410);
