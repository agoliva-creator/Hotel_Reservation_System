<?php
// receptionist/pages/reservations/index.php

// --- 1. HANDLE ACTIONS (Check-In / Check-Out / Cancel / Pay) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $res_id = intval($_POST['res_id']);
    $room_id = intval($_POST['room_id']);
    $action = $_POST['action'];
    $success_msg = "";
    $error_msg = "";

    if ($action == 'check_in') {
        $conn->query("UPDATE reservations SET status = 'checked-in' WHERE id = $res_id");
        $conn->query("UPDATE rooms SET current_status = 'occupied' WHERE id = $room_id");
        $conn->query("INSERT INTO room_status_logs (room_id, old_status, new_status, changed_by) VALUES ($room_id, 'available', 'occupied', {$_SESSION['user_id']})");
        $success_msg = "Guest Checked In Successfully";

    } elseif ($action == 'check_out') {
        $conn->query("UPDATE reservations SET status = 'checked-out' WHERE id = $res_id");
        $conn->query("UPDATE rooms SET current_status = 'cleaning' WHERE id = $room_id");
        $conn->query("INSERT INTO room_status_logs (room_id, old_status, new_status, changed_by) VALUES ($room_id, 'occupied', 'cleaning', {$_SESSION['user_id']})");
        $success_msg = "Guest Checked Out. Room marked for Cleaning.";

    } elseif ($action == 'cancel') {
        $conn->query("UPDATE reservations SET status = 'cancelled' WHERE id = $res_id");
        $conn->query("UPDATE rooms SET current_status = 'available' WHERE id = $room_id");
        $success_msg = "Reservation Cancelled";

    } elseif ($action == 'approve_payment') {
        // 1. Mark Reservation as Confirmed (if it was pending)
        $conn->query("UPDATE reservations SET status = 'confirmed' WHERE id = $res_id AND status = 'pending'");
        
        // 2. Record Payment (if not exists)
        // Check if payment record exists
        $check_pay = $conn->query("SELECT id FROM payments WHERE reservation_id = $res_id");
        if ($check_pay->num_rows == 0) {
            // Fetch total amount
            $res_data = $conn->query("SELECT total_amount FROM reservations WHERE id = $res_id")->fetch_assoc();
            $amount = $res_data['total_amount'];
            
            // Insert Payment Record
            $stmt = $conn->prepare("INSERT INTO payments (reservation_id, amount, payment_method, status) VALUES (?, ?, 'Cash (Counter)', 'completed')");
            $stmt->bind_param("id", $res_id, $amount);
            $stmt->execute();
        } else {
            // Update existing payment to completed
            $conn->query("UPDATE payments SET status = 'completed', payment_method = 'Cash (Counter)' WHERE reservation_id = $res_id");
        }
        
        $success_msg = "Payment Received. Reservation Confirmed.";
    }

    $query_string = $_SERVER['QUERY_STRING'];
    echo "<script>window.location.href='dashboard.php?$query_string&msg=$success_msg';</script>";
    exit();
}

// --- 2. FILTERS & SEARCH (Same as before) ---
$filter_status = $_GET['filter_status'] ?? '';
$search_query = trim($_GET['q'] ?? '');
$filter_date = $_GET['date'] ?? '';
$per_page = 10;
$page_num = isset($_GET['page_num']) ? max(1, (int)$_GET['page_num']) : 1;

$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($filter_status)) {
    $where_clauses[] = "r.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}
if (!empty($filter_date)) {
    $where_clauses[] = "(r.check_in_date = ? OR r.check_out_date = ?)";
    $params[] = $filter_date; $params[] = $filter_date;
    $types .= "ss";
}
if (!empty($search_query)) {
    $where_clauses[] = "(u.username LIKE ? OR ro.room_number LIKE ? OR r.id LIKE ?)";
    $term = "%$search_query%";
    $params[] = $term; $params[] = $term; $params[] = $term;
    $types .= "sss";
}
$where_sql = implode(" AND ", $where_clauses);

// --- 3. PAGINATION & DATA ---
$count_sql = "SELECT COUNT(*) as total FROM reservations r JOIN users u ON r.user_id = u.id JOIN rooms ro ON r.room_id = ro.id WHERE $where_sql";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total_records = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $per_page);
$offset = ($page_num - 1) * $per_page;

// Fetch Data + Payment Status
$sql = "SELECT r.*, u.username, u.phone, ro.room_number, 
        (SELECT status FROM payments WHERE reservation_id = r.id LIMIT 1) as payment_status
        FROM reservations r
        JOIN users u ON r.user_id = u.id
        JOIN rooms ro ON r.room_id = ro.id
        WHERE $where_sql
        ORDER BY r.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $per_page; $params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$reservations = $stmt->get_result();
?>

