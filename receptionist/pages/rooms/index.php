<?php
// receptionist/pages/rooms/index.php

// --- 1. HANDLE STATUS UPDATES ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $room_id = intval($_POST['room_id']);
    $new_status = $_POST['new_status'];
    $current_status = $_POST['old_status']; // For logging

    // Update Room
    $stmt = $conn->prepare("UPDATE rooms SET current_status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $room_id);
    
    if ($stmt->execute()) {
        // Log the change
        $log = $conn->prepare("INSERT INTO room_status_logs (room_id, old_status, new_status, changed_by) VALUES (?, ?, ?, ?)");
        $user_id = $_SESSION['user_id'];
        $log->bind_param("sssi", $room_id, $current_status, $new_status, $user_id);
        $log->execute();
        
        $msg = "Room updated to " . ucfirst($new_status);
    } else {
        $msg = "Error updating room.";
    }
    
    // Redirect to prevent resubmission
    $query_string = $_SERVER['QUERY_STRING'];
    echo "<script>window.location.href='dashboard.php?$query_string&msg=$msg';</script>";
    exit();
}

// --- 2. FILTERS ---
$filter_status = $_GET['status'] ?? '';
$search_q = trim($_GET['q'] ?? '');

$where = ["1=1"];
$params = [];
$types = "";

if (!empty($filter_status)) {
    $where[] = "current_status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if (!empty($search_q)) {
    $where[] = "(room_number LIKE ? OR type LIKE ?)";
    $term = "%$search_q%";
    $params[] = $term; $params[] = $term;
    $types .= "ss";
}

$where_sql = implode(" AND ", $where);

// --- 3. FETCH ROOMS ---
$sql = "SELECT * FROM rooms WHERE $where_sql ORDER BY room_number ASC";
$stmt = $conn->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$rooms = $stmt->get_result();
?>

<link rel="stylesheet" href="css/pages_rooms.css">

<div class="page-header">
    <h3>Room Status Rack</h3>
    <div style="font-size:0.9rem; color:#777;">Real-time housekeeping and availability.</div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="notification" style="background:#e0f2f1; color:#00695c; padding:10px; margin-bottom:20px; border-radius:6px; border:1px solid #b2dfdb;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['msg']); ?>
    </div>
<?php endif; ?>

<div class="filters-card">
    <form method="GET" action="dashboard.php" class="filters-form">
        <input type="hidden" name="page" value="rooms">
        
        <div class="filter-group">
            <label class="filter-label">Filter Status</label>
            <select name="status" class="filter-select">
                <option value="">All Rooms</option>
                <option value="available" <?php if($filter_status=='available') echo 'selected'; ?>>Available</option>
                <option value="occupied" <?php if($filter_status=='occupied') echo 'selected'; ?>>Occupied</option>
                <option value="cleaning" <?php if($filter_status=='cleaning') echo 'selected'; ?>>Cleaning / Dirty</option>
                <option value="maintenance" <?php if($filter_status=='maintenance') echo 'selected'; ?>>Maintenance</option>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label">Search</label>
            <input type="text" name="q" class="filter-input" placeholder="Room #" value="<?php echo htmlspecialchars($search_q); ?>">
        </div>

        <button type="submit" class="btn-filter">Filter</button>
        <a href="dashboard.php?page=rooms" class="btn-reset">Reset</a>
    </form>
</div>

<div class="room-grid">
    <?php if ($rooms->num_rows > 0): ?>
        <?php while($room = $rooms->fetch_assoc()): ?>
            <div class="room-card <?php echo $room['current_status']; ?>">
                <div class="room-header">
                    <span class="room-num"><?php echo $room['room_number']; ?></span>
                    <span class="room-type"><?php echo $room['type']; ?></span>
                </div>
                
                <div class="room-body">
                    <span class="status-indicator <?php echo $room['current_status']; ?>">
                        <?php echo ucfirst($room['current_status']); ?>
                    </span>
                    <div style="font-size:0.85rem; color:#777;">
                        Capacity: <?php echo $room['capacity']; ?> | $<?php echo number_format($room['price'],0); ?>
                    </div>
                </div>

                <div class="room-actions">
                    <?php if ($room['current_status'] == 'cleaning'): ?>
                        <form method="POST">
                            <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                            <input type="hidden" name="old_status" value="cleaning">
                            <input type="hidden" name="new_status" value="available">
                            <input type="hidden" name="update_status" value="1">
                            <button type="submit" class="btn-status-action btn-mark-clean">
                                <i class="fas fa-check"></i> Mark Clean / Available
                            </button>
                        </form>
                    
                    <?php elseif ($room['current_status'] == 'available'): ?>
                        <form method="POST" onsubmit="return confirm('Mark Room <?php echo $room['room_number']; ?> for Maintenance?');">
                            <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                            <input type="hidden" name="old_status" value="available">
                            <input type="hidden" name="new_status" value="maintenance">
                            <input type="hidden" name="update_status" value="1">
                            <button type="submit" class="btn-status-action btn-mark-maint">
                                <i class="fas fa-tools"></i> Mark Maintenance
                            </button>
                        </form>

                    <?php elseif ($room['current_status'] == 'maintenance'): ?>
                        <form method="POST">
                            <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                            <input type="hidden" name="old_status" value="maintenance">
                            <input type="hidden" name="new_status" value="available">
                            <input type="hidden" name="update_status" value="1">
                            <button type="submit" class="btn-status-action btn-mark-avail">
                                <i class="fas fa-check-circle"></i> Mark Repaired / Available
                            </button>
                        </form>

                    <?php elseif ($room['current_status'] == 'occupied'): ?>
                        <div style="color:#c62828; font-size:0.85rem; padding:5px;">
                            <i class="fas fa-user-lock"></i> Currently Occupied
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div style="grid-column: 1/-1; text-align:center; padding:50px; color:#999;">
            No rooms found matching filters.
        </div>
    <?php endif; ?>
</div>