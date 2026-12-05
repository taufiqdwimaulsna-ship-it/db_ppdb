<?php

mysqli_report(MYSQLI_REPORT_OFF);

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'db_ppdb';

$conn = @new mysqli($host, $username, $password, $database);

if ($conn->connect_errno) {
    http_response_code(500);
    exit('Gagal terhubung ke database. Silakan periksa konfigurasi XAMPP dan MySQL.');
}

if (!$conn->set_charset('utf8mb4')) {
    http_response_code(500);
    exit('Gagal mengatur karakter database.');
}
