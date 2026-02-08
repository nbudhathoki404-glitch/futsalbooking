<?php
require_once 'config.php';

// Check if user is admin
if (!isAdmin()) {
    redirect('index.php');
}

// Get date filters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // First day of current month
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d'); // Today
$court_id = isset($_GET['court_id']) ? intval($_GET['court_id']) : 0;
$payment_status = isset($_GET['payment_status']) ? $_GET['payment_status'] : 'all';
$booking_status = isset($_GET['booking_status']) ? $_GET['booking_status'] : 'all';

// Build query
$query = "SELECT b.*, c.court_name, u.full_name, u.email, u.phone 
          FROM bookings b 
          JOIN courts c ON b.court_id = c.id 
          JOIN users u ON b.user_id = u.id 
          WHERE b.booking_date BETWEEN '$start_date' AND '$end_date'";

if ($court_id > 0) {
    $query .= " AND b.court_id = $court_id";
}

if ($payment_status !== 'all') {
    $payment_status_escaped = $conn->real_escape_string($payment_status);
    $query .= " AND b.payment_status = '$payment_status_escaped'";
}

if ($booking_status !== 'all') {
    $booking_status_escaped = $conn->real_escape_string($booking_status);
    $query .= " AND b.status = '$booking_status_escaped'";
}

$query .= " ORDER BY b.booking_date DESC, b.start_time DESC";

$bookings = $conn->query($query);

// Get all courts for filter
$courts_query = "SELECT id, court_name FROM courts ORDER BY court_name";
$courts = $conn->query($courts_query);

// Calculate statistics
$stats_query = "SELECT 
    COUNT(*) as total_bookings,
    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_bookings,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_bookings,
    SUM(CASE WHEN payment_status = 'completed' THEN total_price ELSE 0 END) as total_revenue,
    SUM(CASE WHEN payment_status = 'pending' THEN total_price ELSE 0 END) as pending_revenue,
    SUM(total_price) as gross_revenue
    FROM bookings 
    WHERE booking_date BETWEEN '$start_date' AND '$end_date'";

if ($court_id > 0) {
    $stats_query .= " AND court_id = $court_id";
}

