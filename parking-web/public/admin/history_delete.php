<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_validate($_POST['csrf'] ?? '')) {
    flash_set('err', 'Invalid request.');
    redirect('admin/history.php');
}
$id = $_POST['b_history_id'] ?? '';
if (!ctype_digit((string)$id)) {
    flash_set('err', 'Invalid history id.');
    redirect('admin/history.php');
}

$cn = db_link();
try {
    $stmt = mysqli_prepare($cn, "DELETE FROM booking_history WHERE b_history_id=?");
    $hid = (int)$id;
    mysqli_stmt_bind_param($stmt, "i", $hid);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    if ($affected > 0) flash_set('ok', 'History record deleted.');
    else flash_set('err', 'Record not found.');
} catch (mysqli_sql_exception $e) {
    // In most schemas booking_history is terminal; still handle FK just in case
    flash_set('err', 'Cannot delete this record.');
}

redirect('admin/history.php');
