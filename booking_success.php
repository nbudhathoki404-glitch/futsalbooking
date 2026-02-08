<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = (int)$_SESSION['user_id'];

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$pidx = isset($_GET['pidx']) ? $conn->real_escape_string($_GET['pidx']) : '';

$booking = null;

if ($pidx) {
    $q = "SELECT b.*, c.court_name
          FROM bookings b
          JOIN courts c ON c.id = b.court_id
          WHERE b.khalti_pidx = '$pidx'
          AND b.user_id = $user_id
          LIMIT 1";
    $r = $conn->query($q);
    if ($r && $r->num_rows > 0) $booking = $r->fetch_assoc();
} elseif ($booking_id > 0) {
    $q = "SELECT b.*, c.court_name
          FROM bookings b
          JOIN courts c ON c.id = b.court_id
          WHERE b.id = $booking_id AND b.user_id = $user_id
          LIMIT 1";
    $r = $conn->query($q);
    if ($r && $r->num_rows > 0) $booking = $r->fetch_assoc();
}

if (!$booking) {
    redirect('index.php');
}

$group_id = isset($booking['group_id']) ? $booking['group_id'] : null;

$total_amount = (float)$booking['total_price'];
$total_rows = 1;
$distinct_dates = 1;

$start_time = $booking['start_time'];
$end_time = $booking['end_time'];
$payment_status = $booking['payment_status'];
$payment_method = $booking['payment_method'];

if ($group_id) {
    $sumQ = "SELECT 
                MIN(start_time) as min_start,
                MAX(end_time) as max_end,
                SUM(total_price) as total,
                COUNT(*) as cnt,
                COUNT(DISTINCT booking_date) as date_cnt
             FROM bookings
             WHERE group_id = '$group_id'
             AND user_id = $user_id
             AND status='active'";
    $sumR = $conn->query($sumQ);
    if ($sumR && $sumR->num_rows > 0) {
        $s = $sumR->fetch_assoc();
        $total_amount = (float)$s['total'];
        $total_rows = (int)$s['cnt'];
        $distinct_dates = (int)$s['date_cnt'];
        $start_time = $s['min_start'];
        $end_time = $s['max_end'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Status - Futsal Booking</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .card { max-width: 800px; margin: 40px auto; background:#fff; border-radius:10px; padding: 28px; box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
        .row { display:flex; justify-content:space-between; padding: 10px 0; border-bottom:1px solid #eee; gap: 10px; }
        .row:last-child { border-bottom:none; }
        .label { color:#666; font-weight:600; }
        .value { color:#2c3e50; font-weight:700; text-align:right; }
        .badge { display:inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.9rem; background:#f2f6ff; border:1px solid #cfe2ff; }
        .ok { color:#27ae60; }
        .warn { color:#b06a00; }
        .btn { display:inline-block; padding: 12px 18px; border-radius: 8px; background:#3498db; color:#fff; text-decoration:none; font-weight:700; }
        .btn2 { display:inline-block; padding: 12px 18px; border-radius: 8px; background:#95a5a6; color:#fff; text-decoration:none; font-weight:700; margin-left:10px; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo">Futsal Booking</a>
        <div class="nav-links">
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h2 style="margin-top:0;">Booking Status</h2>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="label">Court</div>
            <div class="value"><?php echo htmlspecialchars($booking['court_name']); ?></div>
        </div>

        <div class="row">
            <div class="label">First Date</div>
            <div class="value"><?php echo date('l, F j, Y', strtotime($booking['booking_date'])); ?></div>
        </div>

        <div class="row">
            <div class="label">Time</div>
            <div class="value"><?php echo date('g:i A', strtotime($start_time)); ?> - <?php echo date('g:i A', strtotime($end_time)); ?></div>
        </div>

        <div class="row">
            <div class="label">Repeat Dates</div>
            <div class="value">
                <?php echo ($distinct_dates > 1) ? ($distinct_dates . " dates") : "1 date"; ?>
                <span class="badge"><?php echo $total_rows; ?> hour slots</span>
            </div>
        </div>

        <div class="row">
            <div class="label">Payment Method</div>
            <div class="value"><?php echo htmlspecialchars($payment_method); ?></div>
        </div>

        <div class="row">
            <div class="label">Payment Status</div>
            <div class="value">
                <?php if ($payment_status === 'paid'): ?>
                    <span class="ok">Paid</span>
                <?php else: ?>
                    <span class="warn"><?php echo htmlspecialchars($payment_status); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($booking['khalti_txn_id'])): ?>
        <div class="row">
            <div class="label">Khalti Transaction</div>
            <div class="value"><?php echo htmlspecialchars($booking['khalti_txn_id']); ?></div>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="label">Total Amount</div>
            <div class="value">Rs. <?php echo number_format($total_amount, 2); ?></div>
        </div>

        <div style="margin-top:20px;">
            <a class="btn" href="index.php">Book Another</a>
            <a class="btn2" href="#" onclick="window.print();return false;">Print</a>
        </div>
    </div>
</div>
</body>
</html>
