-- Таблица доступов пользователей к инструментам (системам).
-- Запись: user_id + system (название системы: todo, meetings, portrait и т.д.).
-- Выполнить: psql -U portrait_user -d portrait_db -p 5433 -f sql/access_migration.pgsql

CREATE TABLE IF NOT EXISTS access (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    system VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, system)
);
CREATE INDEX IF NOT EXISTS idx_access_user ON access (user_id);
CREATE INDEX IF NOT EXISTS idx_access_system ON access (system);

COMMENT ON TABLE access IS 'Доступ пользователя к инструментам (todo, meetings, portrait)';
