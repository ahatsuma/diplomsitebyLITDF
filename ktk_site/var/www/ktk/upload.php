<?php
session_start();
if (!isset($_SESSION['user_id'])) { exit; }

$username = $_SESSION['username'];
// Персональная папка пользователя
$upload_dir = 'uploads/' . $username . '/';

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['cloud_file'])) {
    $file = $_FILES['cloud_file'];
    $target_file = $upload_dir . basename($file['name']);

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        header("Location: dashboard.php?success=1");
    }
}
