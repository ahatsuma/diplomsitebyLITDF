<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit; }

$file = basename($_GET['file']);
$owner = $_GET['owner'];

// Запрещаем обычному пользователю удалять чужое
if ($_SESSION['role'] !== 'superadmin' && $_SESSION['username'] !== $owner) {
    exit("У вас нет прав на удаление этого файла");
}

$path = "uploads/" . $owner . "/" . $file;
if (file_exists($path)) {
    unlink($path);
}

header("Location: dashboard.php");
