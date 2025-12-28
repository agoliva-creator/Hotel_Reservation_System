<?php
// admin/pages/dashboard.php

// Ensure DB Connection (Handles different inclusion scopes)
if (!isset($conn)) {
    $path = __DIR__ . '/../../includes/db.php';
    if (file_exists($path)) require_once $path;
    else require_once __DIR__ . '/../includes/db.php';
}

// --- 1. HANDLE QUICK USER ADD ---
$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_quick_user'])) {
    // Sanitize inputs
    $u_name = trim($_POST['username']);
    $u_email = trim($_POST['email']);
    $u_phone = trim($_POST['phone']);
    $u_pass = $_POST['password'];
    $u_confirm = $_POST['confirm_password'];
    $u_role = $_POST['role'];
    
    // Validation
    if (empty($u_name) || empty($u_email) || empty($u_pass) || empty($u_confirm)) {
        $error = "All fields are required.";
    } elseif ($u_pass !== $u_confirm) {
        $error = "Passwords do not match.";
    } else {
        // Check if username or email exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $u_name, $u_email);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $error = "Username or Email already exists.";
        } else {
            // Create User
            $hashed = password_hash($u_pass, PASSWORD_DEFAULT);
            $def_img = 'default_profile.png';
            
            // INSERT with Phone Number
            $stmt = $conn->prepare("INSERT INTO users (username, email, phone, password, role, profile_image) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $u_name, $u_email, $u_phone, $hashed, $u_role, $def_img);
            
            if ($stmt->execute()) {
                $msg = "New user created successfully!";
            } else {
                $error = "Error creating user: " . $conn->error;
            }
        }
    }
}

// --- 2. CALCULATE STATISTICS ---
$today = date('Y-m-d');

// Totals
$res_earn = $conn->query("SELECT SUM(total_amount) as total FROM reservations WHERE status IN ('confirmed', 'checked-in', 'checked-out')");
$earnings = $res_earn->fetch_assoc()['total'] ?? 0;

$arrivals = $conn->query("SELECT COUNT(*) as c FROM reservations WHERE check_in_date = '$today'")->fetch_assoc()['c'];
$departures = $conn->query("SELECT COUNT(*) as c FROM reservations WHERE check_out_date = '$today'")->fetch_assoc()['c'];

// Room Stats for Visualizer
$room_stats = $conn->query("SELECT current_status, COUNT(*) as count FROM rooms GROUP BY current_status");
$r_data = ['available'=>0, 'occupied'=>0, 'cleaning'=>0, 'maintenance'=>0];
$total_rooms = 0;

if ($room_stats) {
    while($row = $room_stats->fetch_assoc()) {
        $r_data[$row['current_status']] = $row['count'];
        $total_rooms += $row['count'];
    }
}

$occupancy_rate = ($total_rooms > 0) ? round(($r_data['occupied'] / $total_rooms) * 100) : 0;

// Recent Bookings
$recent_sql = "SELECT r.*, u.username, ro.room_number, ro.type 
               FROM reservations r 
               JOIN users u ON r.user_id = u.id 
               JOIN rooms ro ON r.room_id = ro.id 
               ORDER BY r.created_at DESC LIMIT 6";
$recent_res = $conn->query($recent_sql);
?>

<link rel="stylesheet" href="css/pages_dashboard.css">

<div class="page-header">
    <div>
        <h2 style="color:#2c3e50; font-weight:800;">Dashboard</h2>
        <p style="color:#7f8c8d; margin-top:5px;">Overview for <?php echo date('l, F j, Y'); ?></p>
    </div>
</div>

<?php if($msg): ?><div class="notification success" style="background:#d4edda; color:#155724; padding:12px; border-radius:6px; margin-bottom:20px;"><i class="fas fa-check-circle"></i> <?php echo $msg; ?></div><?php endif; ?>
<?php if($error): ?><div class="notification error" style="background:#f8d7da; color:#721c24; padding:12px; border-radius:6px; margin-bottom:20px;"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div><?php endif; ?>

<div class="dashboard-stats">
    <div class="stat-card money">
        <div class="stat-icon"><i class="fas fa-peso-sign"></i></div>
        <div class="stat-details">
            <h3>₱ <?php echo number_format($earnings, 2); ?></h3>
            <p>Total Revenue</p>
        </div>
    </div>
    <div class="stat-card percent">
        <div class="stat-icon"><i class="fas fa-chart-pie"></i></div>
        <div class="stat-details">
            <h3><?php echo $occupancy_rate; ?>%</h3>
            <p>Occupancy</p>
        </div>
    </div>
    <div class="stat-card checkins">
        <div class="stat-icon"><i class="fas fa-plane-arrival"></i></div>
        <div class="stat-details">
            <h3><?php echo $arrivals; ?></h3>
            <p>Arrivals</p>
        </div>
    </div>
    <div class="stat-card checkouts">
        <div class="stat-icon"><i class="fas fa-luggage-cart"></i></div>
        <div class="stat-details">
            <h3><?php echo $departures; ?></h3>
            <p>Departures</p>
        </div>
    </div>
