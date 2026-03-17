<?php
/**
 * Создание всех таблиц в БД. Запустить один раз в браузере или из CLI.
 * После успешного создания рекомендуется удалить или ограничить доступ к файлу.
 */

// Данные подключения к БД
$dbHost = 'pg4.sweb.ru';
$dbPort = '5433';
$dbName = 'aaakrasny3';
$dbUser = 'aaakrasny3';
$dbPass = 'Deep_Input123';

// Можно переопределить из config (если есть)
$configPath = dirname(__DIR__) . '/config/local.php';
if (file_exists($configPath)) {
    require $configPath;
    if (defined('DB_HOST')) $dbHost = DB_HOST;
    if (defined('DB_PORT')) $dbPort = DB_PORT;
    if (defined('DB_NAME')) $dbName = DB_NAME;
    if (defined('DB_USER')) $dbUser = DB_USER;
    if (defined('DB_PASS')) $dbPass = DB_PASS;
}

$isCli = php_sapi_name() === 'cli';

function out($msg, $isCli) {
    if ($isCli) {
        echo $msg . "\n";
    } else {
        echo htmlspecialchars($msg) . "<br>\n";
    }
}

try {
    $dsn = "pgsql:host={$dbHost};port={$dbPort};dbname={$dbName};sslmode=require;options=--client_encoding=UTF8";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    out('Ошибка подключения: ' . $e->getMessage(), $isCli);
    exit(1);
}

$run = function ($sql, $ignoreDuplicate = false) use ($pdo, $isCli, &$run) {
    try {
        $pdo->exec($sql);
        return true;
    } catch (PDOException $e) {
        if ($ignoreDuplicate && in_array($e->getCode(), ['42P07', '42710', '42P01'], true)) {
            return true; // уже существует
        }
        out('Ошибка: ' . $e->getMessage(), $isCli);
        return false;
    }
};

if (!$isCli) {
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Создание таблиц</title></head><body><pre>\n";
}

out('Подключение к БД: OK', $isCli);

// Типы ENUM
$run("CREATE TYPE portrait_status AS ENUM ('draft', 'completed')", true);
$run("CREATE TYPE skill_category AS ENUM ('hard', 'soft')", true);
$run("CREATE TYPE institution_type AS ENUM ('school', 'college', 'university', 'course', 'self')", true);
out('Типы ENUM: OK', $isCli);

