<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/modules/auth.php';

auth_logout();
header('Location: ' . BASE_URL, true, 302);
exit;
