<?php
// admin/pages/rooms/edit.php

$id = $_GET['id'] ?? 0;
$error = '';

// Fetch Data
$stmt = $conn->prepare("SELECT r.*, (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as image FROM rooms r WHERE r.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();

if (!$room) { echo "Room not found."; exit(); }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $room_number = $_POST['room_number'];
    $type = $_POST['type'];
    $price = $_POST['price'];
    $capacity = $_POST['capacity'];
    $status = $_POST['current_status'];
    $description = $_POST['description'];

    $update = $conn->prepare("UPDATE rooms SET room_number=?, type=?, price=?, capacity=?, current_status=?, description=? WHERE id=?");
    $update->bind_param("ssdissi", $room_number, $type, $price, $capacity, $status, $description, $id);
    
    if ($update->execute()) {
        // Handle Image
        if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] == 0) {
            $target_dir = "../uploads/rooms/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true); // Ensure dir exists
            
            $ext = strtolower(pathinfo($_FILES['room_image']['name'], PATHINFO_EXTENSION));
            
            // Delete old
            if (!empty($room['image']) && file_exists($room['image'])) unlink($room['image']);
            $conn->query("DELETE FROM room_images WHERE room_id = $id");

            $target = $target_dir . "room_" . $id . "_" . time() . "." . $ext;
            if (move_uploaded_file($_FILES['room_image']['tmp_name'], $target)) {
                $conn->query("INSERT INTO room_images (room_id, image_path) VALUES ($id, '$target')");
            }
        }
        echo "<script>window.location.href='dashboard.php?page=rooms&msg=Room Updated Successfully';</script>";
        exit();
    } else {
        $error = "Update failed: " . $conn->error;
    }
}
?>

<link rel="stylesheet" href="css/pages_rooms.css">

<div class="page-header">
    <h3>Edit Room: <?php echo htmlspecialchars($room['room_number']); ?></h3>
    <a href="dashboard.php?page=rooms" class="btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
</div>

<div class="form-card">
    <?php if($error): ?><div class="notification error" style="background:#ffebee; color:#c62828; padding:15px; margin-bottom:20px;"><?php echo $error; ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="form-grid">
        
        <div>
            <label class="form-label">Room Image</label>
            <div class="image-upload-area" onclick="document.getElementById('fileInput').click()">
                <?php if (!empty($room['image'])): ?>
                    <img id="imagePreview" src="<?php echo $room['image']; ?>" class="preview-img">
                <?php else: ?>
                    <div class="upload-placeholder"><i class="fas fa-cloud-upload-alt" style="font-size:2rem;"></i><br>Upload Image</div>
                    <img id="imagePreview" class="preview-img" style="display:none;">
                <?php endif; ?>
            </div>
            <input type="file" name="room_image" id="fileInput" accept="image/*" style="display:none;" onchange="previewImage(this)">
        </div>

        <div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Room Number</label>
                    <input type="text" name="room_number" value="<?php echo htmlspecialchars($room['room_number']); ?>" required class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-control">
                        <?php foreach(['Single','Double','Deluxe','Family','Suite','Premuim'] as $t): ?>
                            <option value="<?php echo $t; ?>" <?php echo ($room['type']==$t)?'selected':''; ?>><?php echo $t; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Price ($)</label>
                    <input type="number" name="price" step="0.01" value="<?php echo $room['price']; ?>" required class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="current_status" class="form-control">
                        <?php foreach(['available','occupied','cleaning','maintenance'] as $s): ?>
                            <option value="<?php echo $s; ?>" <?php echo ($room['current_status']==$s)?'selected':''; ?>><?php echo ucfirst($s); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Capacity</label>
                <input type="number" name="capacity" value="<?php echo $room['capacity']; ?>" required class="form-control">
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" rows="4" class="form-control"><?php echo htmlspecialchars($room['description']); ?></textarea>
            </div>

            <button type="submit" class="btn-primary" style="width:100%; justify-content:center;">
                <i class="fas fa-save"></i> Save Changes
            </button>
        </div>
    </form>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.getElementById('imagePreview');
            img.src = e.target.result;
            img.style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>