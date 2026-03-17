<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/modules/auth.php';

$error = '';
$login = isset($_POST['login']) ? trim($_POST['login']) : '';

if (auth_is_logged_in()) {
    $return = isset($_GET['return']) ? $_GET['return'] : BASE_URL;
    header('Location: ' . $return, true, 302);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if ($login === '' || $password === '') {
        $error = 'Введите логин и пароль.';
    } elseif (auth_login($login, $password)) {
        $return = isset($_GET['return']) ? $_GET['return'] : BASE_URL;
        header('Location: ' . $return, true, 302);
        exit;
    } else {
        $error = 'Неверный логин или пароль.';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход</title>
    <link rel="stylesheet" href="styles/common.css<?php echo asset_version('styles/common.css'); ?>">
    <link rel="stylesheet" href="styles/components.css<?php echo asset_version('styles/components.css'); ?>">
</head>
<body>
    <div class="container">
        <header>
            <nav class="header-nav">
                <a href="<?php echo htmlspecialchars(BASE_URL); ?>">На главную</a>
            </nav>
            <h1>Вход</h1>
        </header>

        <div class="form-container" style="max-width: 360px; margin: 32px auto;">
            <?php if ($error): ?>
            <p class="form-error" style="color: var(--red); margin-bottom: 12px;"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
            <form method="POST" action="login.php<?php echo isset($_GET['return']) ? '?return=' . urlencode($_GET['return']) : ''; ?>">
                <div class="form-group">
                    <label for="login">Логин</label>
                    <input type="text" id="login" name="login" value="<?php echo htmlspecialchars($login); ?>" autocomplete="username" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary">Войти</button>
            </form>
        </div>
    </div>
</body>
</html>
