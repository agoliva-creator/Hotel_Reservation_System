<?php
// admin/pages/reviews/index.php

// --- 1. FILTERS & SEARCH ---
$filter_rating = $_GET['filter_rating'] ?? '';
$search_query = $_GET['q'] ?? '';
$per_page = 10;
$page_num = isset($_GET['page_num']) ? (int)$_GET['page_num'] : 1;
if ($page_num < 1) $page_num = 1;
$offset = ($page_num - 1) * $per_page;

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
    $like_q = "%$search_query%";
    $params[] = $like_q; $params[] = $like_q;
    $types .= "ss";
}

$where_sql = implode(" AND ", $where_clauses);

// --- 2. STATS & TOTALS ---
$stats_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total FROM reviews rv 
                JOIN users u ON rv.user_id = u.id 
                JOIN rooms ro ON rv.room_id = ro.id 
                WHERE $where_sql";
$stats_stmt = $conn->prepare($stats_query);
if ($types) $stats_stmt->bind_param($types, ...$params);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

$avg_rating = number_format($stats['avg_rating'] ?? 0, 1);
$total_records = $stats['total'];
$total_pages = ceil($total_records / $per_page);

// --- 3. FETCH REVIEWS ---
$sql = "SELECT rv.*, u.username, u.profile_image, ro.room_number 
        FROM reviews rv 
        JOIN users u ON rv.user_id = u.id 
        JOIN rooms ro ON rv.room_id = ro.id 
        WHERE $where_sql 
        ORDER BY rv.created_at DESC 
        LIMIT ? OFFSET ?";

$list_params = $params;
$list_params[] = $per_page; $list_params[] = $offset;
$list_types = $types . "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($list_types, ...$list_params);
$stmt->execute();
$reviews = $stmt->get_result();
?>

<link rel="stylesheet" href="css/pages_reviews.css">

<div class="page-header">
    <div class="header-titles">
        <h3>Guest Reviews</h3>
        <p>Review and analyze guest feedback</p>
    </div>
    <div class="avg-rating-badge">
        <i class="fas fa-star"></i>
        <span>Average: <?php echo $avg_rating; ?> / 5.0</span>
    </div>
</div>

<div class="filters-card">
    <form class="filters-form" method="GET">
        <input type="hidden" name="page" value="reviews">
        <div class="filter-group">
            <label class="filter-label">Search</label>
            <input type="text" name="q" value="<?php echo htmlspecialchars($search_query); ?>" class="filter-input" placeholder="Guest or Room...">
        </div>
        <div class="filter-group">
            <label class="filter-label">Rating</label>
            <select name="filter_rating" class="filter-select">
                <option value="">All Ratings</option>
                <?php for($i=5; $i>=1; $i--): ?>
                    <option value="<?php echo $i; ?>" <?php echo ($filter_rating == $i)?'selected':''; ?>><?php echo $i; ?> Stars</option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn-filter">Filter</button>
            <a href="dashboard.php?page=reviews" class="btn-reset">Reset</a>
        </div>
    </form>
</div>

<div class="table-card">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Guest</th>
                <th>Room</th>
                <th>Rating</th>
                <th>Comment</th>
                <th style="text-align:right;">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($reviews->num_rows > 0): ?>
                <?php while ($row = $reviews->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div class="guest-info">
                            <img src="../<?php echo $row['profile_image']; ?>" class="table-avatar">
                            <span class="guest-name"><?php echo htmlspecialchars($row['username']); ?></span>
                        </div>
                    </td>
                    <td><span class="room-tag">Room <?php echo $row['room_number']; ?></span></td>
                    <td>
                        <div class="rating-stars">
                            <?php for($i=1; $i<=5; $i++): ?>
                                <i class="fa-star <?php echo ($i <= $row['rating']) ? 'fas' : 'far'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </td>
                    <td><div class="comment-text"><?php echo htmlspecialchars($row['comment']); ?></div></td>
                    <td style="text-align:right;">
                        <a href="dashboard.php?page=reviews_view&id=<?php echo $row['id']; ?>" class="btn-icon-view" title="View Details">
                            <i class="fas fa-eye"></i> View
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" class="no-data"><i class="fas fa-comment-slash"></i><p>No reviews found.</p></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($total_pages > 1): ?>
    <div class="pagination-container">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="dashboard.php?page=reviews&page_num=<?php echo $i; ?>&q=<?php echo urlencode($search_query); ?>&filter_rating=<?php echo $filter_rating; ?>" 
               class="page-link <?php echo ($i == $page_num) ? 'active' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>