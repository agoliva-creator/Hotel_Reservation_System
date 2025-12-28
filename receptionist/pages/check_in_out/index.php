<?php
// receptionist/pages/check_in_out/index.php

// --- 1. HANDLE POST ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $res_id = intval($_POST['res_id']);
    $room_id = intval($_POST['room_id']);
    $action = $_POST['action'];
    $success_msg = "";
    
    if ($action == 'check_in') {
        // Update Reservation: Checked In
        $conn->query("UPDATE reservations SET status = 'checked-in' WHERE id = $res_id");
        // Update Room: Occupied
        $conn->query("UPDATE rooms SET current_status = 'occupied' WHERE id = $room_id");
        // Log
        $conn->query("INSERT INTO room_status_logs (room_id, old_status, new_status, changed_by) VALUES ($room_id, 'available', 'occupied', {$_SESSION['user_id']})");
        
        $success_msg = "Guest #$res_id Checked In";

    } elseif ($action == 'check_out') {
        // Update Reservation: Checked Out
        $conn->query("UPDATE reservations SET status = 'checked-out' WHERE id = $res_id");
        // Update Room: Cleaning (Standard Protocol)
        $conn->query("UPDATE rooms SET current_status = 'cleaning' WHERE id = $room_id");
        // Log
        $conn->query("INSERT INTO room_status_logs (room_id, old_status, new_status, changed_by) VALUES ($room_id, 'occupied', 'cleaning', {$_SESSION['user_id']})");
        
        $success_msg = "Guest #$res_id Checked Out";
    }

    echo "<script>window.location.href='dashboard.php?page=check_in_out&msg=$success_msg';</script>";
    exit();
}

// --- 2. FETCH DATA ---
$today = date('Y-m-d');
$search_q = trim($_GET['q'] ?? '');

// A. EXPECTED ARRIVALS (Confirmed + Check-in Date <= Today)
$sql_arr = "SELECT r.*, u.username, ro.room_number 
            FROM reservations r
            JOIN users u ON r.user_id = u.id
            JOIN rooms ro ON r.room_id = ro.id
            WHERE r.status = 'confirmed' AND r.check_in_date <= '$today'
            ORDER BY r.check_in_date ASC";
$arrivals = $conn->query($sql_arr);

// B. EXPECTED DEPARTURES (Checked-in + Check-out Date <= Today)
$sql_dep = "SELECT r.*, u.username, ro.room_number 
            FROM reservations r
            JOIN users u ON r.user_id = u.id
            JOIN rooms ro ON r.room_id = ro.id
            WHERE r.status = 'checked-in'
            ORDER BY r.check_out_date ASC"; // Show earliest departures first
$departures = $conn->query($sql_dep);

// C. QUICK SEARCH RESULT (If search submitted)
$search_res = null;
if (!empty($search_q)) {
    $sql_search = "SELECT r.*, u.username, ro.room_number 
                   FROM reservations r
                   JOIN users u ON r.user_id = u.id
                   JOIN rooms ro ON r.room_id = ro.id
                   WHERE (r.id = ? OR u.username LIKE ? OR ro.room_number = ?)
                   AND r.status IN ('confirmed', 'checked-in')
                   LIMIT 1";
    $stmt = $conn->prepare($sql_search);
    $like_q = "%$search_q%";
    $stmt->bind_param("iss", $search_q, $like_q, $search_q);
    $stmt->execute();
    $search_res = $stmt->get_result()->fetch_assoc();
}
?>

<link rel="stylesheet" href="css/pages_checkinout.css">

<div class="page-header">
    <h3>Front Desk Operations</h3>
    <p>Manage daily arrivals and departures.</p>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="notification" style="background:#e0f2f1; color:#00695c; padding:12px; margin-bottom:20px; border-radius:6px; border:1px solid #b2dfdb;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['msg']); ?>
    </div>
<?php endif; ?>

<div class="quick-action-card">
    <div class="qa-title">
        <h4>Quick Lookup</h4>
        <p>Find a reservation by ID, Guest Name, or Room #</p>
    </div>
    <form method="GET" action="dashboard.php" class="qa-form">
        <input type="hidden" name="page" value="check_in_out">
        <input type="text" name="q" class="qa-input" placeholder="e.g. 105, John Doe" value="<?php echo htmlspecialchars($search_q); ?>" required>
        <button type="submit" class="qa-btn"><i class="fas fa-search"></i> Find</button>
    </form>
</div>

