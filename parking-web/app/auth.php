<?php
require_once __DIR__ . '/config.php';

// Start a hardened session only if not already active
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_name(SESSION_NAME);
    session_start();
}

// Admin session helpers (static password flow)
function admin_logged_in(): bool {
    return ($_SESSION['admin']['ok'] ?? false) === true;
}

function require_admin(): void {
    if (!admin_logged_in()) {
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
}

/**
 * Static-password login (no hashing) as requested.
 * Compares supplied password to ADMIN_PASSWORD.
 * Uses hash_equals for constant-time comparison.
 */
function admin_login_static(string $password): bool {
    if (!defined('ADMIN_PASSWORD')) {
        // fallback: avoid notices if not defined
        return false;
    }
    $ok = hash_equals(ADMIN_PASSWORD, $password);
    if (!$ok) return false;

    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'ok'       => true,
        'name'     => 'Administrator',
        'login_at' => time(),
    ];
    return true;
}

function admin_logout(): void {
    $_SESSION['admin'] = null;
    session_regenerate_id(true);
    session_unset();
    session_destroy();
}
