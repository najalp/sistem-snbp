<?php
// Konfigurasi koneksi database.
// Nilai default dapat ditimpa lewat environment variable agar mudah
// digunakan pada server, container, atau script pengujian.
$server = getenv('DB_HOST') ?: 'localhost';
$port = (int) (getenv('DB_PORT') ?: 3306);
$user = getenv('DB_USER') ?: 'mnajimi';
$password = getenv('DB_PASS');
if ($password === false) {
    $password = '';
}
$nama_database = getenv('DB_NAME') ?: 'db_snbp';

try {
    $db = new mysqli($server, $user, $password, $nama_database, $port);
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
