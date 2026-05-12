<?php
session_start();
require 'db.php';

if ($_SESSION['role'] !== 'superadmin') { exit("Нет прав"); }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['new_user'];
    $pass = password_hash($_POST['new_pass'], PASSWORD_DEFAULT);
    $role = $_POST['new_role'];

    $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, full_name) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$user, $pass, $role, $user])) {
        header("Location: dashboard.php?user_created=1");
    } else {
        echo "Ошибка: возможно, такой логин уже есть.";
    }
}