<?php if (!empty($search_q)): ?>
    <div class="ops-card" style="margin-bottom:30px; border:2px solid #00838f;">
        <div class="ops-header" style="background:#e0f7fa;">
            <h4><i class="fas fa-search"></i> Search Result</h4>
            <a href="dashboard.php?page=check_in_out" style="font-size:0.85rem; color:#00838f;">Clear Search</a>
        </div>
        <?php if ($search_res): ?>
            <div class="ops-item">
                <div class="guest-info">
                    <div class="g-name"><?php echo htmlspecialchars($search_res['username']); ?></div>
                    <div class="g-meta">
                        <span class="g-room">Room <?php echo $search_res['room_number']; ?></span>
                        <span>#<?php echo $search_res['id']; ?></span>
                        <span><?php echo date('M d', strtotime($search_res['check_in_date'])); ?> - <?php echo date('M d', strtotime($search_res['check_out_date'])); ?></span>
                    </div>
                </div>
                <div>
                    <?php if ($search_res['status'] == 'confirmed'): ?>
                        <form method="POST">
                            <input type="hidden" name="res_id" value="<?php echo $search_res['id']; ?>">
                            <input type="hidden" name="room_id" value="<?php echo $search_res['room_id']; ?>">
                            <input type="hidden" name="action" value="check_in">
                            <button type="submit" class="btn-op btn-in"><i class="fas fa-key"></i> Check In</button>
                        </form>
                    <?php elseif ($search_res['status'] == 'checked-in'): ?>
                        <form method="POST">
                            <input type="hidden" name="res_id" value="<?php echo $search_res['id']; ?>">
                            <input type="hidden" name="room_id" value="<?php echo $search_res['room_id']; ?>">
                            <input type="hidden" name="action" value="check_out">
                            <button type="submit" class="btn-op btn-out"><i class="fas fa-sign-out-alt"></i> Check Out</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state" style="padding:20px;">No active reservation found for "<?php echo htmlspecialchars($search_q); ?>"</div>
        <?php endif; ?>
    </div>
<?php endif; ?>


<div class="ops-grid">
    
    <div class="ops-card">
        <div class="ops-header arrival-head">
            <h4>Expected Arrivals</h4>
            <span class="count-badge"><?php echo $arrivals->num_rows; ?></span>
        </div>
        <div class="ops-list">
            <?php if ($arrivals->num_rows > 0): ?>
                <?php while($row = $arrivals->fetch_assoc()): ?>
                    <div class="ops-item">
                        <div class="guest-info">
                            <div class="g-name"><?php echo htmlspecialchars($row['username']); ?></div>
                            <div class="g-meta">
                                <span class="g-room">Room <?php echo $row['room_number']; ?></span>
                                <span><i class="far fa-clock"></i> <?php echo date('M d', strtotime($row['check_in_date'])); ?></span>
                            </div>
                        </div>
                        <form method="POST" onsubmit="return confirm('Check in <?php echo $row['username']; ?>?');">
                            <input type="hidden" name="res_id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" name="room_id" value="<?php echo $row['room_id']; ?>">
                            <input type="hidden" name="action" value="check_in">
                            <button type="submit" class="btn-op btn-in">
                                <i class="fas fa-check"></i> Check In
                            </button>
                        </form>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>All arrivals processed or none scheduled.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="ops-card">
        <div class="ops-header depart-head">
            <h4>Expected Departures</h4>
            <span class="count-badge"><?php echo $departures->num_rows; ?></span>
        </div>
        <div class="ops-list">
            <?php if ($departures->num_rows > 0): ?>
                <?php while($row = $departures->fetch_assoc()): ?>
                    <div class="ops-item">
                        <div class="guest-info">
                            <div class="g-name"><?php echo htmlspecialchars($row['username']); ?></div>
                            <div class="g-meta">
                                <span class="g-room">Room <?php echo $row['room_number']; ?></span>
                                <span><i class="fas fa-stopwatch"></i> Due: <?php echo date('M d', strtotime($row['check_out_date'])); ?></span>
                            </div>
                        </div>
                        <form method="POST" onsubmit="return confirm('Check out <?php echo $row['username']; ?>?');">
                            <input type="hidden" name="res_id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" name="room_id" value="<?php echo $row['room_id']; ?>">
                            <input type="hidden" name="action" value="check_out">
                            <button type="submit" class="btn-op btn-out">
                                <i class="fas fa-sign-out-alt"></i> Check Out
                            </button>
                        </form>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-walking"></i>
                    <p>No departures pending.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>