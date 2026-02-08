<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

// Handle filters
$filter_status  = isset($_GET['status']) ? $_GET['status'] : 'all';
$filter_payment = isset($_GET['payment']) ? $_GET['payment'] : 'all';
$search         = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

// Build query
$where_conditions = ["b.status != 'cancelled'"];

if ($filter_status != 'all') {
    $where_conditions[] = "b.status = '$filter_status'";
}

if ($filter_payment != 'all') {
    $where_conditions[] = "b.payment_status = '$filter_payment'";
}

if ($search) {
    $where_conditions[] = "(u.full_name LIKE '%$search%' OR u.email LIKE '%$search%' OR c.court_name LIKE '%$search%')";
}

$where_clause = "WHERE " . implode(" AND ", $where_conditions);

/*
  IMPORTANT:
  Your eSewa payment_method is stored in payments table.
  So we LEFT JOIN payments to get payment_method for each booking.
*/
$query = "SELECT 
            b.*, 
            c.court_name, 
            u.full_name, 
            u.email, 
            u.phone,
            p.payment_method
          FROM bookings b
          JOIN courts c ON b.court_id = c.id
          JOIN users u ON b.user_id = u.id
          LEFT JOIN payments p ON p.booking_id = b.id
          $where_clause
          ORDER BY b.booking_date DESC, b.start_time DESC";

$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - Admin</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php include 'admin_navbar.php'; ?>

    <div class="admin-layout">
        <?php include 'admin_sidebar.php'; ?>

        <div class="admin-content">
            <div class="admin-header">
                <h2>All Bookings</h2>
            </div>

            <!-- Filters -->
            <div class="admin-filters">
                <form method="GET" action="" class="filter-form">
                    <div class="filter-group">
                        <input type="text" name="search" placeholder="Search by name, email, or court"
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="filter-group">
                        <select name="status">
                            <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="active" <?php echo $filter_status == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <select name="payment">
                            <option value="all" <?php echo $filter_payment == 'all' ? 'selected' : ''; ?>>All Payments</option>
                            <option value="pending" <?php echo $filter_payment == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="confirmed" <?php echo $filter_payment == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-filter">Filter</button>
                    <a href="admin_bookings.php" class="btn-reset">Reset</a>
                </form>
            </div>

            <!-- Bookings Table -->
            <div class="admin-section">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Court</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Amount</th>
                                <th>Payment Status</th>
                                <th>Payment Method</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && $result->num_rows > 0): ?>
                                <?php while ($booking = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></strong></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($booking['full_name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($booking['email']); ?></small><br>
                                            <small><?php echo htmlspecialchars($booking['phone']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($booking['court_name']); ?></td>
                                        <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></td>
                                        <td>
                                            <?php echo date('g:i A', strtotime($booking['start_time'])); ?> -
                                            <?php echo date('g:i A', strtotime($booking['end_time'])); ?>
                                        </td>
                                        <td><strong>Rs. <?php echo number_format($booking['total_price'], 2); ?></strong></td>
                                        <td>
                                            <span class="badge badge-<?php echo htmlspecialchars($booking['payment_status']); ?>">
                                                <?php echo ucfirst($booking['payment_status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php
                                            $pm = strtolower(trim($booking['payment_method'] ?? ''));

                                            if ($pm === 'esewa') {
                                                echo 'eSewa';
                                            } elseif ($pm === 'qr_code') {
                                                echo 'QR Code';
                                            } elseif ($pm === 'cash') {
                                                echo 'Cash';
                                            } else {
                                                echo 'Cash';
                                            }
                                            ?>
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
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center">No bookings found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</body>
</html>