<link rel="stylesheet" href="css/pages_reservations.css">

<div class="page-header">
    <h3>Reservation Management</h3>
    <div style="font-size:0.9rem; color:#666;">Manage guest check-ins, payments, and details.</div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="notification" style="background:#e0f2f1; color:#00695c; padding:12px; margin-bottom:20px; border-radius:6px; border:1px solid #b2dfdb;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['msg']); ?>
    </div>
<?php endif; ?>

<div class="filters-card">
    <form method="GET" action="dashboard.php" class="filters-form">
        <input type="hidden" name="page" value="reservations">
        
        <div class="filter-group">
            <label class="filter-label">Status</label>
            <select name="filter_status" class="filter-select">
                <option value="">All Statuses</option>
                <option value="confirmed" <?php if($filter_status=='confirmed') echo 'selected'; ?>>Confirmed</option>
                <option value="checked-in" <?php if($filter_status=='checked-in') echo 'selected'; ?>>Checked In</option>
                <option value="pending" <?php if($filter_status=='pending') echo 'selected'; ?>>Pending</option>
                <option value="cancelled" <?php if($filter_status=='cancelled') echo 'selected'; ?>>Cancelled</option>
            </select>
        </div>
        <div class="filter-group">
            <label class="filter-label">Date</label>
            <input type="date" name="date" class="filter-input" value="<?php echo htmlspecialchars($filter_date); ?>">
        </div>
        <div class="filter-group">
            <label class="filter-label">Search</label>
            <input type="text" name="q" class="filter-input" placeholder="Guest Name, Room, ID" value="<?php echo htmlspecialchars($search_query); ?>">
        </div>
        <button type="submit" class="btn-primary">Filter</button>
        <a href="dashboard.php?page=reservations" class="btn-reset">Reset</a>
    </form>
</div>

<div class="table-responsive">
    <table class="rec-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Guest</th>
                <th>Room</th>
                <th>Payment</th>
                <th>Status</th>
                <th style="text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($reservations->num_rows > 0): ?>
                <?php while($row = $reservations->fetch_assoc()): ?>
                    <tr>
                        <td><strong>#<?php echo $row['id']; ?></strong></td>
                        <td>
                            <div style="font-weight:600;"><?php echo htmlspecialchars($row['username']); ?></div>
                            <div style="font-size:0.85rem; color:#777;"><?php echo htmlspecialchars($row['phone']); ?></div>
                        </td>
                        <td><span style="background:#f5f5f5; padding:4px 8px; border-radius:4px;"><?php echo $row['room_number']; ?></span></td>
                        <td>
                            <?php if ($row['payment_status'] == 'completed'): ?>
                                <span style="color:#2e7d32; font-weight:600;"><i class="fas fa-check"></i> Paid</span>
                            <?php else: ?>
                                <span style="color:#c62828; font-weight:600;">Unpaid</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="status-badge <?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                        <td style="text-align:right;">
                            
                            <?php if (($row['status'] == 'pending' || $row['status'] == 'confirmed') && $row['payment_status'] != 'completed'): ?>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Confirm payment of $<?php echo $row['total_amount']; ?> received?');">
                                    <input type="hidden" name="res_id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="action" value="approve_payment">
                                    <button type="submit" class="btn-checkin" style="background:#fbc02d; color:#333;">
                                        <i class="fas fa-coins"></i> Pay
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($row['status'] == 'confirmed'): ?>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Check in this guest?');">
                                    <input type="hidden" name="res_id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="room_id" value="<?php echo $row['room_id']; ?>">
                                    <input type="hidden" name="action" value="check_in">
                                    <button type="submit" class="btn-checkin"><i class="fas fa-key"></i> In</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($row['status'] == 'checked-in'): ?>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Check out guest?');">
                                    <input type="hidden" name="res_id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="room_id" value="<?php echo $row['room_id']; ?>">
                                    <input type="hidden" name="action" value="check_out">
                                    <button type="submit" class="btn-checkout"><i class="fas fa-sign-out-alt"></i> Out</button>
                                </form>
                            <?php endif; ?>

                            <?php if (in_array($row['status'], ['pending', 'confirmed'])): ?>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Cancel reservation?');">
                                    <input type="hidden" name="res_id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="room_id" value="<?php echo $row['room_id']; ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn-cancel"><i class="fas fa-times"></i></button>
                                </form>
                            <?php endif; ?>

                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center; padding:30px; color:#999;">No reservations found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php 
            $p = $_GET; unset($p['page_num']);
            for ($i = 1; $i <= $total_pages; $i++): 
                $p['page_num'] = $i;
                $url = "dashboard.php?" . http_build_query($p);
        ?>
            <a href="<?php echo $url; ?>" class="page-link <?php echo ($i==$page_num)?'active':''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>