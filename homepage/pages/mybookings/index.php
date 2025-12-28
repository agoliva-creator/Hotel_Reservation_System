<?php
session_start();
require_once '../../../includes/db.php';

if (!isset($_SESSION['user_id'])) { header("Location: '../../../auth/login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$msg = '';

// --- HANDLE ACTIONS (Reviews & Cancellations) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['submit_review'])) {
        $stmt = $conn->prepare("INSERT INTO reviews (reservation_id, user_id, room_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiis", $_POST['reservation_id'], $user_id, $_POST['room_id'], $_POST['rating'], $_POST['comment']);
        if ($stmt->execute()) $msg = "Review submitted successfully!";
    } 
    elseif (isset($_POST['cancel_res'])) {
        $stmt = $conn->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $_POST['cancel_id'], $user_id);
        if ($stmt->execute()) $msg = "Reservation cancelled.";
    }
    elseif (isset($_POST['request_refund'])) {
        $res_id = intval($_POST['refund_id']);
        $stmt = $conn->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $res_id, $user_id);
        if ($stmt->execute()) {
            $pay_stmt = $conn->prepare("UPDATE payments SET refund_status = 'requested' WHERE reservation_id = ?");
            $pay_stmt->bind_param("i", $res_id);
            $pay_stmt->execute();
            $msg = "Reservation cancelled. Refund request sent to Admin.";
        }
    }
}

// --- FETCH DATA ---
$sql = "SELECT r.*, ro.room_number, ro.type, 
        (SELECT image_path FROM room_images WHERE room_id = r.room_id LIMIT 1) as room_image, 
        (SELECT COUNT(*) FROM reviews WHERE reservation_id = r.id) as has_review,
        p.payment_method, p.refund_status
        FROM reservations r 
        JOIN rooms ro ON r.room_id = ro.id 
        LEFT JOIN payments p ON r.id = p.reservation_id
        WHERE r.user_id = ? 
        ORDER BY r.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$upcoming = []; 
$history = [];

