<?php
/**
 * Создание первого пользователя-админа (роль 16).
 * Запуск из корня проекта: php scripts/create_first_admin.php [логин] [пароль]
 * Если логин/пароль не переданы — запросит интерактивно.
 */

if (php_sapi_name() !== 'cli') {
    die('Запускайте только из командной строки: php scripts/create_first_admin.php [логин] [пароль]');
}

$root = dirname(__DIR__);
require_once $root . '/config/config.php';
if (file_exists($root . '/config/local.php')) {
    require_once $root . '/config/local.php';
}

if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'pg4.sweb.ru');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'portrait_db');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'portrait_user');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') ?: 'portrait_pass');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '5433');

$login = $argv[1] ?? null;
$password = $argv[2] ?? null;

if ($login === null || $login === '') {
    echo 'Логин: ';
    $login = trim(fgets(STDIN));
}
if ($password === null || $password === '') {
    echo 'Пароль: ';
    $password = trim(fgets(STDIN));
}

if ($login === '' || $password === '') {
    fwrite(STDERR, "Логин и пароль обязательны.\n");
    exit(1);
}

if (strlen($password) < 6) {
    fwrite(STDERR, "Пароль не менее 6 символов.\n");
    exit(1);
}

try {
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";sslmode=require;options=--client_encoding=UTF8";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            login VARCHAR(100) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role SMALLINT NOT NULL DEFAULT 0 CHECK (role >= 0 AND role <= 16),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    if ((int) $stmt->fetchColumn() > 0) {
        fwrite(STDERR, "В БД уже есть пользователи. Добавляйте новых через админку.\n");
        exit(1);
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $st = $pdo->prepare("INSERT INTO users (login, password_hash, role) VALUES (:login, :hash, 16)");
    $st->execute([':login' => $login, ':hash' => $hash]);
    echo "Пользователь «{$login}» с ролью 16 (админ) создан.\n";
} catch (Exception $e) {
    fwrite(STDERR, "Ошибка: " . $e->getMessage() . "\n");
    exit(1);
}
