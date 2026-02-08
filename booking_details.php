<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

// Booking + court
$query = "SELECT b.*, c.court_name, c.description as court_description
          FROM bookings b
          JOIN courts c ON b.court_id = c.id
          WHERE b.id = $booking_id AND b.user_id = $user_id";

$result = $conn->query($query);

if (!$result || $result->num_rows == 0) {
    $_SESSION['error'] = 'Booking not found';
    redirect('user_dashboard.php');
}

$booking = $result->fetch_assoc();

// Payment info from payments table (NO get_result used)
$payment = null;
$pstmt = $conn->prepare("SELECT payment_method, status, transaction_uuid, esewa_transaction_code
                         FROM payments
                         WHERE booking_id = ?
                         ORDER BY id DESC
                         LIMIT 1");
$pstmt->bind_param("i", $booking_id);
$pstmt->execute();
$pstmt->bind_result($p_method, $p_status, $p_uuid, $p_code);

if ($pstmt->fetch()) {
    $payment = [
        'payment_method' => $p_method,
        'status' => $p_status,
        'transaction_uuid' => $p_uuid,
        'esewa_transaction_code' => $p_code
    ];
}
$pstmt->close();

$booking_datetime = strtotime($booking['booking_date'] . ' ' . $booking['start_time']);
$hours_until_booking = ($booking_datetime - time()) / 3600;
$can_cancel = $hours_until_booking >= 24 && $booking['status'] == 'active';
$is_upcoming = $booking_datetime > time();

// Display payment values
$display_method = $payment && !empty($payment['payment_method']) ? $payment['payment_method'] : ($booking['payment_method'] ?? '');
$display_status = $payment && !empty($payment['status']) ? $payment['status'] : ($booking['payment_status'] ?? '');

$display_txn = "-";
if ($payment && !empty($payment['esewa_transaction_code'])) {
    $display_txn = $payment['esewa_transaction_code'];
} elseif ($payment && !empty($payment['transaction_uuid'])) {
    $display_txn = $payment['transaction_uuid'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details - Futsal Booking</title>

    <!-- IMPORTANT: if style.css not loading, use /futsal-booking/style.css -->
    <link rel="stylesheet" href="style.css">

    <style>
        .booking-details-page { max-width: 900px; margin: 40px auto; }
        .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; gap: 12px; }
        .page-header h2 { color:#2c3e50; margin:0; }
        .booking-details-container { display:flex; flex-direction:column; gap:20px; }

        .status-banner-user { padding:20px; border-radius:10px; text-align:center; font-size:1.15rem; font-weight:600; }
        .status-banner-user.active { background-color:#d4edda; color:#155724; }
        .status-banner-user.cancelled { background-color:#f8d7da; color:#721c24; }
        .status-banner-user.completed { background-color:#d1ecf1; color:#0c5460; }
        .status-icon { font-size:1.5rem; margin-right:10px; }

        .info-card { background-color:#fff; border-radius:10px; padding:25px; box-shadow:0 2px 10px rgba(0,0,0,0.08); }
        .info-card h3 { margin:0 0 18px 0; color:#2c3e50; padding-bottom:10px; border-bottom:2px solid #ecf0f1; }

        .info-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:20px; }
        .info-item { display:flex; flex-direction:column; gap:5px; }
        .info-label { font-size:0.9rem; color:#7f8c8d; font-weight:600; }
        .info-value { font-size:1.05rem; color:#2c3e50; }

        .amount { font-size:1.5rem; color:#27ae60; font-weight:800; }

        .badge { display:inline-block; padding:6px 12px; border-radius:999px; font-weight:700; font-size:0.9rem; }
        .badge-paid, .badge-completed { background:#d4edda; color:#155724; }
        .badge-pending { background:#fff3cd; color:#856404; }
        .badge-failed { background:#f8d7da; color:#721c24; }

        .notes-card { background-color:#f8f9fa; }
        .notes-list { list-style-position:inside; color:#555; margin:0; padding-left: 0; }
        .notes-list li { padding:8px 0; line-height:1.6; }

        .action-buttons-container { display:flex; gap:15px; flex-wrap:wrap; justify-content:center; margin-top:10px; }
        .btn-action { padding:12px 30px; border:none; border-radius:8px; font-weight:700; text-decoration:none; cursor:pointer; transition:all 0.2s; display:inline-block; }
        .btn-cancel { background:#e74c3c; color:#fff; }
        .btn-print { background:#34495e; color:#fff; }
        .btn-book-again { background:#3498db; color:#fff; }
        .btn-cancel:hover { background:#c0392b; }
        .btn-print:hover { background:#2c3e50; }
        .btn-book-again:hover { background:#2980b9; }

        .btn-secondary { padding:10px 18px; background:#ecf0f1; color:#2c3e50; border-radius:8px; text-decoration:none; font-weight:700; }

        @media (max-width:768px){
            .info-grid{grid-template-columns:1fr;}
            .page-header{flex-direction:column; align-items:flex-start;}
            .btn-action{width:100%; text-align:center;}
        }

        @media print {
            .navbar, footer, .action-buttons-container, .page-header a { display:none !important; }
            .booking-details-page { margin:0; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo">Futsal Booking</a>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="user_dashboard.php">My Dashboard</a>
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="booking-details-page">
        <div class="page-header">
            <h2>Booking Details</h2>
            <a href="user_dashboard.php" class="btn-secondary">Back to Dashboard</a>
        </div>

        <div class="booking-details-container">

            <div class="status-banner-user <?php echo htmlspecialchars($booking['status']); ?>">
                <?php if ($booking['status'] == 'active'): ?>
                    <?php if ($is_upcoming): ?>
                        <span class="status-icon">✓</span> Your booking is confirmed
                    <?php else: ?>
                        <span class="status-icon">✓</span> Booking completed
                    <?php endif; ?>
                <?php elseif ($booking['status'] == 'cancelled'): ?>
                    <span class="status-icon">✗</span> This booking has been cancelled
                <?php else: ?>
                    <span class="status-icon">✓</span> Booking completed
                <?php endif; ?>
            </div>

            <div class="info-card">
                <h3>Booking Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Booking ID</span>
                        <span class="info-value">#<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Court</span>
                        <span class="info-value"><strong><?php echo htmlspecialchars($booking['court_name']); ?></strong></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Date</span>
                        <span class="info-value"><?php echo date('l, F j, Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Time</span>
                        <span class="info-value">
                            <?php echo date('g:i A', strtotime($booking['start_time'])); ?> -
                            <?php echo date('g:i A', strtotime($booking['end_time'])); ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Total Amount</span>
                        <span class="info-value amount">Rs. <?php echo number_format($booking['total_price'], 2); ?></span>
                    </div>
                </div>
            </div>

            <div class="info-card">
                <h3>Payment Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Payment Method</span>
                        <span class="info-value"><?php echo htmlspecialchars(ucfirst($display_method)); ?></span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Payment Status</span>
                        <span class="info-value">
                            <?php
                            $badge_key = strtolower($display_status);
                            if ($badge_key === 'paid') $badge_key = 'paid';
                            if ($badge_key === 'completed') $badge_key = 'completed';
                            if ($badge_key === 'pending') $badge_key = 'pending';
                            if ($badge_key === 'failed') $badge_key = 'failed';
                            ?>
                            <span class="badge badge-<?php echo htmlspecialchars($badge_key); ?>">
                                <?php echo htmlspecialchars(ucfirst($display_status)); ?>
                            </span>
                        </span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Transaction ID</span>
                        <span class="info-value"><?php echo htmlspecialchars($display_txn); ?></span>
                    </div>
                </div>
            </div>

            <div class="info-card">
                <h3>Court Details</h3>
                <p><?php echo htmlspecialchars($booking['court_description']); ?></p>
            </div>

            <?php if ($booking['status'] == 'active' && $is_upcoming): ?>
                <div class="info-card notes-card">
                    <h3>Important Notes</h3>
                    <ul class="notes-list">
                        <li>Please arrive 10 minutes before your scheduled time</li>
                        <li>Bring your booking confirmation (this page or booking ID)</li>
                        <li>Wear appropriate sports attire and footwear</li>
                        <?php if ($can_cancel): ?>
                            <li>You can cancel this booking up to 24 hours before the scheduled time</li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="action-buttons-container">
                <?php if ($can_cancel): ?>
                    <a href="cancel_booking.php?id=<?php echo $booking['id']; ?>"
                       class="btn-action btn-cancel"
                       onclick="return confirm('Are you sure you want to cancel this booking?')">
                        Cancel Booking
                    </a>
                <?php endif; ?>

                <button onclick="window.print()" class="btn-action btn-print">Print Details</button>

                <a href="index.php" class="btn-action btn-book-again">Book Another Court</a>
            </div>

        </div>
    </div>
</div>

<footer>
    <div class="container">
        <p>&copy; 2024 Futsal Booking System. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
