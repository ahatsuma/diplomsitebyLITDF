<?php
require 'db.php';

$username = 'admin';
$password = 'admin123'; // ПОТОМ СМЕНИШЬ
$role = 'superadmin';
$full_name = 'Главный Администратор';

$hash = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (username, password_hash, role, full_name) VALUES (?, ?, ?, ?)";
$stmt = $pdo->prepare($sql);

try {
    $stmt->execute([$username, $hash, $role, $full_name]);
    echo "Суперадмин успешно создан! Логин: admin, Пароль: admin123";
} catch (Exception $e) {
    echo "Ошибка: " . $e->getMessage();
}
?>
