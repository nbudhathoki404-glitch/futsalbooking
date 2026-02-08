<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['confirm_payment'])) {

        // confirm booking payment_status
        $update_query = "UPDATE bookings SET payment_status = 'confirmed' WHERE id = $booking_id";
        if ($conn->query($update_query)) {

            // OPTIONAL: also update payments table status if exists
            $conn->query("UPDATE payments SET status = 'confirmed' WHERE booking_id = $booking_id");

            // Get user_id for notification
            $user_query = "SELECT user_id FROM bookings WHERE id = $booking_id";
            $user_result = $conn->query($user_query);
            $user_id = $user_result->fetch_assoc()['user_id'];

            createNotification(
                $user_id,
                'Payment Confirmed',
                'Your payment has been confirmed for booking #' . str_pad($booking_id, 6, '0', STR_PAD_LEFT)
            );
            logAdminAction($_SESSION['user_id'], 'confirm_payment', "Confirmed payment for booking ID: $booking_id");

            $_SESSION['success'] = 'Payment confirmed successfully';
            redirect("admin_booking_details.php?id=$booking_id");
        }

    } elseif (isset($_POST['cancel_booking'])) {

        $reason = $conn->real_escape_string($_POST['cancellation_reason']);
        $update_query = "UPDATE bookings SET status = 'cancelled', cancelled_at = NOW(), cancellation_reason = '$reason' WHERE id = $booking_id";

        if ($conn->query($update_query)) {
            // Get user_id for notification
            $user_query = "SELECT user_id FROM bookings WHERE id = $booking_id";
            $user_result = $conn->query($user_query);
            $user_id = $user_result->fetch_assoc()['user_id'];

            createNotification(
                $user_id,
                'Booking Cancelled',
                'Your booking #' . str_pad($booking_id, 6, '0', STR_PAD_LEFT) . ' has been cancelled. Reason: ' . $reason
            );
            logAdminAction($_SESSION['user_id'], 'cancel_booking', "Cancelled booking ID: $booking_id - Reason: $reason");

            $_SESSION['success'] = 'Booking cancelled successfully';
            redirect("admin_booking_details.php?id=$booking_id");
        }

    } elseif (isset($_POST['mark_completed'])) {

        $update_query = "UPDATE bookings SET status = 'completed' WHERE id = $booking_id";

        if ($conn->query($update_query)) {
            logAdminAction($_SESSION['user_id'], 'complete_booking', "Marked booking ID: $booking_id as completed");
            $_SESSION['success'] = 'Booking marked as completed';
            redirect("admin_booking_details.php?id=$booking_id");
        }
    }
}

/*
  IMPORTANT FIX:
  payment_method, transaction_uuid, esewa_transaction_code are in payments table
  so join payments here.
*/
$query = "SELECT 
            b.*, 
            c.court_name, 
            c.description as court_description, 
            u.full_name, 
            u.email, 
            u.phone,
            admin.full_name as cancelled_by_admin,

            p.payment_method,
            p.transaction_uuid,
            p.esewa_transaction_code

          FROM bookings b 
          JOIN courts c ON b.court_id = c.id 
          JOIN users u ON b.user_id = u.id 

          LEFT JOIN payments p ON p.booking_id = b.id

          LEFT JOIN admin_logs al 
            ON al.description LIKE CONCAT('%booking ID: ', b.id, '%') 
            AND al.action = 'cancel_booking'
          LEFT JOIN users admin ON admin.id = al.admin_id
          WHERE b.id = $booking_id
          LIMIT 1";

$result = $conn->query($query);

if ($result->num_rows == 0) {
    $_SESSION['error'] = 'Booking not found';
    redirect('admin_bookings.php');
}

$booking = $result->fetch_assoc();

// Calculate if booking is past
$booking_datetime = strtotime($booking['booking_date'] . ' ' . $booking['end_time']);
$is_past = $booking_datetime < time();

// Get activity logs for this booking
$logs_query = "SELECT al.*, u.full_name as admin_name 
               FROM admin_logs al
               JOIN users u ON al.admin_id = u.id
               WHERE al.description LIKE '%booking ID: $booking_id%'
               ORDER BY al.created_at DESC";
$logs_result = $conn->query($logs_query);

