<?php
// includes/functions.php

/**
 * Check if a specific room is available for a date range.
 */
function isRoomAvailable($conn, $room_id, $checkin, $checkout) {
    $sql = "SELECT COUNT(*) as count 
            FROM reservations 
            WHERE room_id = ? 
            AND status NOT IN ('cancelled') 
            AND (check_in_date < ? AND check_out_date > ?)";
            
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    
    $stmt->bind_param("iss", $room_id, $checkout, $checkin);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row['count'] == 0;
}

/**
 * Get all available rooms for a specific date range AND fetch their image.
 */
function getAvailableRooms($conn, $checkin, $checkout) {
    $available_rooms = [];
    
    // UPDATED SQL: Selects room details AND the first image found in room_images
    $sql = "SELECT r.*, 
            (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as room_image 
            FROM rooms r 
            WHERE r.current_status != 'maintenance'";
            
    $result = $conn->query($sql);
    
    if ($result) {
        while($room = $result->fetch_assoc()) {
            // Check availability for this specific room
            if (isRoomAvailable($conn, $room['id'], $checkin, $checkout)) {
                $available_rooms[] = $room;
            }
        }
    }
    return $available_rooms;
}
?>