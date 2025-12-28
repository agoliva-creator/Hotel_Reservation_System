<?php
// receptionist/pages/dashboard.php
$today = date('Y-m-d');

// 1. Stats
$arrivals = $conn->query("SELECT COUNT(*) as c FROM reservations WHERE check_in_date = '$today' AND status = 'confirmed'")->fetch_assoc()['c'];
$departures = $conn->query("SELECT COUNT(*) as c FROM reservations WHERE check_out_date = '$today' AND status = 'checked-in'")->fetch_assoc()['c'];
$in_house = $conn->query("SELECT COUNT(*) as c FROM reservations WHERE status = 'checked-in'")->fetch_assoc()['c'];
$pending = $conn->query("SELECT COUNT(*) as c FROM reservations WHERE status = 'pending'")->fetch_assoc()['c'];

// 2. Today's Arrivals
$arr_sql = "SELECT r.*, u.username, ro.room_number 
            FROM reservations r 
            JOIN users u ON r.user_id = u.id 
            JOIN rooms ro ON r.room_id = ro.id 
            WHERE r.check_in_date = '$today' AND r.status = 'confirmed' 
            LIMIT 5";
$arr_res = $conn->query($arr_sql);
?>

<div class="stats-grid">
    <div class="stat-box sb-blue">
        <div class="stat-icon"><i class="fas fa-plane-arrival"></i></div>
        <div class="stat-info">
            <h3><?php echo $arrivals; ?></h3>
            <p>Expected Arrivals</p>
        </div>
    </div>
    <div class="stat-box sb-orange">
        <div class="stat-icon"><i class="fas fa-sign-out-alt"></i></div>
        <div class="stat-info">
            <h3><?php echo $departures; ?></h3>
            <p>Expected Departures</p>
        </div>
    </div>
    <div class="stat-box sb-green">
        <div class="stat-icon"><i class="fas fa-bed"></i></div>
        <div class="stat-info">
            <h3><?php echo $in_house; ?></h3>
            <p>In-House Guests</p>
        </div>
    </div>
    <div class="stat-box sb-purple">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <h3><?php echo $pending; ?></h3>
            <p>Pending Requests</p>
        </div>
    </div>
</div>

<div style="margin-bottom:30px; display:flex; gap:15px;">
    <a href="dashboard.php?page=walk_in" style="background:#00838f; color:white; padding:15px 25px; border-radius:8px; text-decoration:none; display:flex; align-items:center; gap:10px; font-weight:600; box-shadow:0 4px 10px rgba(0,131,143,0.3); transition:0.3s;">
        <i class="fas fa-user-plus" style="font-size:1.2rem;"></i> 
        <div>
            <div style="font-size:1rem;">Walk-In Check-In</div>
            <div style="font-size:0.8rem; opacity:0.9;">Create Reservation & Check In</div>
        </div>
    </a>

    <a href="dashboard.php?page=rooms" style="background:#fff; color:#555; padding:15px 25px; border-radius:8px; text-decoration:none; display:flex; align-items:center; gap:10px; font-weight:600; border:1px solid #ddd; transition:0.3s;">
        <i class="fas fa-th" style="font-size:1.2rem; color:#00838f;"></i> 
        <div>
            <div style="font-size:1rem;">View Room Rack</div>
            <div style="font-size:0.8rem; color:#777;">Check Status</div>
        </div>
    </a>
</div>

<h3 style="margin-bottom:15px; color:#444;">Today's Arrivals</h3>
<div class="table-responsive" style="background:white; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.05);">
    <table style="width:100%; border-collapse:collapse;">
        <tr style="background:#f8f9fa; text-align:left; border-bottom:2px solid #eee;">
            <th style="padding:15px; color:#666;">Guest</th>
            <th style="padding:15px; color:#666;">Room</th>
            <th style="padding:15px; color:#666;">Status</th>
            <th style="padding:15px; text-align:right; color:#666;">Action</th>
        </tr>
        <?php while($row = $arr_res->fetch_assoc()): ?>
            <tr style="border-bottom:1px solid #f0f0f0;">
                <td style="padding:15px; font-weight:bold; color:#333;"><?php echo htmlspecialchars($row['username']); ?></td>
                <td style="padding:15px;"><?php echo $row['room_number']; ?></td>
                <td style="padding:15px;"><span style="background:#e3f2fd; color:#0277bd; padding:4px 10px; border-radius:15px; font-size:0.8rem; font-weight:600;">Confirmed</span></td>
                <td style="padding:15px; text-align:right;">
                    <a href="dashboard.php?page=check_in_out&id=<?php echo $row['id']; ?>" style="background:#00838f; color:white; padding:6px 12px; border-radius:4px; text-decoration:none; font-size:0.85rem;">
                        Check In <i class="fas fa-arrow-right"></i>
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if($arr_res->num_rows == 0): ?>
            <tr><td colspan="4" style="padding:30px; text-align:center; color:#999;">No pending arrivals for today.</td></tr>
        <?php endif; ?>
    </table>
</div>