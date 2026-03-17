<?php
// Подключение к базе данных (PostgreSQL)

require_once __DIR__ . '/config.php';

// Локальный конфиг для webhosting (скопируйте local.example.php в local.php и заполните)
if (file_exists(__DIR__ . '/local.php')) {
    require_once __DIR__ . '/local.php';
}

// Настройки из local.php, переменных окружения (Docker) или значения по умолчанию
if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: 'pg4.sweb.ru');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'portrait_db');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: 'portrait_user');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') ?: 'portrait_pass');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', getenv('DB_PORT') ?: '5433');
}

class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        try {
            $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";sslmode=require;options=--client_encoding=UTF8";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            $this->ensureMeetingsTable();
            $this->ensureTasksTable();
        } catch (PDOException $e) {
            throw new Exception("Ошибка подключения к базе данных: " . $e->getMessage());
        }
    }

    /** Создаёт таблицу portrait_meetings при первом подключении, если её ещё нет */
    private function ensureMeetingsTable() {
        $sql = "
            CREATE TABLE IF NOT EXISTS portrait_meetings (
                id SERIAL PRIMARY KEY,
                portrait_id INT NOT NULL REFERENCES portraits(id) ON DELETE CASCADE,
                meeting_date DATE NOT NULL,
                with_whom VARCHAR(255) DEFAULT '',
                description TEXT DEFAULT ''
            )
        ";
        $this->connection->exec($sql);
        $this->connection->exec("
            CREATE INDEX IF NOT EXISTS idx_portrait_meetings_portrait_date
            ON portrait_meetings (portrait_id, meeting_date)
        ");
    }

    /** Создаёт таблицу tasks при первом подключении, если её ещё нет */
    private function ensureTasksTable() {
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS tasks (
                id SERIAL PRIMARY KEY,
                parent_id INT NULL REFERENCES tasks(id) ON DELETE CASCADE,
                title VARCHAR(500) NOT NULL DEFAULT '',
                due_date DATE NULL,
                portrait_id INT NULL REFERENCES portraits(id) ON DELETE SET NULL,
                sort_order INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $this->connection->exec("
            CREATE INDEX IF NOT EXISTS idx_tasks_parent ON tasks (parent_id)
        ");
        $this->connection->exec("
            CREATE INDEX IF NOT EXISTS idx_tasks_due_date ON tasks (due_date)
        ");
            $this->connection->exec("
            CREATE INDEX IF NOT EXISTS idx_tasks_portrait ON tasks (portrait_id)
        ");
        $this->ensureUsersTable();
        $this->ensureAccessTable();
    }

    /** Таблица пользователей (логин, хэш пароля, роль 0–16) */
    private function ensureUsersTable() {
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS users (
                id SERIAL PRIMARY KEY,
                login VARCHAR(100) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role SMALLINT NOT NULL DEFAULT 0 CHECK (role >= 0 AND role <= 16),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $this->connection->exec("CREATE INDEX IF NOT EXISTS idx_users_login ON users (login)");
        $this->connection->exec("CREATE INDEX IF NOT EXISTS idx_users_role ON users (role)");
    }

    /** Таблица доступов: user_id + system (todo, meetings, portrait и т.д.) */
    private function ensureAccessTable() {
        $this->connection->exec("
            CREATE TABLE IF NOT EXISTS access (
                id SERIAL PRIMARY KEY,
                user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
                system VARCHAR(50) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (user_id, system)
            )
        ");
        $this->connection->exec("CREATE INDEX IF NOT EXISTS idx_access_user ON access (user_id)");
        $this->connection->exec("CREATE INDEX IF NOT EXISTS idx_access_system ON access (system)");
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }

    private function __clone() {}
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

function getDB() {
    return Database::getInstance()->getConnection();
}
