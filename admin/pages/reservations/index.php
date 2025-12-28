<?php
// admin/pages/reservations/index.php

// --- 1. HANDLE POST ACTIONS (Delete / Update Status) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // A. DELETE RESERVATION
    if (isset($_POST['delete_res'])) {
        $res_id = intval($_POST['res_id']);
        $stmt = $conn->prepare("DELETE FROM reservations WHERE id = ?");
        $stmt->bind_param("i", $res_id);
        
        // Preserve current filters when reloading
        $query_string = $_SERVER['QUERY_STRING'];
        if ($stmt->execute()) {
            echo "<script>window.location.href='dashboard.php?$query_string&msg=Reservation Deleted';</script>";
        } else {
            echo "<script>alert('Error deleting reservation: " . $conn->error . "');</script>";
        }
        exit();
    }

    // B. UPDATE STATUS
    if (isset($_POST['update_res_status'])) {
        $res_id = intval($_POST['res_id']);
        $new_status = $_POST['status'];
        $room_id = intval($_POST['room_id']);
        
        $stmt = $conn->prepare("UPDATE reservations SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $res_id);
        $stmt->execute();
        
        // Sync Room Status based on reservation change
        if ($new_status == 'checked-in') {
            $conn->query("UPDATE rooms SET current_status = 'occupied' WHERE id = $room_id");
        } elseif ($new_status == 'checked-out') {
            $conn->query("UPDATE rooms SET current_status = 'cleaning' WHERE id = $room_id");
        } elseif ($new_status == 'cancelled') {
            $conn->query("UPDATE rooms SET current_status = 'available' WHERE id = $room_id");
        }
        
        $query_string = $_SERVER['QUERY_STRING'];
        echo "<script>window.location.href='dashboard.php?$query_string&msg=Status Updated';</script>";
        exit();
    }
}

// --- 2. HANDLE FILTERS ---
// Initialize variables to empty strings to prevent "Undefined variable" errors
$filter_status = $_GET['filter_status'] ?? '';
$search_query = trim($_GET['q'] ?? '');
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$page_num = isset($_GET['page_num']) ? (int)$_GET['page_num'] : 1;
if ($page_num < 1) $page_num = 1;

// Build Query
$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($filter_status)) {
    $where_clauses[] = "r.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if (!empty($search_query)) {
    $where_clauses[] = "(r.id LIKE ? OR u.username LIKE ? OR ro.room_number LIKE ?)";
    $term = "%$search_query%";
    $params[] = $term; $params[] = $term; $params[] = $term;
    $types .= "sss";
}

$where_sql = implode(" AND ", $where_clauses);



// --- 4. PAGINATION & DATA FETCH ---
// First, count total records for pagination
$count_sql = "SELECT COUNT(*) as total FROM reservations r LEFT JOIN users u ON r.user_id = u.id JOIN rooms ro ON r.room_id = ro.id WHERE $where_sql";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total_records = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $per_page);
$offset = ($page_num - 1) * $per_page;

// Fetch the actual data
$sql = "SELECT r.*, u.username, ro.room_number 
        FROM reservations r
        LEFT JOIN users u ON r.user_id = u.id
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
    <h2 style="color:#2c3e50; font-weight:800;">Reservation Management</h2>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="notification success" style="background:#d4edda; color:#155724; padding:12px; margin-bottom:20px; border-radius:8px; border:1px solid #c3e6cb;">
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
                <?php 
                $statuses = ['pending', 'confirmed', 'checked-in', 'checked-out', 'cancelled'];
                foreach($statuses as $s) {
                    $sel = ($filter_status == $s) ? 'selected' : '';
                    echo "<option value='$s' $sel>" . ucfirst($s) . "</option>";
                }
                ?>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label">Search</label>
            <input type="text" name="q" class="filter-input" placeholder="Guest, Room, or ID" value="<?php echo htmlspecialchars($search_query ?? ''); ?>">
        </div>

        <div class="filter-group">
            <label class="filter-label">Rows</label>
            <input type="number" name="per_page" class="filter-input" value="<?php echo $per_page; ?>" style="width:80px;">
        </div>

        <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Filter</button>
        <a href="dashboard.php?page=reservations" class="btn-reset">Reset</a>
        
        
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Guest</th>
                    <th>Room</th>
                    <th>Dates</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if($reservations && $reservations->num_rows > 0): ?>
                    <?php while($row = $reservations->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $row['id']; ?></td>
                        <td>
                            <div style="font-weight:700; color:#2c3e50;"><?php echo htmlspecialchars($row['username'] ?? 'Guest'); ?></div>
                        </td>
                        <td>
                            <span style="font-weight:600; background:#f4f6f9; padding:4px 8px; border-radius:4px;"><?php echo $row['room_number']; ?></span>
                        </td>
                        <td>
                            <div style="font-size:0.85rem; color:#555;">
                                <?php echo date('M d', strtotime($row['check_in_date'])); ?> 
                                <i class="fas fa-arrow-right" style="font-size:0.7rem; color:#ccc; margin:0 5px;"></i> 
                                <?php echo date('M d', strtotime($row['check_out_date'])); ?>
                            </div>
                        </td>
                        <td>
                            <span class="status-badge <?php echo $row['status']; ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:flex; justify-content:flex-end; align-items:center;">
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="res_id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="room_id" value="<?php echo $row['room_id']; ?>">
                                    <input type="hidden" name="update_res_status" value="1">
                                    <select name="status" onchange="this.form.submit()" class="status-select">
                                        <?php foreach($statuses as $s): ?>
                                            <option value="<?php echo $s; ?>" <?php if($row['status'] == $s) echo 'selected'; ?>>
                                                <?php echo ucfirst($s); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>

                                <form method="POST" style="margin:0;" onsubmit="return confirm('Permanently delete this reservation?');">
                                    <input type="hidden" name="res_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="delete_res" class="btn-icon-delete" title="Delete">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center; padding:40px; color:#7f8c8d;">No reservations found matching your filters.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (isset($total_pages) && $total_pages > 1): ?>
        <div class="pagination-container">
            <?php 
                $p = $_GET; 
                unset($p['page_num']);
                for ($i = 1; $i <= $total_pages; $i++): 
                    $p['page_num'] = $i;
                    $url = "dashboard.php?" . http_build_query($p);
                    $active = ($i == $page_num) ? 'active' : '';
            ?>
                <a href="<?php echo $url; ?>" class="page-link <?php echo $active; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>