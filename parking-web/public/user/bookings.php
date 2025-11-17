<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/user_auth.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/helpers.php';

require_user();

$cn = db_link();
$userID = $_SESSION['user']['id'];
$error = '';
$success = '';
$alternativeSlots = [];

// Handle extra charge payment (Pay Now button)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_extra']) && isset($_POST['booking_id'])) {
    if (!csrf_validate($_POST['csrf'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $bookingId = (int)$_POST['booking_id'];
        $stmt = $cn->prepare("SELECT PaymentID, ExtraCharge, Status FROM payment_table WHERE BookingID = ? LIMIT 1");
        $stmt->bind_param('i', $bookingId);
        $stmt->execute();
        $res = $stmt->get_result();
        $payment = $res->fetch_assoc();
        $stmt->close();

        if ($payment && $payment['Status'] === 'Pending' && $payment['ExtraCharge'] > 0) {
            $extraCharge = (float)$payment['ExtraCharge'];
            $paymentID = (int)$payment['PaymentID'];

            $updateSql = "UPDATE payment_table SET Amount = Amount + ?, Status = 'Success', ExtraCharge = NULL WHERE PaymentID = ?";
            $updStmt = $cn->prepare($updateSql);
            $updStmt->bind_param('di', $extraCharge, $paymentID);
            if ($updStmt->execute()) {
                $success = "Extra charge payment completed successfully.";
            } else {
                $error = "Error updating payment: " . $cn->error;
            }
            $updStmt->close();
        } else {
            $error = "No pending payment found or already paid.";
        }
    }
}

// Handle extension form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['extend_booking'])) {
    if (!csrf_validate($_POST['csrf'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $newEndTimeRaw = $_POST['new_end_time'] ?? '';
        $newSlotID = (int)($_POST['new_slot_id'] ?? 0);

        $stmt = $cn->prepare("SELECT BookingID, SlotID, StartTime, EndTime, PhoneNo FROM booking_table WHERE BookingID = ? AND UserID = ?");
        $stmt->bind_param('ii', $bookingId, $userID);
        $stmt->execute();
        $res = $stmt->get_result();
        $booking = $res->fetch_assoc();
        $stmt->close();

        if (!$booking) {
            $error = 'Booking not found.';
        } else {
            $oldEnd = new DateTime($booking['EndTime']);
            $newEnd = DateTime::createFromFormat('Y-m-d\TH:i', $newEndTimeRaw);
            if (!$newEnd || $newEnd <= $oldEnd) {
                $error = 'New end time must be after current end time.';
            } else {
                $slotToCheck = $newSlotID > 0 ? $newSlotID : $booking['SlotID'];

                $startCheck = $booking['EndTime'];
                $endCheck = $newEnd->format('Y-m-d H:i:s');

                $stmt = $cn->prepare(
                    "SELECT COUNT(*) AS cnt FROM booking_table
                    WHERE SlotID = ? AND BookingID != ? AND P_Status IN ('Pending','Confirmed')
                    AND NOT (EndTime <= ? OR StartTime >= ?)"
                );
                $stmt->bind_param('iiss', $slotToCheck, $bookingId, $startCheck, $endCheck);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res->fetch_assoc();
                $stmt->close();

                if ($row['cnt'] > 0) {
                    $error = 'Selected slot is not available for extended time. Please choose another slot below.';

                    // Fetch alternative slots available in given time interval
                    $altStmt = $cn->prepare(
                        "SELECT SlotID, Location, SlotNumber FROM parking_slot 
                        WHERE SlotID NOT IN (
                            SELECT SlotID FROM booking_table 
                            WHERE P_Status IN ('Pending','Confirmed')
                            AND NOT (EndTime <= ? OR StartTime >= ?)
                        )"
                    );
                    $altStmt->bind_param('ss', $startCheck, $endCheck);
                    $altStmt->execute();
                    $altRes = $altStmt->get_result();
                    $alternativeSlots = $altRes->fetch_all(MYSQLI_ASSOC);
                    $altStmt->close();
                } else {
                    $oldEndDT = new DateTime($booking['EndTime']);
                    $diffInterval = $oldEndDT->diff($newEnd);
                    $extraHours = $diffInterval->h + $diffInterval->days * 24;
                    if ($diffInterval->i > 0) $extraHours++;

                    $slotCheckStmt = $cn->prepare("SELECT RatePerHour, ExtraCharge, Location, SlotNumber FROM parking_slot WHERE SlotID = ?");
                    $slotCheckStmt->bind_param('i', $slotToCheck);
                    $slotCheckStmt->execute();
                    $slotRes = $slotCheckStmt->get_result();
                    $slotInfo = $slotRes->fetch_assoc();
                    $slotCheckStmt->close();

                    $extraCharge = $slotInfo['RatePerHour'] * $extraHours + (int)$slotInfo['ExtraCharge'];

                    $updateBooking = $cn->prepare("UPDATE booking_table SET EndTime = ?, SlotID = ?, SlotName = ?, OTP = ? WHERE BookingID = ?");
                    $newOTP = rand(100000, 999999);
                    $slotName = $slotInfo['Location'].' '.$slotInfo['SlotNumber'];
                    $newEndStr = $newEnd->format('Y-m-d H:i:s');
                    $updateBooking->bind_param('sissi', $newEndStr, $slotToCheck, $slotName, $newOTP, $bookingId);
                    $updBookingRes = $updateBooking->execute();
                    $updateBooking->close();

                    if (!$updBookingRes) {
                        $error = 'Failed to update booking.';
                    } else {
                        $updatePay = $cn->prepare("UPDATE payment_table SET Status = 'Pending', ExtraCharge = ? WHERE BookingID = ?");
                        $updatePay->bind_param('ii', $extraCharge, $bookingId);
                        $updPayRes = $updatePay->execute();
                        $updatePay->close();

                        if (!$updPayRes) {
                            $error = 'Failed to update payment info.';
                        } else {
                            $success = 'Booking extended successfully. Please pay the extra charges.';
                        }
                    }
                }
            }
        }
    }
}

// Fetch user active bookings
$stmt = $cn->prepare(
    "SELECT b.BookingID, b.SlotID, b.SlotName, b.VehicleNo, b.StartTime, b.EndTime, b.P_Status, p.Amount, p.Status as PaymentStatus, p.ExtraCharge 
    FROM booking_table b JOIN payment_table p ON b.PaymentID = p.PaymentID 
    WHERE b.UserID = ? AND b.P_Status IN ('Confirmed','Pending') ORDER BY b.StartTime DESC"
);
$stmt->bind_param('i', $userID);
$stmt->execute();
$res = $stmt->get_result();
$bookings = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Your Bookings</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body {
    background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
    color: #e0e0e0;
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
  }
  .center {
    max-width: 1000px;
    margin: 50px auto;
    padding: 0 20px;
  }
  h1 {
    font-size: 2.5rem;
    font-weight: 700;
    background: linear-gradient(90deg, #00fff7, #00aaff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    margin-bottom: 30px;
  }
  .error, .alert-ok {
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    font-weight: 600;
  }
  .error {
    background: rgba(244,67,54,0.2);
    color: #ff8a80;
  }
  .alert-ok {
    background: rgba(76,175,80,0.2);
    color: #a5d6a7;
  }
  table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    overflow: hidden;
    border-radius: 20px;
    background: rgba(255,255,255,0.05);
    box-shadow: 0 8px 32px rgba(0,0,0,0.4);
    color: #e0f7ff;
  }
  th, td {
    padding: 14px 15px;
    text-align: center;
  }
  th {
    background: rgba(0, 31, 51, 0.8);
    color: #00fff7;
    font-weight: 600;
    text-transform: uppercase;
  }
  td {
    background: rgba(0, 40, 68, 0.5);
    transition: transform 0.3s, box-shadow 0.3s;
  }
  td:hover {
    transform: scale(1.02);
    box-shadow: 0 0 15px rgba(0,255,247,0.6);
  }
  .btn {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff;
    padding: 10px 18px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-size: 1rem;
    font-weight: 600;
    transition: transform 0.3s, box-shadow 0.3s, background 0.4s;
    box-shadow: 0 4px 20px rgba(102,126,234,0.5);
  }
  .btn:hover {
    transform: scale(1.05);
    box-shadow: 0 6px 30px rgba(102,126,234,0.8);
    background: linear-gradient(135deg, #764ba2, #667eea);
  }
  .modal {
    display: none;
    position: fixed; top:0; left:0; width:100%; height:100%;
    background: rgba(12, 13, 27, 0.95);
    justify-content:center; align-items:center;
    z-index: 1000;
  }
  .modal.active {
    display: flex;
  }
  a {
    color: #00ffd9;
    text-decoration: none;
    font-weight: 600;
    display: inline-block;
    margin-top: 25px;
    transition: color 0.3s;
}
  .modal-content {
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(20px);
    padding: 30px;
    border-radius: 20px;
    box-shadow: 0 8px 40px rgba(0,0,0,0.6);
    width: 90%;
    max-width: 500px;
    color: #e0f7ff;
  }
  .modal-content h2 {
    margin-top:0;
    font-size: 1.8rem;
    text-align: center;
    color: #00fff7;
    margin-bottom: 20px;
  }
  .input label {
    display:block;
    margin-bottom:8px;
    font-weight:600;
    color: #a0d8ef;
  }
  .input input, select {
    width:100%;
    padding:10px;
    margin-bottom:20px;
    border-radius:10px;
    border:none;
    background: rgba(0,40,68,0.6);
    color: #e0f7ff;
    transition: background 0.3s;
  }
  .input input:focus, select:focus {
    background: rgba(0,40,68,0.8);
    outline: none;
  }
  @media(max-width: 768px) {
    .center { margin: 30px auto; }
    table, .modal-content { width: 100%; }
    th, td { padding: 10px 8px; font-size: 0.9rem; }
    .btn { font-size: 0.9rem; padding: 8px 14px; }
  }
</style>
<script>
function openExtendModal(id){
  document.getElementById('extendBookingId').value = id;
  document.getElementById('extendModal').classList.add('active');
}
function closeExtendModal(){
  document.getElementById('extendModal').classList.remove('active');
}
window.addEventListener('DOMContentLoaded', (event) => {
  document.getElementById('extendModal')?.addEventListener('click', function(e){
    if (e.target === this) closeExtendModal();
  });
});
</script>
</head>
<body>
<div class="center">
  <h1>Your Active Bookings</h1>
  <?php if($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if($success): ?><div class="alert-ok"><?= htmlspecialchars($success) ?></div><?php endif; ?>

  <?php if(!$bookings): ?>
    <p>You have no active bookings.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Booking ID</th>
          <th>Slot</th>
          <th>Vehicle No.</th>
          <th>Start Time</th>
          <th>End Time</th>
          <th>Status</th>
          <th>Amount</th>
          <th>ExtraCharge</th>
          <th>Payment Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($bookings as $b): ?>
          <tr>
            <td><?= htmlspecialchars($b['BookingID']) ?></td>
            <td><?= htmlspecialchars($b['SlotName']) ?></td>
            <td><?= htmlspecialchars($b['VehicleNo']) ?></td>
            <td><?= htmlspecialchars($b['StartTime']) ?></td>
            <td><?= htmlspecialchars($b['EndTime']) ?></td>
            <td><?= htmlspecialchars($b['P_Status']) ?></td>
            <td>₹ <?= number_format($b['Amount'],2) ?></td>
            <td>₹ <?= number_format((float)$b['ExtraCharge'],2) ?></td>
            <td><?= htmlspecialchars($b['PaymentStatus']) ?></td>
            <td>
              <?php if((float)$b['ExtraCharge']>0 && $b['PaymentStatus']==='Pending'): ?>
                <form method="post" style="display:inline;">
                  <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="booking_id" value="<?= htmlspecialchars($b['BookingID']) ?>">
                  <input type="hidden" name="pay_extra" value="1">
                  <button class="btn" type="submit">Pay Now</button>
                </form>
              <?php else: ?>
                <button class="btn" onclick="openExtendModal(<?= htmlspecialchars($b['BookingID']) ?>)">Extend</button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

  <!-- Extension Modal -->
  <div id="extendModal" class="modal">
    <div class="modal-content">
      <h2>Extend Booking</h2>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="booking_id" id="extendBookingId">
        <div class="input">
          <label>New End Time</label>
          <input type="datetime-local" name="new_end_time" required>
        </div>
        <div class="input">
          <label>Select Alternative Slot (if original unavailable)</label>
          <select name="new_slot_id">
            <option value="0">Keep original slot</option>
            <?php foreach($alternativeSlots ?? [] as $slot): ?>
                <option value="<?= htmlspecialchars($slot['SlotID']) ?>">
                  <?= htmlspecialchars($slot['Location'].' '.$slot['SlotNumber']) ?>
                </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" name="extend_booking" class="btn">Extend & Pay</button>
        <button type="button" onclick="closeExtendModal()" class="btn" style="background: #f44336; margin-left:10px;">Cancel</button>
      </form>
    </div>
  </div>
  <a href="home.php">← Back to Home</a>
</div>
</body>
</html>
