<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_name(SESSION_NAME);
    session_start();
}

function manager_logged_in(): bool {
    return !empty($_SESSION['manager']['ok']);
}

function require_manager(): void {
    if (!manager_logged_in()) {
        header('Location: ' . APP_URL . '/manager/login.php');
        exit;
    }
}

/**
 * Manager login via DB:
 * - Accepts Email and Password (plain as per current schema)
 * - Requires Role='Manager' and Status='Active'
 */
function manager_login_db(string $email, string $password): bool {
    $cn = db_link();
    $sql = "SELECT UserID, Name, Email, Password, Status, Role 
            FROM user_table 
            WHERE Email=? AND Role='Manager' LIMIT 1";
    $stmt = mysqli_prepare($cn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $u = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$u) return false;
    if ($u['Status'] !== 'Active' || $u['Role'] !== 'Manager') return false;

    // Plain comparison (current schema). If you migrate to hashing:
    // if (!password_verify($password, $u['Password'])) return false;
    if ($u['Password'] !== $password) return false;

    session_regenerate_id(true);
    $_SESSION['manager'] = [
        'ok'       => true,
        'id'       => (int)$u['UserID'],
        'name'     => $u['Name'],
        'email'    => $u['Email'],
        'login_at' => time(),
    ];
    return true;
}

function manager_logout(): void {
    $_SESSION['manager'] = null;
    session_regenerate_id(true);
    session_unset();
    session_destroy();
}
