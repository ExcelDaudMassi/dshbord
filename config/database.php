<?php
// config/database.php
$host = '127.0.0.1';
$db   = 'db_training'; // Nama database yang harus dibuat di MySQL
$user = 'root';
$pass = ''; // Sesuaikan dengan password database local (kosong default XAMPP/Laragon)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