$message = isset($_SESSION['success']) ? $_SESSION['success'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details - Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* (your CSS unchanged) */
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; background-color:#f5f6fa; line-height:1.6; }
        .admin-header { background:linear-gradient(135deg,#2c3e50 0%,#34495e 100%); color:white; padding:0; box-shadow:0 2px 10px rgba(0,0,0,0.1); position:sticky; top:0; z-index:100; }
        .admin-header-top { display:flex; justify-content:space-between; align-items:center; padding:15px 30px; border-bottom:1px solid rgba(255,255,255,0.1); }
        .admin-logo { font-size:1.5rem; font-weight:700; color:white; text-decoration:none; display:flex; align-items:center; gap:10px; }
        .admin-user-info { display:flex; align-items:center; gap:15px; }
        .admin-user-info span { color:#ecf0f1; font-weight:500; }
        .admin-nav { background:rgba(0,0,0,0.1); padding:0; }
        .admin-nav ul { list-style:none; display:flex; margin:0; padding:0; flex-wrap:wrap; }
        .admin-nav li { margin:0; }
        .admin-nav a { display:block; padding:15px 25px; color:white; text-decoration:none; font-weight:500; transition:all 0.3s; border-bottom:3px solid transparent; }
        .admin-nav a:hover, .admin-nav a.active { background:rgba(255,255,255,0.1); border-bottom-color:white; }
        .logout-link { margin-left:auto; background:rgba(231,76,60,0.2) !important; }
        .logout-link:hover { background:rgba(231,76,60,0.4) !important; border-bottom-color:white !important; }
        .container { max-width:1400px; margin:0 auto; padding:20px; }
        .page-title { font-size:1.8rem; color:#2c3e50; margin-bottom:10px; margin-top:10px; font-weight:600; }
        .back-link { display:inline-block; color:#3498db; text-decoration:none; margin-bottom:20px; font-weight:500; transition:color 0.3s; }
        .back-link:hover { color:#2980b9; }
        .success-message, .error-message { padding:15px 20px; border-radius:8px; margin-bottom:20px; font-weight:500; }
        .success-message { background-color:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .error-message { background-color:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .status-banner { padding:20px; border-radius:10px; margin-bottom:25px; font-weight:600; text-align:center; font-size:1.2rem; box-shadow:0 2px 4px rgba(0,0,0,0.1); }
        .status-banner.active { background:linear-gradient(135deg,#d1ecf1 0%,#bee5eb 100%); color:#0c5460; border:2px solid #b8daff; }
        .status-banner.cancelled { background:linear-gradient(135deg,#f8d7da 0%,#f5c6cb 100%); color:#721c24; border:2px solid #f5c6cb; }
        .status-banner.completed { background:linear-gradient(135deg,#d4edda 0%,#c3e6cb 100%); color:#155724; border:2px solid #c3e6cb; }
        .detail-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(400px,1fr)); gap:25px; margin-bottom:30px; }
        .detail-box { background:white; padding:25px; border-radius:10px; border-left:5px solid #3498db; box-shadow:0 3px 10px rgba(0,0,0,0.08); transition:transform 0.3s, box-shadow 0.3s; }
        .detail-box:hover { transform:translateY(-3px); box-shadow:0 5px 15px rgba(0,0,0,0.12); }
        .detail-box h4 { margin-bottom:20px; color:#2c3e50; font-size:1.3rem; font-weight:600; padding-bottom:10px; border-bottom:2px solid #ecf0f1; }
        .detail-item { display:flex; justify-content:space-between; align-items:center; padding:12px 0; border-bottom:1px solid #f0f0f0; }
        .detail-item:last-child { border-bottom:none; }
        .detail-label { font-weight:600; color:#6c757d; font-size:0.95rem; }
        .detail-value { color:#2c3e50; text-align:right; font-size:0.95rem; max-width:60%; word-break:break-word; }
        .badge { padding:6px 14px; border-radius:20px; font-size:0.85rem; font-weight:600; text-transform:uppercase; letter-spacing:0.5px; }
        .badge-pending { background-color:#fff3cd; color:#856404; }
        .badge-confirmed { background-color:#d4edda; color:#155724; }
        .badge-active { background-color:#d1ecf1; color:#0c5460; }
        .badge-cancelled { background-color:#f8d7da; color:#721c24; }
        .badge-completed { background-color:#d4edda; color:#155724; }
        .admin-section { background:white; padding:25px; border-radius:10px; margin-bottom:25px; box-shadow:0 3px 10px rgba(0,0,0,0.08); }
        .admin-section h4 { margin-bottom:20px; color:#2c3e50; font-size:1.3rem; font-weight:600; }
        .action-buttons-group { display:flex; gap:12px; flex-wrap:wrap; }
        .action-buttons-group button, .action-buttons-group a { padding:12px 24px; border:none; border-radius:8px; cursor:pointer; text-decoration:none; font-weight:600; font-size:0.95rem; transition:all 0.3s; display:inline-flex; align-items:center; justify-content:center; }
        .btn-confirm-payment { background:linear-gradient(135deg,#27ae60 0%,#229954 100%); color:white; box-shadow:0 2px 8px rgba(39,174,96,0.3); }
        .btn-confirm-payment:hover { background:linear-gradient(135deg,#229954 0%,#1e8449 100%); box-shadow:0 4px 12px rgba(39,174,96,0.4); transform:translateY(-2px); }
        .btn-cancel-booking { background:linear-gradient(135deg,#e74c3c 0%,#c0392b 100%); color:white; box-shadow:0 2px 8px rgba(231,76,60,0.3); }
        .btn-cancel-booking:hover { background:linear-gradient(135deg,#c0392b 0%,#a93226 100%); box-shadow:0 4px 12px rgba(231,76,60,0.4); transform:translateY(-2px); }
        .btn-complete { background:linear-gradient(135deg,#3498db 0%,#2980b9 100%); color:white; box-shadow:0 2px 8px rgba(52,152,219,0.3); }
        .btn-complete:hover { background:linear-gradient(135deg,#2980b9 0%,#21618c 100%); box-shadow:0 4px 12px rgba(52,152,219,0.4); transform:translateY(-2px); }
        .btn-print { background:linear-gradient(135deg,#95a5a6 0%,#7f8c8d 100%); color:white; box-shadow:0 2px 8px rgba(149,165,166,0.3); }
        .btn-print:hover { background:linear-gradient(135deg,#7f8c8d 0%,#5d6d7e 100%); box-shadow:0 4px 12px rgba(149,165,166,0.4); transform:translateY(-2px); }
        .cancellation-reason { background:#fff5f5; border:2px solid #feb2b2; border-radius:10px; padding:20px; margin-bottom:25px; }
        .cancellation-reason h4 { color:#c53030; margin-bottom:12px; font-size:1.1rem; }
        .cancellation-reason p { color:#742a2a; line-height:1.6; }
        .activity-log { background:white; padding:25px; border-radius:10px; margin-bottom:25px; box-shadow:0 3px 10px rgba(0,0,0,0.08); }
        .activity-log h4 { margin-bottom:20px; color:#2c3e50; font-size:1.3rem; font-weight:600; padding-bottom:10px; border-bottom:2px solid #ecf0f1; }
        .log-entry { padding:15px; margin-bottom:12px; background:#f8f9fa; border-radius:8px; border-left:4px solid #3498db; }
        .log-entry:last-child { margin-bottom:0; }
        .log-action { font-weight:600; color:#2c3e50; margin-bottom:5px; font-size:1rem; }
        .log-time { color:#6c757d; font-size:0.85rem; margin-top:8px; }
        .modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background-color:rgba(0,0,0,0.6); backdrop-filter:blur(3px); }
        .modal-content { background-color:white; margin:8% auto; padding:30px; border-radius:15px; width:90%; max-width:500px; box-shadow:0 10px 40px rgba(0,0,0,0.2); animation:slideDown 0.3s ease; }
        @keyframes slideDown { from { transform:translateY(-50px); opacity:0; } to { transform:translateY(0); opacity:1; } }
        .close { color:#aaa; float:right; font-size:28px; font-weight:bold; cursor:pointer; transition:color 0.3s; }
        .close:hover, .close:focus { color:#000; }
        .modal-content h3 { margin-bottom:20px; color:#2c3e50; font-size:1.5rem; }
        .form-group { margin-bottom:20px; }
        .form-group label { display:block; margin-bottom:8px; font-weight:600; color:#2c3e50; }
        .form-group textarea { width:100%; padding:12px; border:2px solid #ddd; border-radius:8px; font-family:inherit; font-size:0.95rem; transition:border-color 0.3s; resize:vertical; }
        .form-group textarea:focus { outline:none; border-color:#3498db; }
        .btn-submit { width:100%; padding:14px; background-color:#e74c3c; color:white; border:none; border-radius:8px; font-size:1rem; font-weight:600; cursor:pointer; transition:background-color 0.3s; }
        .btn-submit:hover { background-color:#c0392b; }
        @media (max-width:768px) {
            .admin-header-top { flex-direction:column; gap:10px; text-align:center; }
            .admin-nav ul { flex-direction:column; }
            .admin-nav a { padding:12px 20px; border-bottom:none; border-left:3px solid transparent; }
            .admin-nav a:hover, .admin-nav a.active { border-left-color:white; border-bottom-color:transparent; }
            .logout-link { margin-left:0 !important; }
            .detail-grid { grid-template-columns:1fr; gap:15px; }
            .container { padding:15px; }
            .detail-box { padding:20px; }
            .page-title { font-size:1.5rem; }
            .action-buttons-group { flex-direction:column; }
            .action-buttons-group button, .action-buttons-group a { width:100%; }
            .detail-item { flex-direction:column; align-items:flex-start; gap:5px; }
            .detail-value { max-width:100%; text-align:left; }
        }
        @media print {
            body { background:white; }
            .action-buttons-group, .back-link, .btn-print { display:none !important; }
            .container { max-width:100%; }
            .detail-box, .admin-section, .activity-log { box-shadow:none; border:1px solid #ddd; page-break-inside:avoid; }
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="admin-header-top">
            <a href="admin_dashboard.php" class="admin-logo">Futsal Admin Panel</a>
            <div class="admin-user-info"><span>Admin User</span></div>
        </div>
        <nav class="admin-nav">
            <ul>
                <li><a href="admin_dashboard.php">Dashboard</a></li>
                <li><a href="admin_bookings.php" class="active">All Bookings</a></li>
                <li><a href="admin_courts.php">Manage Courts</a></li>
                <li><a href="admin_users.php">Users</a></li>
                <li><a href="admin_reports.php">Reports</a></li>
                <li><a href="admin_settings.php">Settings</a></li>
                <li><a href="index.php">View Site</a></li>
                <li><a href="admin_logout.php" class="logout-link">Logout</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h2 class="page-title">Booking Details #<?php echo str_pad($booking_id, 6, '0', STR_PAD_LEFT); ?></h2>
        <a href="admin_bookings.php" class="back-link">← Back to All Bookings</a>

        <?php if ($message): ?>
            <div class="success-message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="booking-details">
            <div class="status-banner <?php echo $booking['status']; ?>">
                Booking Status: <?php echo strtoupper($booking['status']); ?>
            </div>

            <div class="detail-grid">
                <div class="detail-box">
                    <h4>Booking Information</h4>
                    <div class="detail-item">
                        <span class="detail-label">Booking ID:</span>
                        <span class="detail-value">#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Court:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking['court_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Date:</span>
                        <span class="detail-value"><?php echo date('l, F j, Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Time:</span>
                        <span class="detail-value"><?php echo date('g:i A', strtotime($booking['start_time'])) . ' - ' . date('g:i A', strtotime($booking['end_time'])); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Duration:</span>
                        <span class="detail-value"><?php echo $booking['duration']; ?> hour(s)</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Booked On:</span>
                        <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($booking['created_at'])); ?></span>
                    </div>
                </div>

                <div class="detail-box">
                    <h4>Customer Information</h4>
                    <div class="detail-item">
                        <span class="detail-label">Name:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking['full_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking['email']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($booking['phone']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">User ID:</span>
                        <span class="detail-value">#<?php echo $booking['user_id']; ?></span>
                    </div>
                </div>

                <div class="detail-box">
                    <h4>Payment Information</h4>
                    <div class="detail-item">
                        <span class="detail-label">Total Amount:</span>
                        <span class="detail-value"><strong style="font-size: 1.3rem; color: #27ae60;">Rs. <?php echo number_format($booking['total_price'], 2); ?></strong></span>
                    </div>

                    <div class="detail-item">
                        <span class="detail-label">Payment Method:</span>
                        <span class="detail-value">
                            <?php
                            $pm = strtolower(trim($booking['payment_method'] ?? ''));

                            if ($pm === 'esewa') {
                                echo 'eSewa';
                            } elseif ($pm === 'qr_code') {
                                echo 'QR Code Payment';
                            } elseif ($pm === 'cash') {
                                echo 'Cash Payment';
                            } else {
                                echo 'Cash Payment';
                            }
                            ?>
                        </span>
                    </div>

                    <?php if (strtolower(trim($booking['payment_method'] ?? '')) === 'esewa'): ?>
                        <?php if (!empty($booking['esewa_transaction_code'])): ?>
                            <div class="detail-item">
                                <span class="detail-label">Transaction Code:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($booking['esewa_transaction_code']); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($booking['transaction_uuid'])): ?>
                            <div class="detail-item">
                                <span class="detail-label">Transaction UUID:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($booking['transaction_uuid']); ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="detail-item">
                        <span class="detail-label">Payment Status:</span>
                        <span class="detail-value">
                            <span class="badge badge-<?php echo $booking['payment_status']; ?>">
                                <?php echo ucfirst($booking['payment_status']); ?>
                            </span>
                        </span>
                    </div>
                </div>

                <div class="detail-box">
                    <h4>Status Information</h4>
                    <div class="detail-item">
                        <span class="detail-label">Booking Status:</span>
                        <span class="detail-value">
                            <span class="badge badge-<?php echo $booking['status']; ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </span>
                    </div>
                    <?php if ($is_past && $booking['status'] == 'active'): ?>
                        <div class="detail-item">
                            <span class="detail-label">Note:</span>
                            <span class="detail-value" style="color: #e67e22; font-weight: 600;">Past booking - Can be marked as completed</span>
                        </div>
                    <?php endif; ?>
                    <?php if (!$is_past && $booking['status'] == 'active'): ?>
                        <div class="detail-item">
                            <span class="detail-label">Note:</span>
                            <span class="detail-value" style="color: #27ae60; font-weight: 600;">Upcoming booking</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($booking['status'] == 'cancelled' && $booking['cancellation_reason']): ?>
                <div class="cancellation-reason">
                    <h4>Cancellation Reason:</h4>
                    <p><?php echo nl2br(htmlspecialchars($booking['cancellation_reason'])); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($booking['status'] == 'active'): ?>
                <div class="admin-section">
                    <h4>Actions</h4>
                    <div class="action-buttons-group">
                        <?php if ($booking['payment_status'] == 'pending'): ?>
                            <form method="POST" style="display: inline;">
                                <button type="submit" name="confirm_payment" class="btn-confirm-payment"
                                        onclick="return confirm('Confirm that payment has been received?')">
                                    ✓ Confirm Payment
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($is_past): ?>
                            <form method="POST" style="display: inline;">
                                <button type="submit" name="mark_completed" class="btn-complete"
                                        onclick="return confirm('Mark this booking as completed?')">
                                    ✓ Mark as Completed
                                </button>
                            </form>
                        <?php endif; ?>

                        <button onclick="openCancelModal()" class="btn-cancel-booking">✕ Cancel Booking</button>
                        <button onclick="window.print()" class="btn-print">🖨 Print Details</button>
                    </div>
                </div>
            <?php else: ?>
                <div class="admin-section">
                    <div class="action-buttons-group">
                        <button onclick="window.print()" class="btn-print">🖨 Print Details</button>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($logs_result && $logs_result->num_rows > 0): ?>
                <div class="activity-log">
                    <h4>Activity Log</h4>
                    <?php while ($log = $logs_result->fetch_assoc()): ?>
                        <div class="log-entry">
                            <div class="log-action">
                                <?php
                                $action_labels = [
                                    'confirm_payment' => '✓ Payment Confirmed',
                                    'cancel_booking' => '✕ Booking Cancelled',
                                    'complete_booking' => '✓ Marked as Completed'
                                ];
                                echo $action_labels[$log['action']] ?? ucfirst(str_replace('_', ' ', $log['action']));
                                ?>
                            </div>
                            <div style="color: #555; margin: 5px 0;"><?php echo htmlspecialchars($log['description']); ?></div>
                            <div class="log-time">
                                By <?php echo htmlspecialchars($log['admin_name']); ?> on
                                <?php echo date('M j, Y g:i A', strtotime($log['created_at'])); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeCancelModal()">&times;</span>
            <h3>Cancel Booking</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Cancellation Reason</label>
                    <textarea name="cancellation_reason" rows="4" required placeholder="Enter reason for cancellation..."></textarea>
                </div>
                <p style="color: #e74c3c; margin: 15px 0; padding: 12px; background: #fee; border-radius: 6px;">
                    <strong>⚠ Warning:</strong> This action cannot be undone. The customer will be notified of the cancellation.
                </p>
                <button type="submit" name="cancel_booking" class="btn-submit">Confirm Cancellation</button>
            </form>
        </div>
    </div>

    <script>
        function openCancelModal() {
            document.getElementById('cancelModal').style.display = 'block';
        }
        function closeCancelModal() {
            document.getElementById('cancelModal').style.display = 'none';
        }
        window.onclick = function(event) {
            const modal = document.getElementById('cancelModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
