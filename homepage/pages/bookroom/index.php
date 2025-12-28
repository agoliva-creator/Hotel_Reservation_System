<?php
session_start();
// Adjust paths: Up 3 levels to root
require_once '../../../includes/db.php';
require_once '../../../includes/functions.php';
require_once '../../../includes/notification_functions.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: '../../../auth/login.php");
    exit();
}

$error = '';
$room_id = $_REQUEST['room_id'] ?? 0;
$checkin = $_REQUEST['checkin'] ?? '';
$checkout = $_REQUEST['checkout'] ?? '';

if (empty($room_id) || empty($checkin) || empty($checkout)) {
    header("Location: ../../dashboard.php");
    exit();
}

// Fetch Room
$stmt = $conn->prepare("SELECT r.*, (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as room_image FROM rooms r WHERE r.id = ?");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();

if (!$room) die("Room not found.");

$nights = (new DateTime($checkin))->diff(new DateTime($checkout))->days ?: 1;
$total_price = $room['price'] * $nights;

// Handle Booking Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method = $_POST['payment_method'];
    
    if (!isRoomAvailable($conn, $room_id, $checkin, $checkout)) {
        $error = "Sorry! This room was just booked by another user.";
    } else {
        $status = ($payment_method == 'credit_card') ? 'confirmed' : 'pending';
        $user_id = $_SESSION['user_id'];
        
        $insert = $conn->prepare("INSERT INTO reservations (user_id, room_id, check_in_date, check_out_date, total_amount, status) VALUES (?, ?, ?, ?, ?, ?)");
        $insert->bind_param("iissds", $user_id, $room_id, $checkin, $checkout, $total_price, $status);
        
        if ($insert->execute()) {
            $reservation_id = $conn->insert_id;
            
            // Notifications
            $msg = "New $status reservation for Room {$room['room_number']} ($checkin to $checkout).";
            broadcastNotification($conn, 'receptionist', 'New Reservation', $msg, "dashboard.php?page=reservations", 'info');
            broadcastNotification($conn, 'admin', 'Reservation Log', $msg, "dashboard.php?page=reservations", 'info');

            if ($payment_method == 'credit_card') {
                $conn->query("INSERT INTO payments (reservation_id, amount, payment_method, status) VALUES ($reservation_id, $total_price, 'Credit Card', 'completed')");
            }

            echo "<script>alert('Booking Successful!'); window.location.href='../mybookings/index.php';</script>";
            exit();
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Secure Booking - AJR Hotel</title>
    <link rel="stylesheet" href="../../css/bookroom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    
   <?php require_once '../../includes/navbar.php'; ?>

    <div class="booking-container">
        <div class="booking-info">
            <h2><?php echo htmlspecialchars($room['type']); ?></h2>
            <p style="color: #666; margin-bottom: 20px;">Room #<?php echo $room['room_number']; ?></p>
            
            <div class="room-preview">
                <?php 
                    $raw_img = $room['room_image'] ?? '';
                    $clean_img = str_replace('../', '', $raw_img);
                    $display_img = "../../../" . $clean_img;
                ?>
                <?php if (!empty($clean_img)): ?>
                    <img src="<?php echo htmlspecialchars($display_img); ?>" alt="Room Preview">
                <?php else: ?>
                    <i class="fas fa-bed fa-3x" style="color:#ccc;"></i>
                <?php endif; ?>
            </div>
            
            <div class="summary-box">
                <div class="summary-row"><span>Check-in</span><span><?php echo date('M d, Y', strtotime($checkin)); ?></span></div>
                <div class="summary-row"><span>Check-out</span><span><?php echo date('M d, Y', strtotime($checkout)); ?></span></div>
                <div class="summary-row"><span>Nights</span><span><?php echo $nights; ?></span></div>
                <div class="summary-row total"><span>Total Due</span><span>₱<?php echo number_format($total_price, 2); ?></span></div>
            </div>
        </div>

        <div class="booking-form-box">
            <h2>Payment Details</h2>
            <p style="color:#777; font-size:0.9rem; margin-bottom:25px;">Select your preferred payment method.</p>
            
            <?php if ($error): ?>
                <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="bookingForm">
                <div class="payment-options">
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="cash" checked onclick="document.querySelector('.cc-form').style.display='none'">
                        <div class="p-icon"><i class="fas fa-money-bill-wave" style="color:#2ecc71;"></i></div>
                        <div class="p-info"><strong>Pay at Hotel</strong><br><small>Pay cash upon arrival.</small></div>
                    </label>

                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="credit_card" onclick="document.querySelector('.cc-form').style.display='block'">
                        <div class="p-icon"><i class="fas fa-credit-card" style="color:#3498db;"></i></div>
                        <div class="p-info"><strong>Credit Card</strong><br><small>Secure online payment.</small></div>
                    </label>
                </div>

                <div class="cc-form">
                    <div class="form-group"><label>Cardholder Name</label><input type="text" placeholder="John Doe"></div>
                    <div class="form-group"><label>Card Number</label><input type="text" placeholder="0000 0000 0000 0000"></div>
                    <div style="display:flex; gap:15px;">
                        <div class="form-group" style="flex:1;"><label>Expiry</label><input type="text" placeholder="MM/YY"></div>
                        <div class="form-group" style="flex:1;"><label>CVC</label><input type="text" placeholder="123"></div>
                    </div>
                </div>

                <button type="submit" class="btn-primary" style="width:100%; margin-top:25px; padding:15px;">Confirm Booking</button>
            </form>
        </div>
    </div>
</body>
</html>