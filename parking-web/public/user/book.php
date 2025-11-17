<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/user_auth.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/csrf.php';
require_once __DIR__ . '/../../app/helpers.php';

require_user();

$cn = db_link();

$error = '';
$success = '';

$SlotID = isset($_GET['slot']) ? (int)$_GET['slot'] : 0;
$startTimeGET = $_GET['startTime'] ?? '';
$endTimeGET = $_GET['endTime'] ?? '';

$slot = null;
$SlotName = '';
$ratePerHour = 0;
$extraCharge = 0;
$amount = 0;

if ($SlotID > 0) {
    $stmt = mysqli_prepare($cn, "SELECT SlotNumber, RatePerHour, ExtraCharge FROM parking_slot WHERE SlotID = ?");
    mysqli_stmt_bind_param($stmt, 'i', $SlotID);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $slot = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($slot) {
        $SlotName = $slot['SlotNumber'];
        $ratePerHour = (float)$slot['RatePerHour'];
        $extraCharge = 0;

        try {
            $start = str_replace('T', ' ', $startTimeGET) . ':00';
            $end = str_replace('T', ' ', $endTimeGET) . ':00';

            $startDT = new DateTime($start);
            $endDT = new DateTime($end);

            if ($startDT >= $endDT) {
                throw new Exception('Start time must be before end time.');
            }

            $interval = $startDT->diff($endDT);
            $hours = $interval->h + $interval->days * 24;
            if ($interval->i > 0) $hours++;

            $amount = $ratePerHour * $hours;
        } catch (Exception $e) {
            $error = 'Invalid booking times: ' . $e->getMessage();
        }
    } else {
        $error = 'Invalid slot selected.';
        $SlotID = 0;
    }
} else {
    $error = 'No slot selected.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    if (!csrf_validate($_POST['csrf'] ?? '')) {
        $error = 'Invalid request.';
    } else {
        $UserID = $_SESSION['user']['id'];
        $userName = $_SESSION['user']['name'] ?? '';
        $vehicleNumber = trim($_POST['vehicle_number'] ?? '');
        $phoneNo = trim($_POST['phone_no'] ?? '');
        $upi = trim($_POST['upi'] ?? '');

        $entryTime = $_POST['start_time'] ?? '';
        $exitTime = $_POST['end_time'] ?? '';
        $verOTP = rand(100000, 999999); // Generate OTP

        if ($vehicleNumber === '' || $phoneNo === '' || $upi === '' || $entryTime === '' || $exitTime === '') {
            $error = 'Please fill in all required fields.';
        } else {
            $phoneNumberWithCode = '+91' . $phoneNo;

            $insertPayment = $cn->prepare("INSERT INTO payment_table (UserID, Amount, PaymentTime, PaymentMethod, Status, ExtraCharge) VALUES (?, ?, NOW(), 'UPI', 'success', ?)");
            $insertPayment->bind_param("idi", $UserID, $amount, $extraCharge);
            if ($insertPayment->execute()) {
                $paymentID = $insertPayment->insert_id;
                $insertPayment->close();

                $sqlBooking = $cn->prepare("INSERT INTO booking_table (UserID, SlotID, vehicleNo, StartTime, EndTime, createdat, paymentID, UserName, SlotName, OTP, PhoneNo) VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?, ?)");
                $sqlBooking->bind_param("iisssissss", $UserID, $SlotID, $vehicleNumber, $entryTime, $exitTime, $paymentID, $userName, $SlotName, $verOTP, $phoneNumberWithCode);
                if ($sqlBooking->execute()) {
                    $bookingID = $sqlBooking->insert_id;
                    $sqlBooking->close();

                    $updatePayment = $cn->prepare("UPDATE payment_table SET BookingID = ? WHERE PaymentID = ?");
                    $updatePayment->bind_param("ii", $bookingID, $paymentID);
                    $updatePayment->execute();
                    $updatePayment->close();

                    $success = $verOTP; // only OTP needed for popup
                } else {
                    $error = 'Booking failed: ' . $cn->error;
                }
            } else {
                $error = 'Payment failed: ' . $cn->error;
            }
        }
    }
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Book Slot <?= htmlspecialchars($SlotName) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<style>
  body {
    font-family: 'Poppins', 'Segoe UI', sans-serif;
    margin: 0;
    padding: 0;
    background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
    color: #fff;
    overflow-x: hidden;
  }
  .center {
    max-width: 480px;
    margin: 60px auto;
    background: rgba(255,255,255,0.08);
    padding: 32px;
    border-radius: 20px;
    backdrop-filter: blur(12px);
    box-shadow: 0 12px 40px rgba(0,0,0,0.5);
    animation: fadeInUp 0.8s ease forwards;
    transform: translateY(30px);
    opacity: 0;
  }
  @keyframes fadeInUp {
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }
  h1 {
    text-align: center;
    font-size: 24px;
    margin-bottom: 24px;
    background: linear-gradient(90deg, #00c6ff, #0072ff);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }
  .input {
    margin-bottom: 18px;
  }
  .input label {
    display: block;
    font-weight: 600;
    margin-bottom: 6px;
    color: #e0e0e0;
  }
  .input input {
    width: 100%;
    padding: 12px 14px;
    border-radius: 12px;
    border: none;
    background: rgba(255,255,255,0.12);
    color: #fff;
    font-size: 15px;
    transition: all 0.3s ease;
  }
  .input input:focus {
    outline: none;
    background: rgba(255,255,255,0.2);
    box-shadow: 0 0 12px #00c6ff;
  }
  .btn {
    display: block;
    width: 100%;
    background: linear-gradient(135deg, #00c6ff, #0072ff);
    color: #fff;
    border: none;
    padding: 14px 20px;
    border-radius: 12px;
    cursor: pointer;
    font-size: 16px;
    font-weight: 600;
    transition: transform 0.2s ease, box-shadow 0.3s ease;
  }
  .btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(0,198,255,0.6);
  }

  /* Popup Styling */
  .popup {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(0,0,0,0.6);
    z-index: 999;
  }
  .popup-box {
    background: #fff;
    color: #333;
    padding: 25px 30px;
    border-radius: 15px;
    text-align: center;
    max-width: 320px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    animation: fadeIn 0.4s ease;
  }
  .popup-box h2 {
    margin: 0 0 10px;
    color: #0072ff;
  }
  .popup-box p {
    margin-bottom: 18px;
    font-size: 16px;
  }
  .popup-box button {
    background: linear-gradient(135deg, #00c6ff, #0072ff);
    color: #fff;
    border: none;
    padding: 10px 18px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
  }
  @keyframes fadeIn {
    from {opacity: 0;}
    to {opacity: 1;}
  }
</style>
</head>
<body>

<div class="center">
  <h1>Book Slot <?= htmlspecialchars($SlotName) ?></h1>
  <?php if ($error): ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post" novalidate autocomplete="off">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>" />
    
    <div class="input">
      <label>Slot Number</label>
      <input type="text" value="<?= htmlspecialchars($SlotName) ?>" readonly />
    </div>
    
    <div class="input">
      <label>Start Time</label>
      <input type="datetime-local" name="start_time" value="<?= htmlspecialchars($startTimeGET) ?>" readonly />
    </div>
    
    <div class="input">
      <label>End Time</label>
      <input type="datetime-local" name="end_time" value="<?= htmlspecialchars($endTimeGET) ?>" readonly />
    </div>
    
    <div class="input">
      <label>Vehicle Number</label>
      <input type="text" name="vehicle_number" required />
    </div>
    
    <div class="input">
      <label>Phone Number</label>
      <input type="tel" name="phone_no" pattern="[0-9+ ]+" required />
    </div>
    
    <div class="input">
      <label>UPI ID</label>
      <input type="text" name="upi" required placeholder="Enter your UPI ID" />
    </div>
    
    <div class="input">
      <label>Amount (₹)</label>
      <input type="text" value="<?= number_format($amount, 2) ?>" readonly />
    </div>
    
    <button type="submit" class="btn">Book Now</button>
  </form>
</div>

<?php if ($success): ?>
<div class="popup" id="otpPopup">
  <div class="popup-box">
    <h2>Booking Successful!</h2>
    <p>Your OTP: <strong><?= htmlspecialchars($success) ?></strong></p>
    <button onclick="window.location.href='home.php'">Done</button>
  </div>
</div>
<?php endif; ?>

</body>
</html>
