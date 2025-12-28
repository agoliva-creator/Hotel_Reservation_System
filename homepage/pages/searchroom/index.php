<?php
session_start();
// Adjust paths: Up 3 levels to root (homepage -> pages -> searchroom -> root)
require_once '../../../includes/db.php';
require_once '../../../includes/functions.php';

$checkin = $_GET['checkin'] ?? '';
$checkout = $_GET['checkout'] ?? '';
$category = $_GET['category'] ?? 'all'; 

$error = '';
$rooms = [];
$filtered_rooms = [];

if (empty($checkin) || empty($checkout)) {
    $error = "Please select both check-in and check-out dates.";
} elseif (strtotime($checkin) >= strtotime($checkout)) {
    $error = "Check-out date must be after check-in date.";
} else {
    // 1. Get ALL available rooms
    $rooms = getAvailableRooms($conn, $checkin, $checkout);
    
    // 2. Filter by Category
    if (!empty($rooms)) {
        foreach($rooms as $r) {
            if ($category === 'all' || $r['type'] === $category) {
                $filtered_rooms[] = $r;
            }
        }
    }
}

$nights = 0;
if (!$error) {
    $diff = strtotime($checkout) - strtotime($checkin);
    $nights = round($diff / (60 * 60 * 24));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Available Rooms - AJR Hotel</title>
    <link rel="stylesheet" href="../../css/searchroom.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php require_once '../../includes/navbar.php'; ?>

    <div class="results-container">
        <?php if ($error): ?>
            <div class="notification error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <p><a href="../../dashboard.php">Go back to search</a></p>
            </div>
        <?php else: ?>
            <div class="search-header">
                <h1>Available Rooms</h1>
                <p>
                    Results for 
                    <strong><?php echo ($category == 'all') ? 'All Rooms' : htmlspecialchars($category); ?></strong> 
                    from 
                    <strong><?php echo date('M d', strtotime($checkin)); ?></strong> to <strong><?php echo date('M d', strtotime($checkout)); ?></strong> 
                    (<?php echo $nights; ?> Nights)
                </p>
                <a href="../../dashboard.php">Change Search</a>
            </div>

            <?php if (empty($filtered_rooms)): ?>
                <div class="notification empty-state">
                    <h3>No rooms available</h3>
                    <p>Sorry, we don't have any <?php echo ($category != 'all') ? htmlspecialchars($category) : ''; ?> rooms available for these dates.</p>
                    <a href="../../dashboard.php" class="btn-primary" style="display:inline-block; margin-top:15px;">Check Other Dates</a>
                </div>
            <?php else: ?>
                <div class="rooms-container">
                    <?php foreach ($filtered_rooms as $room): ?>
                        <?php 
                            $raw_img = $room['room_image'] ?? ''; 
                            $clean_img = str_replace('../', '', $raw_img);
                            $display_img = "../../../" . $clean_img;
                        ?>
                        <div class="room-card">
                            <div class="room-img-box">
                                <?php if (!empty($clean_img)): ?>
                                    <img src="<?php echo htmlspecialchars($display_img); ?>" alt="Room Image">
                                <?php else: ?>
                                    <i class="fas fa-bed fa-3x" style="color:#ccc;"></i>
                                <?php endif; ?>
                            </div>
                            <div class="room-info">
                                <h3><?php echo htmlspecialchars($room['type']); ?> <small>(<?php echo $room['room_number']; ?>)</small></h3>
                                <div class="room-features">
                                    <span><i class="fas fa-user-friends"></i> <?php echo $room['capacity']; ?> Guests</span>
                                    <span><i class="fas fa-wifi"></i> Free Wifi</span>
                                </div>
                                <p class="room-desc">
                                    <?php echo htmlspecialchars(substr($room['description'] ?? '', 0, 100)) . '...'; ?>
                                </p>

                                <div class="room-footer">
                                    <div class="price">₱<?php echo number_format($room['price'], 0); ?></div>
                                    
                                    <div class="footer-actions" style="display:flex; align-items:center; gap:15px;">
                                        <a href="view_room.php?room_id=<?php echo $room['id']; ?>&checkin=<?php echo $checkin; ?>&checkout=<?php echo $checkout; ?>" 
                                           class="view-link" 
                                           style="color:var(--primary); font-weight:600; font-size:0.9rem; transition:0.3s;">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        
                                        <a href="../bookroom/index.php?room_id=<?php echo $room['id']; ?>&checkin=<?php echo $checkin; ?>&checkout=<?php echo $checkout; ?>" 
                                           class="btn-primary">Book Now</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>