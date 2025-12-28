<?php
// admin/pages/rooms/index.php

// --- 1. INITIALIZE FILTER VARIABLES ---
$filter_status = $_GET['filter_status'] ?? '';
$search_query  = $_GET['q'] ?? '';
$per_page      = isset($_GET['per_page']) ? intval($_GET['per_page']) : 10;
$page_num      = isset($_GET['page_num']) ? intval($_GET['page_num']) : 1;

// --- 2. BUILD DYNAMIC WHERE CLAUSE ---
$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($filter_status)) {
    $where_clauses[] = "r.current_status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if (!empty($search_query)) {
    $where_clauses[] = "(r.room_number LIKE ? OR r.type LIKE ?)";
    $search_param = "%$search_query%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$where_sql = implode(" AND ", $where_clauses);

// --- 3. PAGINATION LOGIC ---
$count_sql = "SELECT COUNT(*) as total FROM rooms r WHERE $where_sql";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total_records = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $per_page);
$offset = ($page_num - 1) * $per_page;

// --- 4. FETCH FILTERED ROOMS ---
$sql = "SELECT r.*, 
        (SELECT image_path FROM room_images WHERE room_id = r.id LIMIT 1) as image 
        FROM rooms r 
        WHERE $where_sql 
        ORDER BY r.room_number ASC 
        LIMIT ? OFFSET ?";

// Add limit and offset to parameters
$params[] = $per_page; 
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rooms = $stmt->get_result();
?>

<link rel="stylesheet" href="css/pages_rooms.css">

<div class="page-header">
    <div class="header-titles">
        <h3>Room Management</h3>
        <p>Displaying <?php echo $total_records; ?> total rooms</p>
    </div>
    <a href="dashboard.php?page=rooms_add" class="btn-primary">
        <i class="fas fa-plus"></i> Add New Room
    </a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="notification success" style="background:#d4edda; color:#155724; padding:12px; margin-bottom:20px; border-radius:8px; border: 1px solid #c3e6cb;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['msg']); ?>
    </div>
<?php endif; ?>

<div class="filters-card" style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 25px;">
    <form method="GET" action="dashboard.php" class="filters-form" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end;">
        <input type="hidden" name="page" value="rooms">
        
        <div class="filter-group" style="display: flex; flex-direction: column; gap: 5px;">
            <label class="filter-label" style="font-size: 0.85rem; font-weight: 700; color: #2c3e50; text-transform: uppercase;">Status</label>
            <select name="filter_status" class="filter-select" style="padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
                <option value="">All Statuses</option>
                <?php foreach(['available','occupied','cleaning','maintenance'] as $s): ?>
                    <option value="<?php echo $s; ?>" <?php echo ($filter_status==$s)?'selected':''; ?>><?php echo ucfirst($s); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group" style="display: flex; flex-direction: column; gap: 5px;">
            <label class="filter-label" style="font-size: 0.85rem; font-weight: 700; color: #2c3e50; text-transform: uppercase;">Search</label>
            <input type="text" name="q" class="filter-input" placeholder="Room # or Type" value="<?php echo htmlspecialchars($search_query); ?>" style="padding: 10px; border: 1px solid #ddd; border-radius: 6px;">
        </div>

        <div class="filter-group" style="display: flex; flex-direction: column; gap: 5px;">
            <label class="filter-label" style="font-size: 0.85rem; font-weight: 700; color: #2c3e50; text-transform: uppercase;">Rows</label>
            <input type="number" name="per_page" class="filter-input" style="width:80px; padding: 10px; border: 1px solid #ddd; border-radius: 6px;" value="<?php echo $per_page; ?>">
        </div>

        <button type="submit" class="btn-primary" style="height:42px; padding: 0 20px;"><i class="fas fa-filter"></i> Filter</button>
        <a href="dashboard.php?page=rooms" class="btn-secondary" style="height:42px; padding: 0 20px; line-height: 42px; text-decoration: none; background: #eee; color: #333; border-radius: 6px; display: inline-block; text-align: center;">Reset</a>
    </form>
</div>

<div class="table-card" style="background: white; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); overflow: hidden;">
    <table class="admin-table" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr style="background: #f8f9fa; border-bottom: 2px solid #eee;">
                <th style="padding: 15px; text-align: left;">Room</th>
                <th style="padding: 15px; text-align: left;">Type</th>
                <th style="padding: 15px; text-align: left;">Price</th>
                <th style="padding: 15px; text-align: left;">Status</th>
                <th style="padding: 15px; text-align: center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($rooms && $rooms->num_rows > 0): ?>
                <?php while($row = $rooms->fetch_assoc()): ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 15px;">
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <?php if($row['image']): ?>
                                    <img src="<?php echo $row['image']; ?>" style="width: 50px; height: 40px; object-fit: cover; border-radius: 4px;">
                                <?php else: ?>
                                    <div style="width: 50px; height: 40px; background: #eee; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-image" style="color: #ccc;"></i>
                                    </div>
                                <?php endif; ?>
                                <strong><?php echo htmlspecialchars($row['room_number']); ?></strong>
                            </div>
                        </td>
                        <td style="padding: 15px;"><?php echo htmlspecialchars($row['type']); ?></td>
                        <td style="padding: 15px;">₱<?php echo number_format($row['price'], 2); ?></td>
                        <td style="padding: 15px;">
                            <span class="status-badge <?php echo $row['current_status']; ?>" 
                                  style="padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; text-transform: capitalize;">
                                <?php echo $row['current_status']; ?>
                            </span>
                        </td>
                        <td style="padding: 15px; text-align: center;">
                            <div style="display: flex; justify-content: center; gap: 10px;">
                                <a href="dashboard.php?page=rooms_view&id=<?php echo $row['id']; ?>" class="btn-icon" style="background: #e3f2fd; color: #1976d2; padding: 8px 12px; border-radius: 6px;">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="dashboard.php?page=rooms_edit&id=<?php echo $row['id']; ?>" class="btn-icon" style="background: #fff8e1; color: #ffa000; padding: 8px 12px; border-radius: 6px;">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="pages/rooms/delete.php" method="POST" onsubmit="return confirm('Are you sure?');" style="display:inline;">
                                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" class="btn-icon" style="background: #ffebee; color: #d32f2f; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" style="padding: 40px; text-align: center; color: #999;">No rooms found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($total_pages > 1): ?>
    <div class="pagination" style="margin-top: 20px; display: flex; justify-content: center; gap: 5px;">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <?php 
                $params_clone = $_GET;
                $params_clone['page_num'] = $i;
                $url = "dashboard.php?" . http_build_query($params_clone);
            ?>
            <a href="<?php echo $url; ?>" 
               style="padding: 8px 14px; text-decoration: none; border-radius: 4px; border: 1px solid #ddd; <?php echo ($i == $page_num) ? 'background:#3498db; color:white; border-color:#3498db;' : 'background:white; color:#333;'; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>