</div>

<div class="grid-container">
    
    <div class="dash-card">
        <div class="dash-header">
            <h3>Recent Reservations</h3>
            <a href="dashboard.php?page=reservations" style="font-size:0.85rem; color:#3498db; text-decoration:none;">View All</a>
        </div>
        <table class="admin-table">
            
            <thead>
                <tr>
                    <th>Guest</th>
                    <th>Room</th>
                    <th>Check In</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $recent_res->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div style="font-weight:700; color:#333;"><?php echo htmlspecialchars($row['username']); ?></div>
                        <div style="font-size:0.75rem; color:#888;">#<?php echo $row['id']; ?></div>
                    </td>
                    <td>
                        <div style="font-weight:600;"><?php echo $row['room_number']; ?></div>
                        <div style="font-size:0.75rem; color:#888;"><?php echo $row['type']; ?></div>
                    </td>
                    <td><?php echo date('M d', strtotime($row['check_in_date'])); ?></td>
                    <td><span class="status-badge <?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div class="dash-card">
        <div class="dash-header"><h3>Room Operations</h3></div>
        
        <div class="progress-item">
            <div class="progress-label"><span>Available</span> <span><?php echo $r_data['available']; ?></span></div>
            <div class="progress-track"><div class="progress-fill fill-green" style="width:<?php echo ($total_rooms>0)?($r_data['available']/$total_rooms)*100:0; ?>%"></div></div>
        </div>

        <div class="progress-item">
            <div class="progress-label"><span>Occupied</span> <span><?php echo $r_data['occupied']; ?></span></div>
            <div class="progress-track"><div class="progress-fill fill-red" style="width:<?php echo ($total_rooms>0)?($r_data['occupied']/$total_rooms)*100:0; ?>%"></div></div>
        </div>

        <div class="progress-item">
            <div class="progress-label"><span>Cleaning</span> <span><?php echo $r_data['cleaning']; ?></span></div>
            <div class="progress-track"><div class="progress-fill fill-yellow" style="width:<?php echo ($total_rooms>0)?($r_data['cleaning']/$total_rooms)*100:0; ?>%"></div></div>
        </div>

        <div class="progress-item">
            <div class="progress-label"><span>Maintenance</span> <span><?php echo $r_data['maintenance']; ?></span></div>
            <div class="progress-track"><div class="progress-fill fill-grey" style="width:<?php echo ($total_rooms>0)?($r_data['maintenance']/$total_rooms)*100:0; ?>%"></div></div>
        </div>

        <div style="border-top:1px solid #eee; margin-top:25px; padding-top:20px;">
            <div style="font-size:0.85rem; color:#888; font-weight:700; text-transform:uppercase; margin-bottom:10px;">Quick Actions</div>
            <div class="quick-actions">
                <a href="dashboard.php?page=users_add" class="btn-quick btn-room">
                    <i class="fas fa-plus-circle"></i> Add User
                </a>
                <a href="dashboard.php?page=rooms_add" class="btn-quick btn-room">
                    <i class="fas fa-plus-circle"></i> Add Room
                </a>
            </div>
        </div>
    </div>

</div>

<!-- <div id="userModal" class="modal-overlay">
    <div class="modal-content">
        <span onclick="document.getElementById('userModal').style.display='none'" class="close-modal">&times;</span>
        <h3 style="margin-top:0; color:#2c3e50;">Create New User</h3>
        
        <form method="POST">
            <input type="hidden" name="add_quick_user" value="1">
            
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-input" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-input" required>
            </div>

            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" placeholder="e.g. +1 234 567" class="form-input" required>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-input" required>
            </div>

            <div class="form-group">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-input" required>
            </div>

            <div class="form-group" style="margin-bottom:25px;">
                <label class="form-label">Role</label>
                <select name="role" class="form-input">
                    <option value="receptionist">Receptionist</option>
                    <option value="admin">Admin</option>
                    <option value="guest">Guest</option>
                </select>
            </div>

            <button type="submit" class="btn-submit">Create Account</button>
        </form>
    </div>
</div> -->

<!-- <script>
    // Close modal when clicking outside
    window.onclick = function(e) {
        if(e.target == document.getElementById('userModal')) {
            document.getElementById('userModal').style.display = 'none';
        }
    }
</script> -->