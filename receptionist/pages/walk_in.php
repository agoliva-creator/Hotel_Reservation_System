<?php
// receptionist/pages/walk_in.php

$msg = '';
$error = '';

// 1. Fetch Available Rooms
$rooms = $conn->query("SELECT * FROM rooms WHERE current_status = 'available' ORDER BY room_number ASC");

// 2. Handle Walk-In Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $guest_name = trim($_POST['guest_name']);
    $guest_email = trim($_POST['guest_email']); // [NEW] Capture Email
    $guest_phone = trim($_POST['guest_phone']);
    $room_id = intval($_POST['room_id']);
    $checkin = date('Y-m-d'); // Today
    $checkout = $_POST['checkout'];
    $payment = floatval($_POST['payment']);
    
    // Simple Validation
    if(empty($guest_name) || empty($room_id) || empty($checkout)) {
        $error = "Please fill all required fields.";
    } else {
        // A. Create/Find Guest User
        // Check if user exists by name or email
        $check_user = $conn->prepare("SELECT id FROM users WHERE username = ? OR (email = ? AND email != '')");
        $check_user->bind_param("ss", $guest_name, $guest_email);
        $check_user->execute();
        $u_res = $check_user->get_result();
        
        if($u_res->num_rows > 0) {
            $user_id = $u_res->fetch_assoc()['id'];
        } else {
            // Create new guest user with Email
            $pass = password_hash('guest123', PASSWORD_DEFAULT); 
            // [UPDATED SQL] Added email column
            $stmt = $conn->prepare("INSERT INTO users (username, email, phone, role, password) VALUES (?, ?, ?, 'guest', ?)");
            $stmt->bind_param("ssss", $guest_name, $guest_email, $guest_phone, $pass);
            $stmt->execute();
            $user_id = $conn->insert_id;
        }

        // B. Create Reservation (Status: Checked-In)
        $stmt = $conn->prepare("INSERT INTO reservations (user_id, room_id, check_in_date, check_out_date, total_amount, status) VALUES (?, ?, ?, ?, ?, 'checked-in')");
        $stmt->bind_param("iissd", $user_id, $room_id, $checkin, $checkout, $payment);
        
        if($stmt->execute()) {
            $res_id = $conn->insert_id;
            
            // C. Record Payment
            $conn->query("INSERT INTO payments (reservation_id, amount, payment_method, status) VALUES ($res_id, $payment, 'Cash (Walk-In)', 'completed')");
            
            // D. Update Room Status
            $conn->query("UPDATE rooms SET current_status = 'occupied' WHERE id = $room_id");
            
            echo "<script>window.location.href='dashboard.php?page=dashboard&msg=Walk-In Check-In Successful!';</script>";
            exit();
        } else {
            $error = "Error creating reservation.";
        }
    }
}
?>

<link rel="stylesheet" href="css/walk_in.css">

<div class="page-header">
    <h3>Walk-In Check-In</h3>
    <a href="dashboard.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
</div>

<div class="walkin-card">
    
    <?php if($error): ?>
        <div style="background:#ffebee; color:#c62828; padding:12px; border-radius:6px; margin-bottom:20px; font-size:0.9rem;">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        
        <h4 class="form-section-title">Guest Details</h4>
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Guest Name</label>
                <input type="text" name="guest_name" class="form-input" required placeholder="Full Name">
            </div>
            
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="guest_email" class="form-input" placeholder="email@example.com">
            </div>

            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="text" name="guest_phone" class="form-input" placeholder="Contact #">
            </div>
        </div>

        <h4 class="form-section-title">Room & Stay</h4>
        <div class="form-group" style="margin-bottom:25px;">
            <label class="form-label">Select Room</label>
            <select name="room_id" id="roomSelect" class="form-select" required onchange="updateTotal()">
                <option value="" data-price="0">-- Select Available Room --</option>
                <?php while($r = $rooms->fetch_assoc()): ?>
                    <option value="<?php echo $r['id']; ?>" data-price="<?php echo $r['price']; ?>">
                        Room <?php echo $r['room_number']; ?> (<?php echo $r['type']; ?>) - $<?php echo number_format($r['price'], 2); ?>/night
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Check-Out Date</label>
                <input type="date" name="checkout" id="checkoutDate" class="form-input" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" onchange="updateTotal()">
            </div>
            <div class="form-group">
                <label class="form-label">Total Payment ($)</label>
                <input type="number" name="payment" id="totalPayment" class="form-input input-payment" readonly>
            </div>
        </div>

        <button type="submit" class="btn-submit">
            <i class="fas fa-check-circle"></i> Confirm Check-In & Pay
        </button>

    </form>
</div>

<script>
function updateTotal() {
    const roomSelect = document.getElementById('roomSelect');
    const price = parseFloat(roomSelect.options[roomSelect.selectedIndex].getAttribute('data-price')) || 0;
    
    const checkoutVal = document.getElementById('checkoutDate').value;
    if (checkoutVal && price > 0) {
        const today = new Date();
        const checkout = new Date(checkoutVal);
        const diffTime = Math.abs(checkout - today);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)); 
        
        const total = price * (diffDays > 0 ? diffDays : 1);
        document.getElementById('totalPayment').value = total.toFixed(2);
    }
}
</script>