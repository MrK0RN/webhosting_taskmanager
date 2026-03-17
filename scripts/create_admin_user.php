<?php
/**
 * Создание пользователя-админа с заданными данными.
 * Запуск: в браузере — scripts/create_admin_user.php или из консоли: php scripts/create_admin_user.php
 * После создания рекомендуется удалить или ограничить доступ к файлу.
 */

// Данные подключения к БД (как в create_tables.php)
$dbHost = 'pg4.sweb.ru';
$dbPort = '5433';
$dbName = 'aaakrasny3';
$dbUser = 'aaakrasny3';
$dbPass = 'Deep_Input123';

$configPath = dirname(__DIR__) . '/config/local.php';
if (file_exists($configPath)) {
    require $configPath;
    if (defined('DB_HOST')) $dbHost = DB_HOST;
    if (defined('DB_PORT')) $dbPort = DB_PORT;
    if (defined('DB_NAME')) $dbName = DB_NAME;
    if (defined('DB_USER')) $dbUser = DB_USER;
    if (defined('DB_PASS')) $dbPass = DB_PASS;
}

// Пользователь для создания
$adminLogin    = 'admin';
$adminPassword = 'Gewurtz_Schtraminer78';
$adminRole     = 16;  // максимальная роль (0–16), даёт доступ в админку

$isCli = php_sapi_name() === 'cli';

function out($msg, $isCli) {
    if ($isCli) {
        echo $msg . "\n";
    } else {
        echo htmlspecialchars($msg) . "<br>\n";
    }
}

if (!$isCli) {
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Создание админа</title></head><body><pre>\n";
}

try {
    $dsn = "pgsql:host={$dbHost};port={$dbPort};dbname={$dbName};sslmode=require;options=--client_encoding=UTF8";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    out('Ошибка подключения: ' . $e->getMessage(), $isCli);
    exit(1);
}

$hash = password_hash($adminPassword, PASSWORD_DEFAULT);
$role = max(0, min(16, (int) $adminRole));

try {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE login = :login");
    $stmt->execute([':login' => $adminLogin]);
    $exists = $stmt->fetch();

    if ($exists) {
        $pdo->prepare("UPDATE users SET password_hash = :hash, role = :role WHERE login = :login")
            ->execute([':hash' => $hash, ':role' => $role, ':login' => $adminLogin]);
        out("Пользователь «{$adminLogin}» обновлён (пароль и роль {$role}).", $isCli);
    } else {
        $pdo->prepare("INSERT INTO users (login, password_hash, role) VALUES (:login, :hash, :role)")
            ->execute([':login' => $adminLogin, ':hash' => $hash, ':role' => $role]);
        out("Пользователь «{$adminLogin}» создан с ролью {$role}.", $isCli);
    }

    if ($role < 16) {
        out('Внимание: для входа в раздел «Админ» нужна роль 16. Текущая роль: ' . $role . '.', $isCli);
    }
} catch (PDOException $e) {
    out('Ошибка: ' . $e->getMessage(), $isCli);
    exit(1);
}

if (!$isCli) {
    echo "</pre><p><a href='" . (dirname($_SERVER['SCRIPT_NAME']) === '/scripts' ? '../' : '') . "'>На главную</a></p></body></html>";
}
