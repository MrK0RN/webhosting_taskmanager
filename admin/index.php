<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../modules/auth.php';

auth_require_admin();

require_once __DIR__ . '/../config/database.php';
$db = getDB();

$message = '';
$error = '';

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
try {
    $stmt = $db->query("SELECT id, login, role, created_at FROM users ORDER BY id");
    $users = $stmt->fetchAll();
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
            <h2 style="margin-bottom: 20px; font-size: 1.15rem;">Список пользователей</h2>
            <?php if (empty($users)): ?>
            <p class="help-text">Пользователей пока нет.</p>
            <?php else: ?>
            <table class="list-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--gray-200); text-align: left;">
                        <th style="padding: 10px 12px;">ID</th>
                        <th style="padding: 10px 12px;">Логин</th>
                        <th style="padding: 10px 12px;">Роль</th>
                        <th style="padding: 10px 12px;">Создан</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr style="border-bottom: 1px solid var(--gray-200);">
                        <td style="padding: 10px 12px;"><?php echo (int) $u['id']; ?></td>
                        <td style="padding: 10px 12px;"><?php echo htmlspecialchars($u['login']); ?></td>
                        <td style="padding: 10px 12px;"><?php echo (int) $u['role']; ?></td>
                        <td style="padding: 10px 12px;"><?php echo htmlspecialchars($u['created_at']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
