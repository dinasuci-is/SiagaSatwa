<?php
date_default_timezone_set('Asia/Jakarta');

// Matikan tampilan error mentah ke layar pengguna saat deploy (log tetap tercatat di server)
ini_set('display_errors', '0');
error_reporting(E_ALL);

// Sesuaikan kredensial database hosting Anda di bawah ini:
$host    = 'localhost';
$db      = 'siagasatwa_db';
$user    = 'root';
$pass    = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_FOUND_ROWS   => true,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'",
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Periksa konfigurasi database pada server.');
}
