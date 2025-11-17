<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/manager_auth.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/flash.php';
require_once __DIR__ . '/../../app/db.php';

require_manager();

$cn = db_link();
$error = '';
$success = '';
$alternativeSlots = [];

// Process POST extension request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['extend_manager'])) {
    if (!csrf_validate($_POST['csrf'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $newEndTimeRaw = $_POST['new_end_time'] ?? '';
        $newSlotID = (int)($_POST['new_slot_id'] ?? 0);

        $stmt = $cn->prepare("SELECT BookingID, SlotID, EndTime FROM booking_table WHERE BookingID = ?");
        $stmt->bind_param('i', $bookingId);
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
                    "SELECT COUNT(*) FROM booking_table WHERE SlotID=? AND BookingID!=? AND P_Status IN ('Pending','Confirmed')
                     AND NOT (EndTime <= ? OR StartTime >= ?)"
                );
                $stmt->bind_param('iiss', $slotToCheck, $bookingId, $startCheck, $endCheck);
                $stmt->execute();
                $stmt->bind_result($count);
                $stmt->fetch();
                $stmt->close();

                if ($count > 0) {
                    // Fetch alternative slots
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

                    $error = 'Selected slot unavailable. Please choose another slot below.';
                } else {
                    $diff = $oldEnd->diff($newEnd);
                    $extraHours = $diff->h + $diff->days * 24;
                    if ($diff->i > 0) $extraHours++;

                    $slotStmt = $cn->prepare("SELECT RatePerHour, ExtraCharge, Location, SlotNumber FROM parking_slot WHERE SlotID = ?");
                    $slotStmt->bind_param('i', $slotToCheck);
                    $slotStmt->execute();
                    $slotRes = $slotStmt->get_result();
                    $slotInfo = $slotRes->fetch_assoc();
                    $slotStmt->close();

                    $newExtraCharge = (int)$slotInfo['ExtraCharge'] * $extraHours;

                    $newEndStr = $newEnd->format('Y-m-d H:i:s');
                    $slotName = $slotInfo['Location'] . ' ' . $slotInfo['SlotNumber'];
                    $otp = rand(100000, 999999);

                    $updt = $cn->prepare("UPDATE booking_table SET EndTime=?, SlotID=?, SlotName=?, OTP=? WHERE BookingID=?");
                    $updt->bind_param('sissi', $newEndStr, $slotToCheck, $slotName, $otp, $bookingId);
                    $successUpdate = $updt->execute();
                    $updt->close();

                    if ($successUpdate) {
                        // Get current ExtraCharge
                        $curPayStmt = $cn->prepare("SELECT ExtraCharge FROM payment_table WHERE BookingID = ?");
                        $curPayStmt->bind_param('i', $bookingId);
                        $curPayStmt->execute();
                        $curRes = $curPayStmt->get_result();
                        $curExtra = 0;
                        if ($row = $curRes->fetch_assoc()) {
                            $curExtra = (float)$row['ExtraCharge'];
                        }
                        $curPayStmt->close();

                        // Increment total ExtraCharge
                        $totalExtraCharge = $curExtra + $newExtraCharge;

                        // Update payment with new total extra charge and set status to pending
                        $payUpdateStmt = $cn->prepare("UPDATE payment_table SET ExtraCharge=?, Status='Pending' WHERE BookingID=?");
                        $payUpdateStmt->bind_param('di', $totalExtraCharge, $bookingId);
                        $payUpdateStmt->execute();
                        $payUpdateStmt->close();

                        $success = 'Booking extended. Extra charges updated.';
                    } else {
                        $error = 'Failed to update booking.';
                    }
                }
            }
        }
    }
}

// Fetch overdue confirmed bookings
$stmt = $cn->prepare("SELECT BookingID, UserID, SlotID, SlotName, VehicleNo, StartTime, EndTime, P_Status FROM booking_table WHERE EndTime <= (NOW() - INTERVAL 10 MINUTE) AND P_Status != 'Completed' And P_Status = 'Confirmed' ORDER BY EndTime ASC");
$stmt->execute();
$res = $stmt->get_result();
$bookings = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$csrf = csrf_token();
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Extend / Overstay - ParkExpert</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
:root{
  --emerald:#00c16a;
  --sidebar-grad-start:#0f1a13;
  --sidebar-grad-end:#16241b;
  --card-bg:#1b1f1c;
  --text-light:#e0e0e0;
  --muted:#9ba09d;
}

body{
  background:#0c0f0d;
  color:var(--text-light);
  font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;
  margin:0;
}