while ($row = $result->fetch_assoc()) {
    if (in_array($row['status'], ['pending', 'confirmed'])) {
        $upcoming[] = $row;
    } else {
        $history[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Bookings</title>
    <link rel="stylesheet" href="../../css/mybookings.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php require_once '../../includes/navbar.php'; ?>

    <div class="dashboard-container">
        <div class="top-bar">
            <h2>My Bookings</h2>
        </div>

        <?php if($msg): ?><div class="notification"><?php echo $msg; ?></div><?php endif; ?>

        <div class="tabs">
            <div class="tab active" onclick="switchTab('upcoming', event)">Upcoming</div>
            <div class="tab" onclick="switchTab('history', event)">History</div>
        </div>

        <div id="upcoming">
            <?php foreach ($upcoming as $row): ?>
                <?php 
                    $clean_img = str_replace('../', '', $row['room_image'] ?? '');
                    $display_img = "../../../" . $clean_img;
                ?>
                <div class="booking-card">
                    <div class="b-img">
                        <?php if (!empty($clean_img)): ?>
                            <img src="<?php echo htmlspecialchars($display_img); ?>" style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
                            <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; background:#eee;"><i class="fas fa-bed fa-2x"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="b-content">
                        <div class="b-header">
                            <div><h3><?php echo $row['type']; ?></h3><small>#<?php echo $row['id']; ?></small></div>
                            <span class="badge st-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span>
                        </div>
                        <div class="b-details">
                            <div><span>Check-in</span> <?php echo date('M d, Y', strtotime($row['check_in_date'])); ?></div>
                            <div><span>Check-out</span> <?php echo date('M d, Y', strtotime($row['check_out_date'])); ?></div>
                            <div><span>Payment</span> <?php echo ($row['payment_method'] == 'Credit Card') ? 'Credit Card' : 'Pay at Hotel'; ?></div>
                        </div>
                        
                        <div style="margin-top:15px;">
                            <?php if($row['payment_method'] == 'Credit Card' && $row['status'] == 'confirmed'): ?>
                                <form method="POST" onsubmit="return confirm('Cancel reservation and request a refund?');">
                                    <input type="hidden" name="refund_id" value="<?php echo $row['id']; ?>">
                                    <button name="request_refund" class="btn-primary" style="background:#f39c12;">
                                        <i class="fas fa-undo"></i> Cancel & Request Refund
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" onsubmit="return confirm('Are you sure you want to cancel?');">
                                    <input type="hidden" name="cancel_id" value="<?php echo $row['id']; ?>">
                                    <button name="cancel_res" class="btn-primary" style="background:#e74c3c;">
                                        <i class="fas fa-times"></i> Cancel Reservation
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if(empty($upcoming)): ?><div class="empty-msg">No upcoming bookings found.</div><?php endif; ?>
        </div>

        <div id="history" style="display:none;">
            <?php foreach ($history as $row): ?>
                <?php 
                   $clean_img = str_replace('../', '', $row['room_image'] ?? '');
                   $display_img = "../../../" . $clean_img;
                ?>
                <div class="booking-card" style="opacity:0.9;">
                    <div class="b-img">
                         <?php if (!empty($clean_img)): ?>
                            <img src="<?php echo htmlspecialchars($display_img); ?>" style="width:100%; height:100%; object-fit:cover;">
                        <?php else: ?>
                            <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; background:#eee;"><i class="fas fa-bed fa-2x"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="b-content">
                        <div class="b-header">
                            <div><h3><?php echo $row['type']; ?></h3><small>#<?php echo $row['id']; ?></small></div>
                            <span class="badge st-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span>
                        </div>
                        <div class="b-details">
                            <div><span>Check-in</span> <?php echo date('M d, Y', strtotime($row['check_in_date'])); ?></div>
                            <div><span>Check-out</span> <?php echo date('M d, Y', strtotime($row['check_out_date'])); ?></div>
                            <div><span>Payment</span> <?php echo ($row['payment_method'] == 'Credit Card') ? 'Credit Card' : 'Pay at Hotel'; ?></div>
                        </div>

                         <?php if($row['status'] == 'cancelled' && $row['payment_method'] == 'Credit Card'): ?>
                            <div style="margin-top:10px; font-size:0.9rem; font-weight:600;">
                                <?php if($row['refund_status'] == 'requested'): ?>
                                    <span style="color:#e67e22;"><i class="fas fa-clock"></i> Refund Pending</span>
                                <?php elseif($row['refund_status'] == 'completed'): ?>
                                    <span style="color:#27ae60;"><i class="fas fa-check-circle"></i> Refunded</span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if($row['status'] == 'checked-out' && !$row['has_review']): ?>
                            <button class="btn-primary" onclick="openReview('<?php echo $row['id']; ?>', '<?php echo $row['room_id']; ?>')">Rate Stay</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if(empty($history)): ?><div class="empty-msg">No booking history available.</div><?php endif; ?>
        </div>
    </div>

    <div id="reviewModal" class="modal-overlay">
        <div class="modal-box">
            <h3>Rate Your Stay</h3>
            <form method="POST">
                <input type="hidden" name="submit_review" value="1">
                <input type="hidden" name="reservation_id" id="revResId">
                <input type="hidden" name="room_id" id="revRoomId">
                <div class="rating">
                    <input type="radio" name="rating" value="5" id="5"><label for="5">★</label>
                    <input type="radio" name="rating" value="4" id="4"><label for="4">★</label>
                    <input type="radio" name="rating" value="3" id="3"><label for="3">★</label>
                    <input type="radio" name="rating" value="2" id="2"><label for="2">★</label>
                    <input type="radio" name="rating" value="1" id="1"><label for="1">★</label>
                </div>
                <div class="form-group"><textarea name="comment" rows="3" placeholder="Write your experience..." required></textarea></div>
                <div style="display:flex; gap:10px;">
                    <button type="submit" class="btn-primary" style="flex:1;">Submit Review</button>
                    <button type="button" onclick="document.getElementById('reviewModal').style.display='none'" class="btn-primary" style="background:#ccc; flex:1;">Close</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function switchTab(id, e) {
            document.getElementById('upcoming').style.display = 'none';
            document.getElementById('history').style.display = 'none';
            document.getElementById(id).style.display = 'block';
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            e.target.classList.add('active');
        }
        function openReview(res, room) {
            document.getElementById('revResId').value = res;
            document.getElementById('revRoomId').value = room;
            document.getElementById('reviewModal').style.display = 'flex';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target == document.getElementById('reviewModal')) {
                document.getElementById('reviewModal').style.display = "none";
            }
        }
    </script>
</body>
</html>