<?php
require_once 'config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

// Get statistics
$today = date('Y-m-d');

// Total bookings today
$today_bookings_query = "SELECT COUNT(*) as count FROM bookings WHERE booking_date = '$today' AND status != 'cancelled'";
$today_bookings = $conn->query($today_bookings_query)->fetch_assoc()['count'];

// Total revenue this month
$current_month = date('Y-m');
$revenue_query = "SELECT SUM(total_price) as revenue FROM bookings WHERE DATE_FORMAT(booking_date, '%Y-%m') = '$current_month' AND payment_status = 'confirmed' AND status != 'cancelled'";
$monthly_revenue = $conn->query($revenue_query)->fetch_assoc()['revenue'] ?? 0;

// Total users
$users_query = "SELECT COUNT(*) as count FROM users WHERE role = 'user'";
$total_users = $conn->query($users_query)->fetch_assoc()['count'];

// Total active courts
$courts_query = "SELECT COUNT(*) as count FROM courts WHERE is_active = 1";
$total_courts = $conn->query($courts_query)->fetch_assoc()['count'];

// Recent bookings
$recent_bookings_query = "SELECT b.*, c.court_name, u.full_name, u.email 
                          FROM bookings b 
                          JOIN courts c ON b.court_id = c.id 
                          JOIN users u ON b.user_id = u.id 
                          WHERE b.status != 'cancelled'
                          ORDER BY b.created_at DESC 
                          LIMIT 10";
$recent_bookings = $conn->query($recent_bookings_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Futsal Booking</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php include 'admin_navbar.php'; ?>

    <div class="admin-layout">
        <?php include 'admin_sidebar.php'; ?>

        <div class="admin-content">
            <div class="admin-header">
                <h2>Dashboard Overview</h2>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"></div>
                    <div class="stat-details">
                        <h3>Today's Bookings</h3>
                        <p><?php echo $today_bookings; ?></p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"></div>
                    <div class="stat-details">
                        <h3>Monthly Revenue</h3>
                        <p>Rs. <?php echo number_format($monthly_revenue, 2); ?></p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"></div>
                    <div class="stat-details">
                        <h3>Total Users</h3>
                        <p><?php echo $total_users; ?></p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"></div>
                    <div class="stat-details">
                        <h3>Active Courts</h3>
                        <p><?php echo $total_courts; ?></p>
                    </div>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="admin-section">
                <h3>Recent Bookings</h3>
                <div class="table-responsive">
                    <?php if ($recent_bookings->num_rows > 0): ?>
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Customer</th>
                                    <th>Court</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Duration</th>
                                    <th>Amount</th>
                                    <th>Payment Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($booking = $recent_bookings->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></strong></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($booking['full_name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($booking['email']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($booking['court_name']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></td>
                                        <td>
                                            <?php echo date('g:i A', strtotime($booking['start_time'])); ?> - 
                                            <?php echo date('g:i A', strtotime($booking['end_time'])); ?>
                                        </td>
                                        <td><?php echo $booking['duration']; ?> hour(s)</td>
                                        <td><strong>Rs. <?php echo number_format($booking['total_price'], 2); ?></strong></td>
                                        <td>
                                            <span class="badge badge-<?php echo $booking['payment_status']; ?>">
                                                <?php echo ucfirst($booking['payment_status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons-inline">
                                                <a href="admin_booking_details.php?id=<?php echo $booking['id']; ?>" 
                                                   class="btn-sm btn-view">View</a>
                                                <?php if ($booking['payment_status'] == 'pending'): ?>
                                                    <a href="admin_confirm_payment.php?id=<?php echo $booking['id']; ?>" 
                                                       class="btn-sm btn-confirm" 
                                                       onclick="return confirm('Confirm payment received?')">Confirm</a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="text-center">
                            <p>No bookings found</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="admin-section">
                <h3>Quick Actions</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 20px;">
                    <a href="admin_courts.php" class="btn-primary" style="text-align: center; padding: 15px;">
                         Add New Court
                    </a>
                    <a href="admin_bookings.php?payment=pending" class="btn-primary" style="text-align: center; padding: 15px;">
                         Pending Payments
                    </a>
                    <a href="admin_users.php" class="btn-primary" style="text-align: center; padding: 15px;">
                         Manage Users
                    </a>
                    <a href="admin_reports.php" class="btn-primary" style="text-align: center; padding: 15px;">
                        Generate Report
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>