// Функция updated_at
$run("CREATE OR REPLACE FUNCTION set_updated_at() RETURNS TRIGGER AS \$\$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
\$\$ LANGUAGE plpgsql");
out('Функция set_updated_at: OK', $isCli);

// Таблицы
$run("CREATE TABLE IF NOT EXISTS portraits (
    id SERIAL PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status portrait_status DEFAULT 'draft'
)");
$run("CREATE INDEX IF NOT EXISTS idx_portraits_status ON portraits (status)");
$run("CREATE INDEX IF NOT EXISTS idx_portraits_created ON portraits (created_at)");
$run("DROP TRIGGER IF EXISTS portraits_updated_at ON portraits");
$run("CREATE TRIGGER portraits_updated_at BEFORE UPDATE ON portraits FOR EACH ROW EXECUTE PROCEDURE set_updated_at()");
out('Таблица portraits: OK', $isCli);

$run("CREATE TABLE IF NOT EXISTS portrait_data (
    id SERIAL PRIMARY KEY,
    portrait_id INT NOT NULL REFERENCES portraits(id) ON DELETE CASCADE,
    param_number INT NOT NULL,
    structured_data JSONB,
    free_text TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (portrait_id, param_number)
)");
$run("CREATE INDEX IF NOT EXISTS idx_portrait_data_portrait ON portrait_data (portrait_id)");
$run("CREATE INDEX IF NOT EXISTS idx_portrait_data_param ON portrait_data (param_number)");
$run("DROP TRIGGER IF EXISTS portrait_data_updated_at ON portrait_data");
$run("CREATE TRIGGER portrait_data_updated_at BEFORE UPDATE ON portrait_data FOR EACH ROW EXECUTE PROCEDURE set_updated_at()");
out('Таблица portrait_data: OK', $isCli);

$run("CREATE TABLE IF NOT EXISTS portrait_meetings (
    id SERIAL PRIMARY KEY,
    portrait_id INT NOT NULL REFERENCES portraits(id) ON DELETE CASCADE,
    meeting_date DATE NOT NULL,
    with_whom VARCHAR(255) DEFAULT '',
    description TEXT DEFAULT ''
)");
$run("CREATE INDEX IF NOT EXISTS idx_portrait_meetings_portrait_date ON portrait_meetings (portrait_id, meeting_date)");
out('Таблица portrait_meetings: OK', $isCli);

$run("CREATE TABLE IF NOT EXISTS telegram_subscribers (
    chat_id BIGINT PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
out('Таблица telegram_subscribers: OK', $isCli);

$run("CREATE TABLE IF NOT EXISTS tasks (
    id SERIAL PRIMARY KEY,
    parent_id INT NULL REFERENCES tasks(id) ON DELETE CASCADE,
    title VARCHAR(500) NOT NULL DEFAULT '',
    due_date DATE NULL,
    portrait_id INT NULL REFERENCES portraits(id) ON DELETE SET NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$run("CREATE INDEX IF NOT EXISTS idx_tasks_parent ON tasks (parent_id)");
$run("CREATE INDEX IF NOT EXISTS idx_tasks_due_date ON tasks (due_date)");
$run("CREATE INDEX IF NOT EXISTS idx_tasks_portrait ON tasks (portrait_id)");
$run("DROP TRIGGER IF EXISTS tasks_updated_at ON tasks");
$run("CREATE TRIGGER tasks_updated_at BEFORE UPDATE ON tasks FOR EACH ROW EXECUTE PROCEDURE set_updated_at()");
out('Таблица tasks: OK', $isCli);

$run("CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    login VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role SMALLINT NOT NULL DEFAULT 0 CHECK (role >= 0 AND role <= 16),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$run("CREATE INDEX IF NOT EXISTS idx_users_login ON users (login)");
$run("CREATE INDEX IF NOT EXISTS idx_users_role ON users (role)");
$run("DROP TRIGGER IF EXISTS users_updated_at ON users");
$run("CREATE TRIGGER users_updated_at BEFORE UPDATE ON users FOR EACH ROW EXECUTE PROCEDURE set_updated_at()");
out('Таблица users: OK', $isCli);

$run("CREATE TABLE IF NOT EXISTS languages (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    code VARCHAR(10) NOT NULL UNIQUE
)");
$run("CREATE INDEX IF NOT EXISTS idx_languages_name ON languages (name)");
$run("CREATE TABLE IF NOT EXISTS cities (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    country VARCHAR(100) NOT NULL
)");
$run("CREATE INDEX IF NOT EXISTS idx_cities_name ON cities (name)");
$run("CREATE INDEX IF NOT EXISTS idx_cities_country ON cities (country)");
$run("CREATE TABLE IF NOT EXISTS professions (
    id SERIAL PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    category VARCHAR(100)
)");
$run("CREATE INDEX IF NOT EXISTS idx_professions_name ON professions (name)");
$run("CREATE INDEX IF NOT EXISTS idx_professions_category ON professions (category)");
$run("CREATE TABLE IF NOT EXISTS skills (
    id SERIAL PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    category skill_category NOT NULL
)");
$run("CREATE INDEX IF NOT EXISTS idx_skills_name ON skills (name)");
$run("CREATE INDEX IF NOT EXISTS idx_skills_category ON skills (category)");
$run("CREATE TABLE IF NOT EXISTS educational_institutions (
    id SERIAL PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    type institution_type NOT NULL,
    city VARCHAR(100)
)");
$run("CREATE INDEX IF NOT EXISTS idx_educational_institutions_name ON educational_institutions (name)");
$run("CREATE INDEX IF NOT EXISTS idx_educational_institutions_type ON educational_institutions (type)");
out('Справочники (таблицы): OK', $isCli);

// Начальные данные
$pdo->exec("INSERT INTO languages (name, code) VALUES
('Русский', 'ru'), ('Английский', 'en'), ('Немецкий', 'de'), ('Французский', 'fr'), ('Испанский', 'es'),
('Итальянский', 'it'), ('Китайский', 'zh'), ('Японский', 'ja'), ('Корейский', 'ko'), ('Арабский', 'ar'),
('Португальский', 'pt'), ('Турецкий', 'tr'), ('Польский', 'pl'), ('Чешский', 'cs'), ('Греческий', 'el')
ON CONFLICT (code) DO UPDATE SET name = EXCLUDED.name");

$stmt = $pdo->query("SELECT COUNT(*) FROM cities");
if ((int) $stmt->fetchColumn() === 0) {
    $pdo->exec("INSERT INTO cities (name, country) VALUES
    ('Москва', 'Россия'), ('Санкт-Петербург', 'Россия'), ('Екатеринбург', 'Россия'), ('Новосибирск', 'Россия'),
    ('Казань', 'Россия'), ('Нижний Новгород', 'Россия'), ('Челябинск', 'Россия'), ('Самара', 'Россия'),
    ('Омск', 'Россия'), ('Ростов-на-Дону', 'Россия'), ('Лондон', 'Великобритания'), ('Париж', 'Франция'),
    ('Берлин', 'Германия'), ('Нью-Йорк', 'США'), ('Токио', 'Япония'), ('Пекин', 'Китай')");
}
$stmt = $pdo->query("SELECT COUNT(*) FROM professions");
if ((int) $stmt->fetchColumn() === 0) {
    $pdo->exec("INSERT INTO professions (name, category) VALUES
    ('Программист', 'IT'), ('Дизайнер', 'Creative'), ('Менеджер', 'Management'), ('Врач', 'Healthcare'),
    ('Учитель', 'Education'), ('Инженер', 'Engineering'), ('Бухгалтер', 'Finance'), ('Юрист', 'Legal'),
    ('Маркетолог', 'Marketing'), ('Психолог', 'Healthcare'), ('Переводчик', 'Language'), ('Журналист', 'Media'),
    ('Архитектор', 'Creative'), ('Повар', 'Service'), ('Экономист', 'Finance')");
}
$stmt = $pdo->query("SELECT COUNT(*) FROM skills");
if ((int) $stmt->fetchColumn() === 0) {
    $pdo->exec("INSERT INTO skills (name, category) VALUES
    ('Python', 'hard'), ('JavaScript', 'hard'), ('PHP', 'hard'), ('Java', 'hard'), ('C++', 'hard'),
    ('SQL', 'hard'), ('HTML/CSS', 'hard'), ('React', 'hard'), ('Vue.js', 'hard'), ('Node.js', 'hard'),
    ('Коммуникация', 'soft'), ('Лидерство', 'soft'), ('Работа в команде', 'soft'), ('Тайм-менеджмент', 'soft'),
    ('Креативность', 'soft'), ('Стрессоустойчивость', 'soft'), ('Эмпатия', 'soft'), ('Публичные выступления', 'soft'),
    ('Решение проблем', 'soft'), ('Адаптивность', 'soft')");
}
out('Начальные данные справочников: OK', $isCli);

out('Готово. Все таблицы созданы.', $isCli);

if (!$isCli) {
    echo "</pre><p><a href='" . (dirname($_SERVER['SCRIPT_NAME']) === '/scripts' ? '../' : '') . "'>На главную</a></p></body></html>";
}
