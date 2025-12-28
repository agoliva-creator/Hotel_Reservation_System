<?php
// admin/pages/payments/index.php

// --- 1. HANDLE POST ACTIONS (Approve Refund) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // APPROVE REFUND
    if (isset($_POST['approve_refund'])) {
        $payment_id = intval($_POST['payment_id']);
        
        // Update payment status to refunded/completed
        // We set refund_status to 'completed' and main status to 'refunded' for clarity
        $stmt = $conn->prepare("UPDATE payments SET refund_status = 'completed', status = 'refunded' WHERE id = ?");
        $stmt->bind_param("i", $payment_id);
        
        $query_string = $_SERVER['QUERY_STRING'];
        
        if ($stmt->execute()) {
            // Optional: You could notify the user here via the notifications table
            echo "<script>window.location.href='dashboard.php?$query_string&msg=Refund Approved Successfully';</script>";
        } else {
            echo "<script>alert('Error approving refund.');</script>";
        }
        exit();
    }
}

// --- 2. HANDLE FILTERS ---
$search_query = trim($_GET['q'] ?? '');
$filter_refund = $_GET['filter_refund'] ?? '';
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
$page_num = isset($_GET['page_num']) ? (int)$_GET['page_num'] : 1;
if ($page_num < 1) $page_num = 1;

// Build Query
$where_clauses = ["1=1"];
$params = [];
$types = "";

if (!empty($search_query)) {
    $where_clauses[] = "(p.reservation_id LIKE ? OR u.username LIKE ?)";
    $term = "%$search_query%";
    $params[] = $term; $params[] = $term;
    $types .= "ss";
}

if ($filter_refund == 'requested') {
    $where_clauses[] = "p.refund_status = 'requested'";
} elseif ($filter_refund == 'completed') {
    $where_clauses[] = "p.refund_status = 'completed'";
}

$where_sql = implode(" AND ", $where_clauses);



// --- 4. PAGINATION & DATA FETCH ---
$count_sql = "SELECT COUNT(*) as total FROM payments p JOIN reservations r ON p.reservation_id = r.id JOIN users u ON r.user_id = u.id WHERE $where_sql";
$stmt = $conn->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total_records = $stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $per_page);
$offset = ($page_num - 1) * $per_page;

$sql = "SELECT p.*, u.username 
        FROM payments p 
        JOIN reservations r ON p.reservation_id = r.id 
        JOIN users u ON r.user_id = u.id 
        WHERE $where_sql
        ORDER BY 
            CASE WHEN p.refund_status = 'requested' THEN 0 ELSE 1 END, 
            p.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $per_page; $params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$payments = $stmt->get_result();

// --- 5. CALCULATE TOTAL REVENUE ---
$rev_sql = "SELECT SUM(p.amount) as total FROM payments p JOIN reservations r ON p.reservation_id = r.id JOIN users u ON r.user_id = u.id WHERE $where_sql AND p.refund_status != 'completed'";
$rev_stmt = $conn->prepare($rev_sql);
$rev_types = substr($types, 0, -2); 
$rev_params = array_slice($params, 0, count($params) - 2);

if (!empty($rev_params)) $rev_stmt->bind_param($rev_types, ...$rev_params);
$rev_stmt->execute();
$total_rev = $rev_stmt->get_result()->fetch_assoc()['total'] ?? 0;
?>

<link rel="stylesheet" href="css/pages_payments.css">

<div class="page-header">
    <h3>Payment History</h3>
    <div class="total-revenue-box">
        <i class="fas fa-coins"></i> Net Revenue: ₱<?php echo number_format($total_rev, 2); ?>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="notification success" style="background:#d4edda; color:#155724; padding:12px; margin-bottom:20px; border-radius:8px; border:1px solid #c3e6cb;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['msg']); ?>
    </div>
<?php endif; ?>

<div class="filters-card">
    <form method="GET" action="dashboard.php" class="filters-form">
        <input type="hidden" name="page" value="payments">
        
        <div class="filter-group">
            <label class="filter-label">Filter Type</label>
            <select name="filter_refund" class="filter-input" style="min-width: 180px;">
                <option value="">All Transactions</option>
                <option value="requested" <?php if($filter_refund=='requested') echo 'selected'; ?>>⚠️ Refund Requests</option>
                <option value="completed" <?php if($filter_refund=='completed') echo 'selected'; ?>>Refunded</option>
            </select>
        </div>

        <div class="filter-group">
            <label class="filter-label">Search</label>
            <input type="text" name="q" class="filter-input" placeholder="Res ID or Guest Name" value="<?php echo htmlspecialchars($search_query); ?>">
        </div>

        <button type="submit" class="btn-primary"><i class="fas fa-search"></i> Search</button>
        <?php if($search_query || $filter_refund): ?>
            <a href="dashboard.php?page=payments" class="btn-secondary">Reset</a>
        <?php endif; ?>
        
       
    </form>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Res #</th>
                    <th>Guest</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($payments->num_rows > 0): ?>
                    <?php while($row = $payments->fetch_assoc()): ?>
                        <tr style="<?php echo ($row['refund_status'] == 'requested') ? 'background:#fff8e1;' : ''; ?>">
                            <td>#<?php echo $row['id']; ?></td>
                            <td>
                                <a href="dashboard.php?page=reservations&q=<?php echo $row['reservation_id']; ?>" style="color:#275360; font-weight:700; text-decoration:none;">
                                    #<?php echo $row['reservation_id']; ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td class="amount-text">₱<?php echo number_format($row['amount'], 2); ?></td>
                            <td>
                                <?php if($row['payment_method'] == 'Credit Card'): ?>
                                    <span style="color:#3498db;"><i class="fas fa-credit-card method-icon"></i> Card</span>
                                <?php else: ?>
                                    <span style="color:#27ae60;"><i class="fas fa-money-bill method-icon"></i> Cash</span>
                                <?php endif; ?>
                            </td>
                            <td style="color:#7f8c8d; font-size:0.9rem;">
                                <?php echo date('M d, Y', strtotime($row['created_at'])); ?>
                            </td>
                            <td>
                                <?php if ($row['refund_status'] == 'requested'): ?>
                                    <span class="status-badge pending" style="background:#fff3e0; color:#e65100;">
                                        <i class="fas fa-exclamation-circle"></i> Refund Requested
                                    </span>
                                <?php elseif ($row['refund_status'] == 'completed'): ?>
                                    <span class="status-badge failed" style="background:#ffebee; color:#c62828;">
                                        <i class="fas fa-undo"></i> Refunded
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge completed">
                                        <?php echo ucfirst($row['status']); ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:right;">
                                <?php if ($row['refund_status'] == 'requested'): ?>
                                    <form method="POST" onsubmit="return confirm('Approve refund of $<?php echo $row['amount']; ?>?');">
                                        <input type="hidden" name="payment_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="approve_refund" style="background:#27ae60; color:white; border:none; padding:6px 12px; border-radius:4px; cursor:pointer; font-weight:600;">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="color:#ccc;">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" style="text-align:center; padding:40px; color:#777;">No payment records found.</td></tr>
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