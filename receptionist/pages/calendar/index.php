<?php
// receptionist/pages/calendar/index.php

// 1. Month/Year Calculation
$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

if ($month < 1) { $month = 12; $year--; }
if ($month > 12) { $month = 1; $year++; }

// Navigation links
$prev_month = $month - 1;
$prev_year = $year;
if ($prev_month < 1) { $prev_month = 12; $prev_year--; }

$next_month = $month + 1;
$next_year = $year;
if ($next_month > 12) { $next_month = 1; $next_year++; }

// Calendar Data
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$first_day_timestamp = mktime(0, 0, 0, $month, 1, $year);
$first_day_of_week = date('w', $first_day_timestamp); 

// 2. Fetch Reservations
$month_start = "$year-$month-01";
$month_end = "$year-$month-$days_in_month";

$sql = "SELECT r.id, r.check_in_date, r.check_out_date, r.status, r.total_amount, 
        u.username, u.phone, ro.room_number, ro.type as room_type
        FROM reservations r 
        JOIN users u ON r.user_id = u.id 
        JOIN rooms ro ON r.room_id = ro.id 
        WHERE (r.check_in_date <= ? AND r.check_out_date >= ?)
        AND r.status NOT IN ('cancelled')
        ORDER BY r.check_in_date ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $month_end, $month_start);
$stmt->execute();
$result = $stmt->get_result();

$reservations = [];
while ($row = $result->fetch_assoc()) {
    $start = strtotime($row['check_in_date']);
    $end = strtotime($row['check_out_date']);
    
    // UPDATED LOOP: Use <= $end to include the Checkout Date in the grid
    for ($i = $start; $i <= $end; $i = strtotime('+1 day', $i)) {
        $date_key = date('Y-n-j', $i);
        $reservations[$date_key][] = $row;
    }
}
?>

<link rel="stylesheet" href="css/pages_calendar.css">

<div class="page-header">
    <h3>Reservation Calendar</h3>
</div>

<div class="calendar-controls">
    <div class="nav-group">
        <a href="dashboard.php?page=calendar&month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" class="btn-nav">
            <i class="fas fa-chevron-left"></i>
        </a>
        <a href="dashboard.php?page=calendar&month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" class="btn-nav">
            <i class="fas fa-chevron-right"></i>
        </a>
    </div>
    
    <span class="month-title"><?php echo date('F Y', $first_day_timestamp); ?></span>
    
    <a href="dashboard.php?page=calendar" class="btn-today">Today</a>
</div>

<div class="calendar-container">
    <div class="calendar-header">
        <div class="day-name">Sun</div>
        <div class="day-name">Mon</div>
        <div class="day-name">Tue</div>
        <div class="day-name">Wed</div>
        <div class="day-name">Thu</div>
        <div class="day-name">Fri</div>
        <div class="day-name">Sat</div>
    </div>

    <div class="calendar-grid">
        <?php
        // Empty cells before start of month
        for ($i = 0; $i < $first_day_of_week; $i++) {
            echo '<div class="day-cell other-month"></div>';
        }

        // Days Loop
        for ($day = 1; $day <= $days_in_month; $day++) {
            $current_date_key = "$year-$month-$day";
            $current_date_obj = date('Y-m-d', strtotime($current_date_key));
            $is_today = ($current_date_key == date('Y-n-j')) ? 'today' : '';
            
            echo '<div class="day-cell ' . $is_today . '">';
            echo '<span class="day-number">' . $day . '</span>';
            
            if (isset($reservations[$current_date_key])) {
                foreach ($reservations[$current_date_key] as $res) {
                    $color_class = 'evt-' . $res['status'];
                    
                    // --- UPDATED LABEL LOGIC ---
                    $prefix = "";
                    $style = "";
                    
                    if ($res['check_in_date'] == $current_date_obj) {
                        // It is Check-In Day
                        $prefix = "📥 "; 
                    } elseif ($res['check_out_date'] == $current_date_obj) {
                        // It is Check-Out Day
                        $prefix = "📤 ";
                        $style = "opacity:0.7; border-left-style:dashed;"; // Visual distinction for leaving
                    } else {
                        // Stay-over days
                        $prefix = "• ";
                    }

                    // Render Event
                    echo '<div class="event-item ' . $color_class . '" 
                               style="' . $style . '"
                               onclick="openEventModal(this)"
                               data-id="' . $res['id'] . '"
                               data-guest="' . htmlspecialchars($res['username']) . '"
                               data-room="' . $res['room_number'] . ' (' . $res['room_type'] . ')"
                               data-in="' . date('M d', strtotime($res['check_in_date'])) . '"
                               data-out="' . date('M d', strtotime($res['check_out_date'])) . '"
                               data-status="' . ucfirst($res['status']) . '"
                               data-total="$' . number_format($res['total_amount'], 2) . '"
                               data-phone="' . htmlspecialchars($res['phone']) . '">
                            ' . $prefix . $res['room_number'] . '
                          </div>';
                }
            }
            echo '</div>';
        }

        // Fill remaining cells
        $total_cells = $first_day_of_week + $days_in_month;
        $remaining_cells = 7 - ($total_cells % 7);
        if ($remaining_cells < 7) {
            for ($i = 0; $i < $remaining_cells; $i++) {
                echo '<div class="day-cell other-month"></div>';
            }
        }
        ?>
    </div>
