<?php
require_once __DIR__ . '/../../app/config.php';

// Start session if not active
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name(SESSION_NAME);
    session_start();
}

// Clear all session data
$_SESSION = [];

// Delete the session cookie (recommended even with strict_mode)
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Regenerate and destroy the session
session_regenerate_id(true);
session_destroy();

// Optional: also clear any custom cookies used by the app
// setcookie('remember_me', '', time()-3600, '/', '', false, true);

// Redirect to manager login
header('Location: ' . APP_URL . '../index.php');
exit;
