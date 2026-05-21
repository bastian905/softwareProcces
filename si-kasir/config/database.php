<?php

$host = 'localhost';
$port = 3306;
$dbname = 'db_majujaya';
$username = 'root';
$password = 'root123';
$charset = 'utf8';

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

try {
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    die('Koneksi database gagal. Periksa konfigurasi PDO dan pastikan MySQL berjalan. Detail: ' . $e->getMessage());
}

return $pdo;