</div>

<div id="eventModal" class="modal-overlay" style="display:none;">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        
        <div class="modal-header">
            <h4 id="mGuest">Guest Name</h4>
            <span id="mStatus" class="modal-status" style="background:#eee;">Status</span>
        </div>

        <div class="detail-row"><span class="detail-label">Reservation ID</span><span class="detail-value" id="mResID">#</span></div>
        <div class="detail-row"><span class="detail-label">Room</span><span class="detail-value" id="mRoom">-</span></div>
        <div class="detail-row"><span class="detail-label">Check In</span><span class="detail-value" id="mIn">-</span></div>
        <div class="detail-row"><span class="detail-label">Check Out</span><span class="detail-value" id="mOut">-</span></div>
        <div class="detail-row"><span class="detail-label">Phone</span><span class="detail-value" id="mPhone">-</span></div>
        <div class="detail-row" style="border:none;"><span class="detail-label">Total Amount</span><span class="detail-value" id="mTotal" style="color:#2e7d32;">$0.00</span></div>

        <div class="modal-actions">
            <a href="#" id="mLink" class="btn-view-res">Manage Reservation</a>
        </div>
    </div>
</div>

<script>
    function openEventModal(element) {
        // Populate Data
        document.getElementById('mGuest').innerText = element.getAttribute('data-guest');
        document.getElementById('mResID').innerText = '#' + element.getAttribute('data-id');
        document.getElementById('mRoom').innerText = element.getAttribute('data-room');
        document.getElementById('mIn').innerText = element.getAttribute('data-in');
        document.getElementById('mOut').innerText = element.getAttribute('data-out');
        document.getElementById('mPhone').innerText = element.getAttribute('data-phone');
        document.getElementById('mTotal').innerText = element.getAttribute('data-total');
        
        // Status Badge Styling
        var status = element.getAttribute('data-status');
        var statusBadge = document.getElementById('mStatus');
        statusBadge.innerText = status;
        
        // Reset colors
        statusBadge.style.backgroundColor = '#eee';
        statusBadge.style.color = '#333';

        if(status === 'Confirmed') { statusBadge.style.background = '#e3f2fd'; statusBadge.style.color = '#0277bd'; }
        else if(status === 'Checked-in') { statusBadge.style.background = '#e8f5e9'; statusBadge.style.color = '#2e7d32'; }
        else if(status === 'Pending') { statusBadge.style.background = '#fff8e1'; statusBadge.style.color = '#f57f17'; }

        // Link
        document.getElementById('mLink').href = 'dashboard.php?page=reservations&q=' + element.getAttribute('data-id');

        // Show
        document.getElementById('eventModal').style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('eventModal').style.display = 'none';
    }

    // Close on click outside
    window.onclick = function(event) {
        if (event.target == document.getElementById('eventModal')) {
            closeModal();
        }
    }
</script>