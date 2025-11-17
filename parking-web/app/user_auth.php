<?php
require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Set session params only if session not started — no output before this!
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_name(SESSION_NAME);
    session_start();
}

function user_logged_in(): bool {
    return !empty($_SESSION['user']['id']);
}

function require_user(): void {
    if (!user_logged_in()) {
        header('Location: ' . APP_URL . '/user/login.php');
        exit;
    }
}

function user_login($id, $name, $email): void {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => $id,
        'name'  => $name,
        'email' => $email,
        'login_at' => time()
    ];
}

function user_logout(): void {
    $_SESSION['user'] = null;
    session_regenerate_id(true);
    session_unset();
    session_destroy();
}
