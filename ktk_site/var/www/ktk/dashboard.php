<?php
session_start();

// Если пользователь не вошел — отправляем его обратно на страницу логина
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['username'];
$role = $_SESSION['role'];


function getTrueNASSpace($ip, $apiKey) {
    $url = "http://$ip/api/v2.0/pool";
    $ch = curl_init($url);
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $apiKey,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $pools = json_decode($response, true);
    
    if (is_array($pools)) {
        foreach ($pools as $pool) {
            // Ищем именно пул с именем tank, как в консоли
            if (isset($pool['name']) && $pool['name'] === 'tank') {
                
                // Используем ключ 'free', который мы увидели в логах
                if (isset($pool['free'])) {
                    $bytes = $pool['free'];
                    // Переводим байты в ГБ (делим на 1024^3)
                    return round($bytes / (1024 * 1024 * 1024), 2) . " GB";
                }
            }
        }
    }
    
    return "Ошибка данных";
}



function formatSize($bytes) {
    if ($bytes >= 1073741824) {
        return round($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return round($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' B';
    }
}

$tn_ip = '192.168.56.102';
$tn_key = '2-Cucgk2Ivhaytn9d5dxBvAuDg3zjKqUMyQkWjkLlhjrdksjpLPMszZ94WMtP3yGSq';
$free_space = getTrueNASSpace($tn_ip, $tn_key);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>KTK Cloud - Панель управления</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 20px; }
        .user-info { font-weight: bold; color: #333; }
        .logout-btn { background: #dc3545; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; font-size: 14px; }
        .stats-grid { display: flex; gap: 20px; margin-bottom: 20px; }
        .stat-card { flex: 1; background: #e7f1ff; padding: 20px; border-radius: 8px; border-left: 5px solid #007bff; }
        .stat-card h3 { margin: 0 0 5px 0; font-size: 14px; color: #555; }
        .stat-card p { margin: 0; font-size: 22px; font-weight: bold; color: #007bff; }
        .file-list { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .file-list th, .file-list td { text-align: left; padding: 12px; border-bottom: 1px solid #eee; }
        .file-list th { background: #f8f9fa; }
        .admin-panel { background: #fff3cd; padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #ffeeba; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div class="user-info">
            Добро пожаловать, <?php echo htmlspecialchars($username); ?>! 
            <span style="font-weight: normal; color: #888;">(Роль: <?php echo htmlspecialchars($role); ?>)</span>
        </div>
        <a href="logout.php" class="logout-btn">Выход</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Статус хранилища</h3>
            <p>Подключено</p>
        </div>
        <div class="stat-card">
            <h3>Свободное место (TrueNAS)</h3>
            <p><?php echo $free_space; ?></p>
        </div>
    </div>

    <?php if ($role === 'superadmin'): ?>
    <div class="admin-panel">
        <h4>👥 Управление пользователями</h4>
        <form action="create_user.php" method="POST" style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="text" name="new_user" placeholder="Логин" required style="padding: 5px;">
            <input type="password" name="new_pass" placeholder="Пароль" required style="padding: 5px;">
            <select name="new_role" style="padding: 5px;">
                <option value="user">Обычный пользователь</option>
                <option value="superadmin">Супервайзер</option>
            </select>
            <button type="submit" style="background: #856404; color: white; border: none; padding: 5px 15px; border-radius: 4px; cursor: pointer;">Создать</button>
        </form>
    </div>
    <?php endif; ?>

    <h3>🗂 Ваши файлы</h3>
    <table class="file-list">
        <thead>
            <tr>
                <th>Имя файла</th>
                <th>Размер</th>
                <th>Дата</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $base_dir = 'uploads/';
            
            // Логика: админ видит всё, юзер только свою папку
            if ($role === 'superadmin') {
                $folders = glob($base_dir . '*', GLOB_ONLYDIR);
            } else {
                $folders = [ $base_dir . $username ];
            }

            $has_files = false;
            foreach ($folders as $folder) {
                if (is_dir($folder)) {
                    $owner = basename($folder);
                    $files = array_diff(scandir($folder), array('.', '..'));
                    foreach ($files as $file) {
                        $has_files = true;
                        $file_path = $folder . '/' . $file;
                        $size = formatSize(filesize($file_path));
                        $date = date("d.m.Y H:i", filemtime($file_path));
                        
                        echo "<tr>
                                <td>" . htmlspecialchars($file) . " " . ($role === 'superadmin' ? "<small style='color:blue'>($owner)</small>" : "") . "</td>
                                <td>$size</td>
                                <td>$date</td>
                                <td>
                                    <a href='$file_path' download style='color: #28a745; text-decoration: none; margin-right: 10px;'>⬇️</a>
                                    <a href='delete.php?file=" . urlencode($file) . "&owner=" . urlencode($owner) . "' style='color: #dc3545; text-decoration: none;'>❌</a>
                                </td>
                              </tr>";
                    }
                }
            }

            if (!$has_files) {
                echo "<tr><td colspan='4' style='text-align:center; color: #888; padding: 20px;'>Файлов пока нет.</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <hr style="margin-top: 40px; border: 0; border-top: 1px solid #eee;">
    
    <h3>📤 Загрузить новый файл</h3>
    <form action="upload.php" method="POST" enctype="multipart/form-data" style="background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px dashed #007bff;">
        <input type="file" name="cloud_file" required style="margin-bottom: 10px; display: block;">
        <button type="submit" style="background: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: bold;">
            Отправить в облако
        </button>
    </form>
</div>

</body>
</html>
