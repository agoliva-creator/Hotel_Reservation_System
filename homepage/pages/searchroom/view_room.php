<?php
session_start();
// Path: Up 3 levels to reach the root where includes/ is located
require_once '../../../includes/db.php';
require_once '../../../includes/functions.php';

$room_id = $_GET['room_id'] ?? 0;
$checkin = $_GET['checkin'] ?? '';
$checkout = $_GET['checkout'] ?? '';

// 1. Fetch Room Details
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->bind_param("i", $room_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();

if (!$room) {
    echo "Room not found.";
    exit();
}

// 2. Fetch All Room Images
$img_stmt = $conn->prepare("SELECT image_path FROM room_images WHERE room_id = ?");
$img_stmt->bind_param("i", $room_id);
$img_stmt->execute();
$images = $img_stmt->get_result();
$gallery = [];
while ($row = $images->fetch_assoc()) {
    $gallery[] = $row['image_path'];
}

// Calculate price based on dates if available
$total_price = $room['price'];
if (!empty($checkin) && !empty($checkout)) {
    $days = (strtotime($checkout) - strtotime($checkin)) / (60 * 60 * 24);
    $total_price = $room['price'] * $days;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($room['type']); ?> - AJR Majestic Suites</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../css/searchroom_view.css">
</head>
<body>
    
<div class="view-container">
    <header class="view-header">
        <a href="index.php?checkin=<?php echo $checkin; ?>&checkout=<?php echo $checkout; ?>" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to Search
        </a>
        <h1><?php echo htmlspecialchars($room['type']); ?> <small>(Room <?php echo $room['room_number']; ?>)</small></h1>
    </header>

    <div class="room-grid">
        <div class="gallery-section">
            <div class="main-image">
                <?php if (!empty($gallery)): ?>
                    <img src="../../<?php echo $gallery[0]; ?>" alt="Room Image" id="featured">
                <?php else: ?>
                    <div class="no-image"><i class="fas fa-bed fa-5x"></i></div>
                <?php endif; ?>
            </div>
            <div class="thumbnails">
                <?php foreach ($gallery as $img): ?>
                    <img src="../../<?php echo $img; ?>" onclick="document.getElementById('featured').src=this.src">
                <?php endforeach; ?>
            </div>
        </div>

        <div class="info-section">
            <div class="card detail-card">
                <h3>Room Amenities</h3>
                <ul class="amenities-list">
                    <li><i class="fas fa-user-friends"></i> Max Capacity: <?php echo $room['capacity']; ?> Guests</li>
                    <li><i class="fas fa-wifi"></i> High-Speed Free Wifi</li>
                    <li><i class="fas fa-snowflake"></i> Air Conditioning</li>
                    <li><i class="fas fa-tv"></i> Smart TV with Netflix</li>
                    <li><i class="fas fa-shower"></i> Private Hot Shower</li>
                </ul>

                <hr>

                <h3>Description</h3>
                <p class="description"><?php echo nl2br(htmlspecialchars($room['description'])); ?></p>
            </div>

            <div class="card booking-card">
                <div class="price-info">
                    <span class="label">Rate per Night</span>
                    <span class="amount">₱<?php echo number_format($room['price'], 0); ?></span>
                </div>
                
                <?php if ($checkin && $checkout): ?>
                <div class="booking-dates">
                    <p><strong>Stay:</strong> <?php echo date('M d', strtotime($checkin)); ?> to <?php echo date('M d, Y', strtotime($checkout)); ?></p>
                    <p class="total">Total: ₱<?php echo number_format($total_price, 0); ?></p>
                </div>
                <?php endif; ?>

                <a href="../bookroom/index.php?room_id=<?php echo $room['id']; ?>&checkin=<?php echo $checkin; ?>&checkout=<?php echo $checkout; ?>" class="btn-book">
                    Reserve Now <i class="fas fa-calendar-check"></i>
                </a>
            </div>
        </div>
    </div>
</div>

</body>
</html>