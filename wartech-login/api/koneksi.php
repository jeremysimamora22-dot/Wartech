<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $koneksi->set_charset('utf8mb4');
    $koneksi->query("SET time_zone = '" . DB_TZ . "'");
} catch (mysqli_sql_exception $e) {
    fail('Koneksi database gagal' . (DEBUG ? ': ' . $e->getMessage() : '.'), 500);
}
