<?php
// admin/pages/reviews/index.php

// --- 1. HANDLE DELETE ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_review'])) {
    $id = intval($_POST['review_id']);
    $conn->query("DELETE FROM reviews WHERE id = $id");
    
    // Maintain filters on redirect
    $query_string = $_SERVER['QUERY_STRING'];
    echo "<script>window.location.href='dashboard.php?$query_string&msg=Review Deleted Successfully';</script>";
    exit();
}

// --- 2. FILTERS ---
$filter_rating = $_GET['filter_rating'] ?? '';
$search_query = trim($_GET['q'] ?? '');
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$page_num = isset($_GET['page_num']) ? (int)$_GET['page_num'] : 1;
if ($page_num < 1) $page_num = 1;

$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($filter_rating)) {
    $where_clauses[] = "rv.rating = ?";
    $params[] = $filter_rating;
    $types .= "i";
}

if (!empty($search_query)) {
    $where_clauses[] = "(u.username LIKE ? OR ro.room_number LIKE ?)";
    $term = "%$search_query%";
    $params[] = $term; $params[] = $term;
    $types .= "ss";
}

$where_sql = implode(" AND ", $where_clauses);

// --- 3. STATS (Average Rating) ---
$avg_sql = "SELECT AVG(rating) as avg_rating FROM reviews";
$avg_res = $conn->query($avg_sql);
$avg_rating = $avg_res->fetch_assoc()['avg_rating'] ?? 0;

// --- 4. PAGINATION & DATA ---
$count_sql = "SELECT COUNT(*) as total FROM reviews rv JOIN users u ON rv.user_id = u.id JOIN rooms ro ON rv.room_id = ro.id WHERE $where_sql";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total_records = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $per_page);
$offset = ($page_num - 1) * $per_page;

$sql = "SELECT rv.*, u.username, ro.room_number 
        FROM reviews rv
        JOIN users u ON rv.user_id = u.id
        JOIN rooms ro ON rv.room_id = ro.id
        WHERE $where_sql
        ORDER BY rv.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $per_page; $params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$reviews = $stmt->get_result();
?>

<link rel="stylesheet" href="css/pages_reviews.css">

<div class="page-header">
    <h3>Guest Reviews</h3>
    <div class="avg-rating-badge">
        <i class="fas fa-star" style="color:#333;"></i> 
        <span><?php echo number_format($avg_rating, 1); ?></span> / 5.0 Average
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="notification success" style="background:#d4edda; color:#155724; padding:12px; margin-bottom:20px; border-radius:6px;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['msg']); ?>
    </div>
<?php endif; ?>

<div class="filters-card">
    <form method="GET" action="dashboard.php" class="filters-form">
        <input type="hidden" name="page" value="reviews">

        <div class="filter-group">
            <label class="filter-label">Rating</label>
            <select name="filter_rating" class="filter-select">
                <option value="">All Ratings</option>
                <option value="5" <?php if($filter_rating=='5') echo 'selected'; ?>>5 Stars</option>
                <option value="4" <?php if($filter_rating=='4') echo 'selected'; ?>>4 Stars</option>
                <option value="3" <?php if($filter_rating=='3') echo 'selected'; ?>>3 Stars</option>
                <option value="2" <?php if($filter_rating=='2') echo 'selected'; ?>>2 Stars</option>
                <option value="1" <?php if($filter_rating=='1') echo 'selected'; ?>>1 Star</option>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label">Search</label>
            <input type="text" name="q" class="filter-input" placeholder="Guest Name or Room #" value="<?php echo htmlspecialchars($search_query); ?>">
        </div>

        <button type="submit" class="btn-primary"><i class="fas fa-filter"></i> Filter</button>
        <a href="dashboard.php?page=reviews" class="btn-secondary">Reset</a>
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Guest</th>
                    <th>Room</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Date</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($reviews->num_rows > 0): ?>
                    <?php while($row = $reviews->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="guest-name"><?php echo htmlspecialchars($row['username']); ?></div>
                            </td>
                            <td>
                                <span class="room-badge"><?php echo $row['room_number']; ?></span>
                            </td>
                            <td>
                                <div class="rating-stars">
                                    <?php 
                                    for($i=1; $i<=5; $i++) {
                                        echo ($i <= $row['rating']) ? '<i class="fas fa-star"></i>' : '<i class="far fa-star" style="color:#ddd;"></i>';
                                    }
                                    ?>
                                </div>
                            </td>
                            <td>
                                <div class="comment-text" title="<?php echo htmlspecialchars($row['comment']); ?>">
                                    "<?php echo htmlspecialchars($row['comment']); ?>"
                                </div>
                            </td>
                            <td style="font-size:0.85rem; color:#999;">
                                <?php echo date('M d, Y', strtotime($row['created_at'])); ?>
                            </td>
                            <td style="text-align:right;">
                                <form method="POST" onsubmit="return confirm('Permanently delete this review?');" style="margin:0;">
                                    <input type="hidden" name="review_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="delete_review" class="btn-icon-delete" title="Delete Review">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center; padding:40px; color:#777;">No reviews found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php 
            $p = $_GET; unset($p['page_num']);
            for ($i = 1; $i <= $total_pages; $i++): 
                $p['page_num'] = $i;
                $url = "dashboard.php?" . http_build_query($p);
        ?>
            <a href="<?php echo $url; ?>" class="page-link <?php echo ($i==$page_num)?'active':''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>