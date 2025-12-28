<?php
// admin/pages/rooms/view.php

$id = $_GET['id'] ?? 0;

// Fetch Room Details with Image
$stmt = $conn->prepare("
    SELECT r.*, 
    (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as image 
    FROM rooms r 
    WHERE r.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();

if (!$room) {
    echo "<div class='error-msg'>Room not found. <a href='dashboard.php?page=rooms'>Return to list</a></div>";
    exit();
}

// Map status to CSS classes for badges
$status_class = [
    'available'   => 'status-available',
    'occupied'    => 'status-occupied',
    'cleaning'    => 'status-cleaning',
    'maintenance' => 'status-maintenance'
];
?>

<link rel="stylesheet" href="css/pages_view_rooms.css">

<div class="page-header">
    <div class="header-titles">
        <h3>Room Details: <?php echo htmlspecialchars($room['room_number']); ?></h3>
        <p>Viewing information for <?php echo htmlspecialchars($room['type']); ?> Room</p>
    </div>
    <div class="header-actions">
        <a href="dashboard.php?page=rooms" class="btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
        <a href="dashboard.php?page=rooms_edit&id=<?php echo $room['id']; ?>" class="btn-primary">
            <i class="fas fa-edit"></i> Edit Room
        </a>
    </div>
</div>

<div class="view-container">
    <div class="view-grid">
        <div class="view-image-card">
            <?php if (!empty($room['image'])): ?>
                <img src="<?php echo $room['image']; ?>" alt="Room Image" class="room-main-img">
            <?php else: ?>
                <div class="no-image-placeholder">
                    <i class="fas fa-image"></i>
                    <p>No Image Available</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="view-details-card">
            <div class="detail-header">
                <span class="status-badge <?php echo $status_class[$room['current_status']]; ?>">
                    <?php echo ucfirst($room['current_status']); ?>
                </span>
                <span class="room-price-tag">₱<?php echo number_format($room['price'], 2); ?> <small>/ night</small></span>
            </div>

            <div class="info-group">
                <label><i class="fas fa-door-open"></i> Room Number</label>
                <div class="info-value"><?php echo htmlspecialchars($room['room_number']); ?></div>
            </div>

            <div class="info-group">
                <label><i class="fas fa-tag"></i> Room Type</label>
                <div class="info-value"><?php echo htmlspecialchars($room['type']); ?></div>
            </div>

            <div class="info-row">
                <div class="info-group">
                    <label><i class="fas fa-users"></i> Capacity</label>
                    <div class="info-value"><?php echo $room['capacity']; ?> Persons</div>
                </div>
                <div class="info-group">
                    <label><i class="fas fa-id-badge"></i> Internal ID</label>
                    <div class="info-value">#<?php echo $room['id']; ?></div>
                </div>
            </div>

            <div class="info-group">
                <label><i class="fas fa-align-left"></i> Description</label>
                <div class="info-value description-text">
                    <?php echo nl2br(htmlspecialchars($room['description'] ?: 'No description provided.')); ?>
                </div>
            </div>
        </div>
    </div>
</div>