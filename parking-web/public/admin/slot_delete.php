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
    redirect('admin/slots.php');
}

$SlotID = $_POST['SlotID'] ?? '';
if (!ctype_digit((string)$SlotID)) {
    flash_set('err', 'Invalid SlotID.');
    redirect('admin/slots.php');
}

$cn = db_link();
// If there are FK constraints from booking_table, deletion may fail; handle gracefully
try {
    $sql = "DELETE FROM parking_slot WHERE SlotID=?";
    $stmt = mysqli_prepare($cn, $sql);
    $sid = (int)$SlotID;
    mysqli_stmt_bind_param($stmt, "i", $sid);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    if ($affected > 0) flash_set('ok', 'Slot deleted.');
    else flash_set('err', 'Slot not found or already deleted.');
} catch (mysqli_sql_exception $e) {
    flash_set('err', 'Cannot delete: slot is referenced by bookings.');
}
redirect('admin/slots.php');
