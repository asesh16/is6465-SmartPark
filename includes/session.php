<?php
// SmartPark shared session and login state.

function sp_app_base_path(): string
{
    $scriptDirectory = dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/'));

    if ($scriptDirectory === '/' || $scriptDirectory === '.' || $scriptDirectory === '\\') {
        return '';
    }

    $segments = array_filter(explode('/', trim($scriptDirectory, '/')), 'strlen');

    return str_repeat('../', count($segments));
}

function sp_destroy_session(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $cookieParams = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookieParams['path'],
            'domain' => $cookieParams['domain'],
            'secure' => $cookieParams['secure'],
            'httponly' => $cookieParams['httponly'],
            'samesite' => $cookieParams['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && strtolower($_SERVER['HTTPS']) !== 'off';

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

if (isset($_SESSION['user'])) {
    $lastActivity = $_SESSION['last_activity'] ?? 0;

    if (!is_numeric($lastActivity) || time() - (int) $lastActivity > 1800) {
        sp_destroy_session();
        header('Location: ' . sp_app_base_path() . 'login.php?timeout=1');
        exit;
    }

    $_SESSION['last_activity'] = time();
}

$currentUser = $_SESSION['user'] ?? null;
$currentRole = $currentUser['role'] ?? 'guest';
$isLotManager = ($currentRole === 'manager');

function current_user_id(): ?int
{
    return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
}
