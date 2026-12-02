<?php
declare(strict_types=1);

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $configuredPath = getenv('SESSION_SAVE_PATH');
    $savePath = $configuredPath === false || $configuredPath === '' ? sys_get_temp_dir() : $configuredPath;
    if (!is_dir($savePath) || !is_writable($savePath)) {
        throw new RuntimeException('Le répertoire de session PHP est inaccessible.');
    }

    session_save_path($savePath);
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function isAuthenticated(): bool
{
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']);
}

function clearAppSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $parameters = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $parameters['path'], $parameters['domain'], $parameters['secure'], $parameters['httponly']);
    }
    session_destroy();
}
