<?php
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/user_auth.php';
require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/csrf.php';

require_user();
$cn = db_link();
$userID = $_SESSION['user']['id'];
$response = [
    'status' => 'error',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['csrf'] ?? '')) {
        $response['message'] = 'CSRF validation failed.';
    } else {
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $newEndRaw = $_POST['new_end_time'] ?? '';
        $newSlotID = (int)($_POST['new_slot_id'] ?? 0);

        $stmt = $cn->prepare("SELECT SlotID, EndTime FROM booking_table WHERE BookingID = ? AND UserID = ?");
        $stmt->bind_param('ii', $bookingId, $userID);
        $stmt->execute();
        $res = $stmt->get_result();
        $booking = $res->fetch_assoc();
        $stmt->close();

        if (!$booking) {
            $response['message'] = 'Booking not found.';
        } else {
            $oldEnd = new DateTime($booking['EndTime']);
            $newEnd = DateTime::createFromFormat('Y-m-d\TH:i', $newEndRaw);
            if (!$newEnd || $newEnd <= $oldEnd) {
                $response['message'] = 'Invalid new end time.';
            } else {
                $slotToCheck = $newSlotID > 0 ? $newSlotID : $booking['SlotID'];
                $startCheck = $booking['EndTime'];
                $endCheck = $newEnd->format('Y-m-d H:i:s');

                // Check slot availability
                $stmt = $cn->prepare(
                    "SELECT COUNT(*) FROM booking_table WHERE SlotID=? AND BookingID!=? AND P_Status IN ('Pending','Confirmed')
                      AND NOT (EndTime <= ? OR StartTime >= ?)"
                );
                $stmt->bind_param('iiss', $slotToCheck, $bookingId, $startCheck, $endCheck);
                $stmt->execute();
                $stmt->bind_result($count);
                $stmt->fetch();
                $stmt->close();

                if ($count > 0) {
                    $response['message'] = 'Selected slot not available for the new time range.';
                } else {
                    $diff = $oldEnd->diff($newEnd);
                    $extraHours = $diff->h + $diff->days * 24;
                    if ($diff->i > 0) $extraHours++;

                    $slotStmt = $cn->prepare("SELECT RatePerHour, ExtraCharge, Location, SlotNumber FROM parking_slot WHERE SlotID = ?");
                    $slotStmt->bind_param('i', $slotToCheck);
                    $slotStmt->execute();
                    $slotRes = $slotStmt->get_result();
                    $slot = $slotRes->fetch_assoc();
                    $slotStmt->close();

                    $extraCharge = $slot['RatePerHour'] * $extraHours + (int)$slot['ExtraCharge'];
                    $newEndStr = $newEnd->format('Y-m-d H:i:s');
                    $slotName = $slot['Location'] . ' ' . $slot['SlotNumber'];
                    $newOTP = rand(100000,999999);

                    // update booking
                    $updt = $cn->prepare("UPDATE booking_table SET EndTime=?, SlotID=?, SlotName=?, OTP=? WHERE BookingID=?");
                    $updt->bind_param('sissi', $newEndStr, $slotToCheck, $slotName, $newOTP, $bookingId);
                    $success = $updt->execute();
                    $updt->close();

                    if ($success) {
                        // Only update ExtraCharge and Pending
                        $pay = $cn->prepare("UPDATE payment_table SET Status='Pending', ExtraCharge=? WHERE BookingID=?");
                        $pay->bind_param('di', $extraCharge, $bookingId);
                        $pay->execute();
                        $pay->close();

                        $response['status'] = 'success';
                        $response['message'] = 'Booking extended. Please pay the extra charges.';
                    } else {
                        $response['message'] = 'Failed to extend booking.';
                    }
                }
            }
        }
    }
}

header('Content-Type: application/json');
echo json_encode($response);