$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Dashboard</title>
    <style>
        /* Navigation Bar - White Buttons */
        .navbar {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .navbar .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar .logo {
            color: white;
            font-size: 1.8rem;
            font-weight: 700;
            text-decoration: none;
            letter-spacing: -0.5px;
        }

        .nav-links {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .nav-links a {
            padding: 12px 24px;
            background: white;
            color: #2c3e50;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .nav-links a:hover {
            background: #ecf0f1;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .nav-links a.active {
            background: white;
            color: #27ae60;
            border-color: #27ae60;
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
        }

        .btn-logout {
            background: #e74c3c !important;
            color: white !important;
            border: none !important;
        }

        .btn-logout:hover {
            background: #c0392b !important;
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.4) !important;
        }

        @media (max-width: 768px) {
            .navbar .container {
                flex-direction: column;
                gap: 15px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 8px;
            }
            
            .nav-links a {
                padding: 10px 16px;
                font-size: 0.9rem;
            }
        }

        .reports-container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 20px;
        }

        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .btn-filter {
            padding: 10px 25px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-filter:hover {
            background: #2980b9;
        }

        .btn-reset {
            padding: 10px 25px;
            background: #95a5a6;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-reset:hover {
            background: #7f8c8d;
        }

        .btn-export {
            padding: 10px 25px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-export:hover {
            background: #229954;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }

        .stat-card.revenue {
            border-left-color: #27ae60;
        }

        .stat-card.pending {
            border-left-color: #f39c12;
        }

        .stat-card.cancelled {
            border-left-color: #e74c3c;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
            margin: 10px 0;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .report-table-container {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
        }

        .report-table th {
            background: #34495e;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            position: sticky;
            top: 0;
        }

        .report-table td {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
        }

        .report-table tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-active {
            background: #d4edda;
            color: #155724;
        }

        .badge-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-completed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .no-data {
            text-align: center;
            padding: 50px;
            color: #7f8c8d;
        }

        @media print {
            .filter-section,
            .filter-actions,
            .navbar,
            .btn-export {
                display: none !important;
            }

            .reports-container {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="admin_dashboard.php" class="logo">Admin Dashboard</a>
            <div class="nav-links">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="admin_bookings.php">Bookings</a>
                <a href="admin_courts.php">Courts</a>
                <a href="admin_reports.php" class="active">Reports</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="reports-container">
        <h1>Booking Reports</h1>

        <!-- Filter Section -->
        <div class="filter-section">
            <h3>Filter Reports</h3>
            <form method="GET" action="admin_reports.php">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" value="<?php echo $start_date; ?>" required>
                    </div>

                    <div class="filter-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" value="<?php echo $end_date; ?>" required>
                    </div>

                    <div class="filter-group">
                        <label>Court</label>
                        <select name="court_id">
                            <option value="0">All Courts</option>
                            <?php while ($court = $courts->fetch_assoc()): ?>
                                <option value="<?php echo $court['id']; ?>" <?php echo $court_id == $court['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($court['court_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Payment Status</label>
                        <select name="payment_status">
                            <option value="all" <?php echo $payment_status == 'all' ? 'selected' : ''; ?>>All</option>
                            <option value="pending" <?php echo $payment_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="completed" <?php echo $payment_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="failed" <?php echo $payment_status == 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Booking Status</label>
                        <select name="booking_status">
                            <option value="all" <?php echo $booking_status == 'all' ? 'selected' : ''; ?>>All</option>
                            <option value="active" <?php echo $booking_status == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="completed" <?php echo $booking_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $booking_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                </div>

                <div class="filter-actions">
                    <a href="admin_reports.php" class="btn-reset">Reset</a>
                    <button type="submit" class="btn-filter">Apply Filters</button>
                    <button type="button" onclick="exportToExcel()" class="btn-export">Export to Excel</button>
                    <button type="button" onclick="window.print()" class="btn-export">Print</button>
                </div>
            </form>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Bookings</div>
                <div class="stat-value"><?php echo number_format($stats['total_bookings']); ?></div>
                <small>Active: <?php echo $stats['active_bookings']; ?> | Completed: <?php echo $stats['completed_bookings']; ?></small>
            </div>

            <div class="stat-card revenue">
                <div class="stat-label">Total Revenue</div>
                <div class="stat-value">Rs. <?php echo number_format($stats['total_revenue'], 2); ?></div>
                <small>Completed payments</small>
            </div>

            <div class="stat-card pending">
                <div class="stat-label">Pending Revenue</div>
                <div class="stat-value">Rs. <?php echo number_format($stats['pending_revenue'], 2); ?></div>
                <small>Awaiting payment</small>
            </div>

            <div class="stat-card cancelled">
                <div class="stat-label">Cancelled Bookings</div>
                <div class="stat-value"><?php echo number_format($stats['cancelled_bookings']); ?></div>
                <small>Lost revenue: Rs. <?php echo number_format($stats['gross_revenue'] - $stats['total_revenue'] - $stats['pending_revenue'], 2); ?></small>
            </div>
        </div>

        <!-- Report Table -->
        <div class="report-table-container">
            <h3>Detailed Report (<?php echo date('M j, Y', strtotime($start_date)); ?> - <?php echo date('M j, Y', strtotime($end_date)); ?>)</h3>
            
            <?php if ($bookings->num_rows > 0): ?>
                <table class="report-table" id="reportTable">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Court</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Payment Status</th>
                            <th>Booking Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($booking = $bookings->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></td>
                                <td><?php echo date('g:i A', strtotime($booking['start_time'])); ?></td>
                                <td><?php echo htmlspecialchars($booking['court_name']); ?></td>
                                <td><?php echo htmlspecialchars($booking['full_name']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($booking['phone']); ?><br>
                                    <small><?php echo htmlspecialchars($booking['email']); ?></small>
                                </td>
                                <td><strong>Rs. <?php echo number_format($booking['total_price'], 2); ?></strong></td>
                                <td>
                                    <strong>
                                    <?php 
                                    if ($booking['payment_method'] == 'qr_code') {
                                        echo 'QR Code Payment';
                                    } elseif ($booking['payment_method'] == 'cash') {
                                        echo 'Cash Payment';
                                    } else {
                                        echo ucfirst(str_replace('_', ' ', $booking['payment_method']));
                                    }
                                    ?>
                                    </strong>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $booking['payment_status']; ?>">
                                        <?php echo ucfirst($booking['payment_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <h3>No bookings found</h3>
                    <p>Try adjusting your filter criteria</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function exportToExcel() {
            // Get table
            var table = document.getElementById('reportTable');
            if (!table) {
                alert('No data to export');
                return;
            }

            // Convert table to CSV
            var csv = [];
            var rows = table.querySelectorAll('tr');

            for (var i = 0; i < rows.length; i++) {
                var row = [], cols = rows[i].querySelectorAll('td, th');

                for (var j = 0; j < cols.length; j++) {
                    // Clean the text and remove badges
                    var text = cols[j].innerText.replace(/\n/g, ' ').replace(/,/g, '');
                    row.push(text);
                }

                csv.push(row.join(','));
            }

            // Download CSV
            var csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
            var downloadLink = document.createElement('a');
            downloadLink.download = 'booking_report_<?php echo $start_date; ?>_to_<?php echo $end_date; ?>.csv';
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = 'none';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }
    </script>
</body>
</html>