<?php
// admin/pages/users/index.php

// --- 1. HANDLE DELETE ACTION ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user'])) {
    $user_id = intval($_POST['user_id']);

    // Prevent Admin from deleting themselves
    if ($user_id == $_SESSION['user_id']) {
        echo "<script>alert('You cannot delete your own account while logged in.');</script>";
    } else {
        // Get Image Path
        $query = $conn->query("SELECT profile_image FROM users WHERE id = $user_id");
        $user = $query->fetch_assoc();

        // Delete Image (Adjust path since we are in admin/)
        if ($user && $user['profile_image'] != 'default_profile.png') {
            $file_path = "../" . $user['profile_image']; // Assuming DB stores relative to root, we need ../ to go up from admin
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }

        // Delete Record
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        $query_string = $_SERVER['QUERY_STRING'];
        if ($stmt->execute()) {
            echo "<script>window.location.href='dashboard.php?$query_string&msg=User Deleted Successfully';</script>";
        } else {
            echo "<script>alert('Error deleting user.');</script>";
        }
        exit();
    }
}

// --- 2. FILTERS ---
$filter_role = $_GET['filter_role'] ?? '';
$search_query = trim($_GET['q'] ?? '');
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$page_num = isset($_GET['page_num']) ? (int)$_GET['page_num'] : 1;
if ($page_num < 1) $page_num = 1;
if ($per_page < 1) $per_page = 10;

$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($filter_role)) {
    $where_clauses[] = "role = ?";
    $params[] = $filter_role;
    $types .= "s";
}

if (!empty($search_query)) {
    $where_clauses[] = "(username LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $term = "%$search_query%";
    $params[] = $term; $params[] = $term; $params[] = $term;
    $types .= "sss";
}

$where_sql = implode(" AND ", $where_clauses);



// --- 4. PAGINATION ---
$count_sql = "SELECT COUNT(*) as total FROM users WHERE $where_sql";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total_records = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $per_page);
$offset = ($page_num - 1) * $per_page;

$sql = "SELECT * FROM users WHERE $where_sql ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page; $params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$users = $stmt->get_result();
?>

<link rel="stylesheet" href="css/pages_users.css">

<div class="page-header">
    <h3>User Management</h3>
</div>
<a href="dashboard.php?page=users_add" class="btn-primary">
    <i class="fas fa-user-plus"></i> Add New User
</a>

<?php if (isset($_GET['msg'])): ?>
    <div class="notification success" style="background:#d4edda; color:#155724; padding:12px; margin-bottom:20px; border-radius:8px;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['msg']); ?>
    </div>
<?php endif; ?>

<div class="filters-card">
    <form method="GET" action="dashboard.php" class="filters-form">
        <input type="hidden" name="page" value="users">

        <div class="filter-group">
            <label class="filter-label">Role</label>
            <select name="filter_role" class="filter-select">
                <option value="">All Roles</option>
                <option value="admin" <?php if($filter_role=='admin') echo 'selected'; ?>>Admin</option>
                <option value="receptionist" <?php if($filter_role=='receptionist') echo 'selected'; ?>>Receptionist</option>
                <option value="guest" <?php if($filter_role=='guest') echo 'selected'; ?>>Guest</option>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label">Search</label>
            <input type="text" name="q" class="filter-input" placeholder="User, Email or Phone" value="<?php echo htmlspecialchars($search_query); ?>">
        </div>

        <div class="filter-group">
            <label class="filter-label">Rows</label>
            <input type="number" name="per_page" class="filter-input" style="width:80px;" value="<?php echo $per_page; ?>">
        </div>

        <button type="submit" class="btn-primary"><i class="fas fa-filter"></i> Filter</button>
        <a href="dashboard.php?page=users" class="btn-secondary">Reset</a>
        
    
    </form>
</div>

<div class="table-card">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Profile</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Joined</th>
                <th style="text-align:right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($users && $users->num_rows > 0): ?>
                <?php while ($row = $users->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <img src="../<?php echo $row['profile_image']; ?>" style="width:40px; height:40px; border-radius:50%; object-fit:cover;">
                        </td>
                        <td><strong><?php echo htmlspecialchars($row['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><span class="role-badge <?php echo $row['role']; ?>"><?php echo ucfirst($row['role']); ?></span></td>
                        <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                        <td style="text-align:right;">
                            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                                <a href="dashboard.php?page=users_view&id=<?php echo $row['id']; ?>" class="btn-icon" style="background: #e3f2fd; color: #1976d2; padding: 6px 10px; border-radius: 4px;" title="View User">
                                    <i class="fas fa-eye"></i>
                                </a>

                                <a href="dashboard.php?page=users_edit&id=<?php echo $row['id']; ?>" class="btn-icon-edit" title="Edit User">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete user <?php echo $row['username']; ?>?');">
                                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                    <input type="hidden" name="delete_user" value="1">
                                    <button type="submit" class="btn-icon-delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center; padding:30px; color:#777;">No users found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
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