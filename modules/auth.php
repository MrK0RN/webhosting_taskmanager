<?php
/**
 * Модуль аутентификации.
 * Роль — целое число от 0 до 16 (0 — гость, 16 — суперадмин).
 */

require_once __DIR__ . '/../config/config.php';

/** Минимальная роль для доступа в админку (добавление пользователей и т.д.) */
const AUTH_ADMIN_MIN_ROLE = 16;

/**
 * Проверяет, авторизован ли пользователь.
 */
function auth_is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_login']);
}

/**
 * Возвращает текущего пользователя из сессии или null.
 * При необходимости подгружает данные из БД (role и т.д.).
 */
function auth_current_user() {
    if (!auth_is_logged_in()) {
        return null;
    }
    if (isset($_SESSION['user_role'])) {
        return [
            'id' => (int) $_SESSION['user_id'],
            'login' => $_SESSION['user_login'],
            'role' => (int) $_SESSION['user_role'],
        ];
    }
    try {
        require_once __DIR__ . '/../config/database.php';
        $db = getDB();
        $stmt = $db->prepare("SELECT id, login, role FROM users WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        $row = $stmt->fetch();
        if ($row) {
            $_SESSION['user_role'] = (int) $row['role'];
            return [
                'id' => (int) $row['id'],
                'login' => $row['login'],
                'role' => (int) $row['role'],
            ];
        }
    } catch (Exception $e) {
        error_log('auth_current_user: ' . $e->getMessage());
    }
    return null;
}

/**
 * Проверяет, что у текущего пользователя роль >= $minRole.
 */
function auth_has_role($minRole) {
    $user = auth_current_user();
    return $user !== null && $user['role'] >= $minRole;
}

/**
 * Требует авторизации; иначе редирект на страницу входа.
 */
function auth_require_login($loginUrl = null) {
    if (auth_is_logged_in()) {
        return;
    }
    $loginUrl = $loginUrl ?: (BASE_URL . 'login.php');
    $return = isset($_SERVER['REQUEST_URI']) ? '?return=' . urlencode($_SERVER['REQUEST_URI']) : '';
    header('Location: ' . $loginUrl . $return, true, 302);
    exit;
}

/**
 * Требует роль не ниже AUTH_ADMIN_MIN_ROLE; иначе 403 или редирект на логин.
 */
function auth_require_admin() {
    auth_require_login();
    if (auth_has_role(AUTH_ADMIN_MIN_ROLE)) {
        return;
    }
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>Доступ запрещён</title></head><body><p>Недостаточно прав.</p><p><a href="' . htmlspecialchars(BASE_URL) . '">На главную</a></p></body></html>';
    exit;
}

/**
 * Вход по логину и паролю. Возвращает true при успехе.
 */
function auth_login($login, $password) {
    $login = trim((string) $login);
    if ($login === '') {
        return false;
    }
    try {
        require_once __DIR__ . '/../config/database.php';
        $db = getDB();
        $stmt = $db->prepare("SELECT id, login, password_hash, role FROM users WHERE login = :login");
        $stmt->execute([':login' => $login]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($password, $row['password_hash'])) {
            return false;
        }
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['user_login'] = $row['login'];
        $_SESSION['user_role'] = (int) $row['role'];
        return true;
    } catch (Exception $e) {
        error_log('auth_login: ' . $e->getMessage());
        return false;
    }
}

/**
 * Выход (очистка сессии).
 */
function auth_logout() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], $p['httponly']);
    }
    session_destroy();
}
