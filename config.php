<?php
declare(strict_types=1);

define('APP_NAME', 'Zera-git');
define('BASE_URL', '');
define('DB_HOST', 'localhost');
define('DB_NAME', 'zera_git');
define('DB_USER', 'root');
define('DB_PASS', '');
define('UPLOAD_DIR', __DIR__ . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_BYTES', 10 * 1024 * 1024);

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}
session_name('zeragit_session');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