.layout{display:flex;min-height:100vh;}
.sidebar{
  width:220px;
  background:linear-gradient(180deg,var(--sidebar-grad-start),var(--sidebar-grad-end));
  padding:20px 0;
  box-sizing:border-box;
}
.brand{padding:0 20px 20px;text-align:center;}
.brand h2{color:var(--emerald);margin:0;font-size:20px;}
.nav{display:flex;flex-direction:column;padding:0 10px;}
.nav a{
  display:block;
  width:100%;
  padding:12px 16px;
  margin:4px 0;
  color:var(--text-light);
  text-decoration:none;
  border-radius:8px;
  transition:background .2s,color .2s;
  white-space:nowrap;
}
.nav a:hover{background:rgba(0,193,106,0.15);}
.nav a.active{background:rgba(0,193,106,0.25);color:var(--emerald);}

.main{flex:1;padding:20px;}
h1{margin-top:0;color:var(--emerald);}
.table table{
  width:100%;
  border-collapse:collapse;
  background:var(--card-bg);
  border-radius:8px;
  overflow:hidden;
}
.table th,.table td{
  padding:10px;
  border-bottom:1px solid #273255;
  text-align:left;
}
.table th{background:#121613;}
.alert-ok{background:#124d2d;padding:10px;border-radius:6px;margin-bottom:10px;}
.error{background:#5b1e1e;padding:10px;border-radius:6px;margin-bottom:10px;}
.btn{
  padding:8px 10px;
  border:1px solid #273255;
  border-radius:8px;
  background:#0b1220;
  color:var(--text-light);
  cursor:pointer;
}
.btn:hover{background:rgba(0,193,106,0.15);}

/* Modal Styling */
.modal{
  position:fixed;
  top:0;left:0;
  width:100%;height:100%;
  background:rgba(0,0,0,0.6);
  display:none;
  align-items:center;
  justify-content:center;
  z-index:999;
}
.modal-content{
  background:var(--card-bg);
  padding:20px;
  border-radius:10px;
  width:90%;
  max-width:400px;
}
.modal-content h2{margin-top:0;color:var(--emerald);}
.input{margin-bottom:15px;}
.input label{display:block;margin-bottom:5px;color:var(--muted);}
.input input,.input select{
  width:100%;
  padding:8px;
  border-radius:6px;
  border:1px solid #273255;
  background:#1a1f1d;
  color:var(--text-light);
}
</style>

<script>
function openExtendModal(id){
    document.getElementById('extendBookingId').value = id;
    document.getElementById('extendModal').style.display = 'flex';
}
function closeExtendModal(){
    document.getElementById('extendModal').style.display = 'none';
}
</script>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><h2>ParkExpert</h2></div>
    <nav class="nav">
      <a href="dashboard.php">Dashboard</a>
      <a href="confirm_window.php">Confirm Window</a>
      <a href="cancel_window.php">Cancel (No-Show)</a>
      <a class="active" href="extend_window.php">Extend/Overstay</a>
      <a href="complete_window.php">Complete Window</a>
      <a href="bookings.php">All Bookings</a>
      <a href="report.php">Reports</a>
      <a href="logout.php">Logout</a>
    </nav>
  </aside>

  <main class="main">
    <h1>Bookings Overdue for Extension</h1>

    <?php if($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if($success): ?><div class="alert-ok"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <?php if (!$bookings): ?>
      <p style="color:var(--muted)">No overdue bookings available.</p>
    <?php else: ?>
    <div class="table">
      <table>
        <thead>
          <tr>
            <th>Booking ID</th>
            <th>User ID</th>
            <th>Slot</th>
            <th>Vehicle</th>
            <th>Start Time</th>
            <th>End Time</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach($bookings as $b): ?>
          <tr>
            <td><?= htmlspecialchars($b['BookingID']) ?></td>
            <td><?= htmlspecialchars($b['UserID']) ?></td>
            <td><?= htmlspecialchars($b['SlotName']) ?></td>
            <td><?= htmlspecialchars($b['VehicleNo']) ?></td>
            <td><?= htmlspecialchars($b['StartTime']) ?></td>
            <td><?= htmlspecialchars($b['EndTime']) ?></td>
            <td><?= htmlspecialchars($b['P_Status']) ?></td>
            <td><button class="btn" onclick="openExtendModal(<?= htmlspecialchars($b['BookingID']) ?>)">Extend</button></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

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
            <label>Choose Another Slot (if needed)</label>
            <select name="new_slot_id">
              <option value="0">Keep current slot</option>
              <?php if ($alternativeSlots): ?>
                <?php foreach($alternativeSlots as $altSlot): ?>
                  <option value="<?= htmlspecialchars($altSlot['SlotID']) ?>"><?= htmlspecialchars($altSlot['Location'] . ' ' . $altSlot['SlotNumber']) ?></option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>
          <button type="submit" name="extend_manager" class="btn">Confirm Extension</button>
          <button type="button" onclick="closeExtendModal()" class="btn" style="background:#5b1e1e;margin-left:10px;">Cancel</button>
        </form>
      </div>
    </div>
  </main>
</div>
</body>
</html>
