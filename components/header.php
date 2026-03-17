<?php
// Шапка страницы
if (!function_exists('auth_has_role')) {
    require_once __DIR__ . '/../modules/auth.php';
}
$isLoggedIn = auth_is_logged_in();
$isAdmin = auth_has_role(16);
?>
<header>
    <nav class="header-nav">
        <?php if ($isLoggedIn && auth_has_access('portrait')): ?>
        <a href="list.php">Список портретов</a>
        <a href="index.php">Новый портрет</a>
        <?php endif; ?>
        <?php if ($isLoggedIn && auth_has_access('todo')): ?>
        <a href="tasks.php">Задачи</a>
        <?php endif; ?>
        <?php if ($isAdmin): ?>
        <a href="admin/">Админ</a>
        <?php endif; ?>
        <?php if ($isLoggedIn): ?>
        <a href="logout.php">Выйти (<?php echo htmlspecialchars(auth_current_user()['login']); ?>)</a>
        <?php else: ?>
        <a href="login.php">Вход</a>
        <?php endif; ?>
    </nav>
    <h1>Портрет личности</h1>
    <p class="subtitle">Анкета из 25 параметров для анализа</p>
</header>
