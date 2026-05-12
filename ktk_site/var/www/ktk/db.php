<?php
$host = 'localhost';
$db   = 'ktk_storage';
$user = 'ktk_user';
$pass = 'ktk_password'; // Тот, что ты указывал при создании юзера в MySQL
$charset = 'utf8mb4';

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     die("Ошибка подключения к базе данных: " . $e->getMessage());
}
?>
