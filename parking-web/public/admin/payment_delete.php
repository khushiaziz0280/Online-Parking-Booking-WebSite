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
    redirect('admin/payments.php');
}
$PaymentID = $_POST['PaymentID'] ?? '';
if (!ctype_digit((string)$PaymentID)) {
    flash_set('err', 'Invalid PaymentID.');
    redirect('admin/payments.php');
}

$cn = db_link();
try {
    // If booking_table has FK to payment_table, this may fail unless ON DELETE SET NULL; handle error
    $stmt = mysqli_prepare($cn, "DELETE FROM payment_table WHERE PaymentID=?");
    $pid = (int)$PaymentID;
    mysqli_stmt_bind_param($stmt, "i", $pid);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    if ($affected > 0) flash_set('ok', 'Payment deleted.');
    else flash_set('err', 'Payment not found.');
} catch (mysqli_sql_exception $e) {
    flash_set('err', 'Cannot delete: payment is referenced by bookings.');
}
redirect('admin/payments.php');
