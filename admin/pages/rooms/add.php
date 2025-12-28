<?php
// admin/pages/rooms/add.php
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $room_number = trim($_POST['room_number']);
    $type = trim($_POST['type']);
    $price = floatval($_POST['price']);
    $capacity = intval($_POST['capacity']);
    $status = $_POST['current_status'];
    $description = trim($_POST['description']);

    // Check Duplicate
    $check = $conn->query("SELECT id FROM rooms WHERE room_number = '$room_number'");
    if ($check->num_rows > 0) {
        $error = "Room Number '$room_number' already exists.";
    } else {
        $stmt = $conn->prepare("INSERT INTO rooms (room_number, type, price, capacity, description, current_status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdiss", $room_number, $type, $price, $capacity, $description, $status);

        if ($stmt->execute()) {
            $new_id = $conn->insert_id;
            
            // Image Upload
            if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] == 0) {
                $target_dir = "../uploads/rooms/";
                if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
                
                $ext = strtolower(pathinfo($_FILES['room_image']['name'], PATHINFO_EXTENSION));
                $target = $target_dir . "room_" . $new_id . "_" . time() . "." . $ext;
                
                if (move_uploaded_file($_FILES['room_image']['tmp_name'], $target)) {
                    $conn->query("INSERT INTO room_images (room_id, image_path) VALUES ($new_id, '$target')");
                }
            }
            echo "<script>window.location.href='dashboard.php?page=rooms&msg=Room Added Successfully';</script>";
            exit();
        } else {
            $error = "Database Error: " . $conn->error;
        }
    }
}
?>

<link rel="stylesheet" href="css/pages_rooms.css">

<div class="page-header">
    <h3>Add New Room</h3>
    <a href="dashboard.php?page=rooms" class="btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
</div>

<div class="form-card">
    <?php if($error): ?>
        <div class="notification error" style="background:#ffebee; color:#c62828; padding:15px; border-radius:6px; margin-bottom:20px; border:1px solid #ffcdd2;">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="form-grid">
        
        <div>
            <label class="form-label">Room Image</label>
            <div class="image-upload-area" onclick="document.getElementById('fileInput').click()">
                <div class="upload-placeholder">
                    <i class="fas fa-cloud-upload-alt" style="font-size:2rem; margin-bottom:10px;"></i><br>Click to Upload
                </div>
                <img id="imagePreview" class="preview-img" style="display:none;">
            </div>
            <input type="file" name="room_image" id="fileInput" accept="image/*" style="display:none;" onchange="previewImage(this)">
        </div>

        <div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Room Number</label>
                    <input type="text" name="room_number" required placeholder="e.g. 101" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-control">
                        <option value="Single">Single Room</option>
                        <option value="Double">Double Room</option>
                        <option value="Deluxe">Deluxe Room</option>
                        <option value="Family">Family Room</option>
                        <option value="Suite">Suite Room</option>
                        <option value="Premuim">Premuim Room</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Price (₱)</label>
                    <input type="number" name="price" step="0.01" required placeholder="0.00" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Capacity</label>
                    <input type="number" name="capacity" value="2" min="1" required class="form-control">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Initial Status</label>
                <select name="current_status" class="form-control">
                    <option value="available">Available</option>
                    <option value="cleaning">Cleaning</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" rows="3" class="form-control" placeholder="Room amenities..."></textarea>
            </div>

            <button type="submit" class="btn-primary" style="width:100%; justify-content:center;">
                <i class="fas fa-save"></i> Save Room
            </button>
        </div>
    </form>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imagePreview').src = e.target.result;
            document.getElementById('imagePreview').style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>