<?php
/**
 * Создание таблицы access при запуске (для новых установок).
 * Запуск: php scripts/ensure_access_table.php
 * Или в браузере: /scripts/ensure_access_table.php
 *
 * Таблица access создаётся также автоматически при первом обращении к БД (config/database.php).
 * Этот скрипт удобен для явного применения миграции после развёртывания по create_all_tables.pgsql.
 */

$isCli = php_sapi_name() === 'cli';

require_once __DIR__ . '/../config/config.php';
if (file_exists(__DIR__ . '/../config/local.php')) {
    require_once __DIR__ . '/../config/local.php';
}
require_once __DIR__ . '/../config/database.php';

try {
    getDB();
    $msg = 'Таблица access создана или уже существует.';
    if ($isCli) {
        echo $msg . "\n";
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>Миграция</title></head><body><p>' . htmlspecialchars($msg) . '</p></body></html>';
    }
} catch (Exception $e) {
    $err = 'Ошибка: ' . $e->getMessage();
    if ($isCli) {
        fwrite(STDERR, $err . "\n");
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>Ошибка</title></head><body><p>' . htmlspecialchars($err) . '</p></body></html>';
    exit(1);
}
