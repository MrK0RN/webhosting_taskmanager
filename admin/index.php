<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modules/auth.php';

auth_require_admin();

require_once __DIR__ . '/../config/database.php';
$db = getDB();

$message = '';
$error = '';

// Обработка сохранения доступов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_access') {
    $access = isset($_POST['access']) && is_array($_POST['access']) ? $_POST['access'] : [];
    try {
        $stmt = $db->query("SELECT id FROM users");
        $userIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($userIds as $userId) {
            $userId = (int) $userId;
            if ($userId <= 0) continue;
            $db->prepare("DELETE FROM access WHERE user_id = :user_id")->execute([':user_id' => $userId]);
            $systems = isset($access[$userId]) && is_array($access[$userId]) ? $access[$userId] : [];
            foreach ($systems as $system) {
                $system = trim((string) $system);
                if ($system !== '' && in_array($system, AUTH_SYSTEMS, true)) {
                    $db->prepare("INSERT INTO access (user_id, system) VALUES (:user_id, :system)")->execute([':user_id' => $userId, ':system' => $system]);
                }
            }
        }
        $message = 'Доступы обновлены.';
    } catch (Exception $e) {
        $error = 'Ошибка сохранения доступов: ' . $e->getMessage();
    }
}

// Обработка добавления пользователя
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $login = isset($_POST['login']) ? trim($_POST['login']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $role = isset($_POST['role']) ? (int) $_POST['role'] : 0;

    if ($login === '') {
        $error = 'Введите логин.';
    } elseif (strlen($login) > 100) {
        $error = 'Логин слишком длинный.';
    } elseif ($role < 0 || $role > 16) {
        $error = 'Роль должна быть от 0 до 16.';
    } elseif ($password === '' || strlen($password) < 6) {
        $error = 'Пароль не менее 6 символов.';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (login, password_hash, role) VALUES (:login, :hash, :role)");
            $stmt->execute([
                ':login' => $login,
                ':hash' => $hash,
                ':role' => $role,
            ]);
            $message = 'Пользователь «' . htmlspecialchars($login) . '» добавлен.';
        } catch (PDOException $e) {
            if ($e->getCode() == 23505) {
                $error = 'Пользователь с таким логином уже существует.';
            } else {
                $error = 'Ошибка сохранения: ' . $e->getMessage();
            }
        }
    }
}

// Список пользователей
$users = [];
$userAccess = []; // user_id => ['todo', 'meetings', ...]
try {
    $stmt = $db->query("SELECT id, login, role, created_at FROM users ORDER BY id");
    $users = $stmt->fetchAll();
    $stmt = $db->query("SELECT user_id, system FROM access");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $uid = (int) $row['user_id'];
        if (!isset($userAccess[$uid])) $userAccess[$uid] = [];
        $userAccess[$uid][] = $row['system'];
    }
} catch (Exception $e) {
    $error = $error ?: $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ — Пользователи</title>
    <link rel="stylesheet" href="../styles/common.css<?php echo asset_version('../styles/common.css'); ?>">
    <link rel="stylesheet" href="../styles/components.css<?php echo asset_version('../styles/components.css'); ?>">
</head>
<body>
    <div class="container">
        <header>
            <nav class="header-nav">
                <a href="<?php echo htmlspecialchars(BASE_URL); ?>">На главную</a>
                <a href="<?php echo htmlspecialchars(BASE_URL); ?>logout.php">Выйти</a>
            </nav>
            <h1>Админ</h1>
            <p class="subtitle">Управление пользователями</p>
        </header>

        <div class="form-container" style="margin-bottom: 24px;">
            <h2 style="margin-bottom: 20px; font-size: 1.15rem;">Добавить пользователя</h2>
            <?php if ($message): ?>
            <p class="form-success" style="color: var(--gray-800); margin-bottom: 12px;"><?php echo $message; ?></p>
            <?php endif; ?>
            <?php if ($error): ?>
            <p class="form-error" style="color: var(--red); margin-bottom: 12px;"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_user">
                <div class="form-group">
                    <label for="login">Логин</label>
                    <input type="text" id="login" name="login" maxlength="100" required
                           value="<?php echo isset($_POST['login']) ? htmlspecialchars($_POST['login']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" minlength="6" required>
                </div>
                <div class="form-group">
                    <label for="role">Роль (0–16)</label>
                    <input type="number" id="role" name="role" min="0" max="16" value="<?php
                        echo isset($_POST['role']) ? (int) $_POST['role'] : '0';
                    ?>" required>
                    <span class="help-text" style="margin-top: 6px; margin-bottom: 0;">Число от 0 до 16. 0 — гость, 16 — суперадмин (доступ в админку).</span>
                </div>
                <div class="btn-container" style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">Добавить</button>
                </div>
            </form>
        </div>

        <div class="form-container">
            <h2 style="margin-bottom: 20px; font-size: 1.15rem;">Список пользователей и доступ к разделам</h2>
            <p class="help-text" style="margin-bottom: 16px;">Админ (роль 16) имеет доступ ко всем разделам. Остальным отметьте разрешённые: Задачи (todo), Встречи (meetings), Портреты (portrait).</p>
            <?php if (empty($users)): ?>
            <p class="help-text">Пользователей пока нет.</p>
            <?php else: ?>
            <form method="POST" action="">
                <input type="hidden" name="action" value="save_access">
                <table class="list-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--gray-200); text-align: left;">
                            <th style="padding: 10px 12px;">ID</th>
                            <th style="padding: 10px 12px;">Логин</th>
                            <th style="padding: 10px 12px;">Роль</th>
                            <th style="padding: 10px 12px;">Задачи (todo)</th>
                            <th style="padding: 10px 12px;">Встречи (meetings)</th>
                            <th style="padding: 10px 12px;">Портреты (portrait)</th>
                            <th style="padding: 10px 12px;">Создан</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $userAccessList = isset($userAccess) ? $userAccess : [];
                        foreach ($users as $u):
                            $uid = (int) $u['id'];
                            $has = isset($userAccessList[$uid]) ? $userAccessList[$uid] : [];
                            $isAdmin = (int) $u['role'] >= 16;
                        ?>
                        <tr style="border-bottom: 1px solid var(--gray-200);">
                            <td style="padding: 10px 12px;"><?php echo $uid; ?></td>
                            <td style="padding: 10px 12px;"><?php echo htmlspecialchars($u['login']); ?></td>
                            <td style="padding: 10px 12px;"><?php echo (int) $u['role']; ?></td>
                            <td style="padding: 10px 12px;"><?php if ($isAdmin): ?>все<?php else: ?><label><input type="checkbox" name="access[<?php echo $uid; ?>][]" value="todo"<?php echo in_array('todo', $has, true) ? ' checked' : ''; ?>></label><?php endif; ?></td>
                            <td style="padding: 10px 12px;"><?php if ($isAdmin): ?>все<?php else: ?><label><input type="checkbox" name="access[<?php echo $uid; ?>][]" value="meetings"<?php echo in_array('meetings', $has, true) ? ' checked' : ''; ?>></label><?php endif; ?></td>
                            <td style="padding: 10px 12px;"><?php if ($isAdmin): ?>все<?php else: ?><label><input type="checkbox" name="access[<?php echo $uid; ?>][]" value="portrait"<?php echo in_array('portrait', $has, true) ? ' checked' : ''; ?>></label><?php endif; ?></td>
                            <td style="padding: 10px 12px;"><?php echo htmlspecialchars($u['created_at']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="btn-container" style="margin-top: 16px;">
                    <button type="submit" class="btn btn-primary">Сохранить доступы</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
