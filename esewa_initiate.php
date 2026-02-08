<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = intval($_SESSION['user_id'] ?? 0);

$group_id = trim($_GET['group_id'] ?? '');
$transaction_uuid = trim($_GET['transaction_uuid'] ?? '');

if ($user_id <= 0) {
    $_SESSION['error'] = "Login required.";
    redirect("login.php");
}

/**
 * If user comes with transaction_uuid (your current case)
 * - get total from payments table
 * - also find group_id from bookings
 */
$total_amount_float = 0;
$found_group_id = '';

if ($transaction_uuid !== '') {

    // total amount from payments (only this user bookings)
    $sql = "
        SELECT SUM(p.amount) AS total_amount, MIN(b.group_id) AS gid
        FROM payments p
        JOIN bookings b ON b.id = p.booking_id
        WHERE p.transaction_uuid = ?
          AND b.user_id = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $transaction_uuid, $user_id);
    $stmt->execute();
    $stmt->bind_result($sum_amount, $gid);
    $stmt->fetch();
    $stmt->close();

    $total_amount_float = floatval($sum_amount ?? 0);
    $found_group_id = trim($gid ?? '');

    if ($found_group_id !== '') {
        $group_id = $found_group_id;
    }
}

/**
 * If user comes with group_id
 * - calculate total from bookings
 * - generate new transaction_uuid (if not provided)
 */
if ($group_id !== '' && $transaction_uuid === '') {

    $stmt = $conn->prepare("
        SELECT SUM(total_price) AS total_amount, COUNT(*) AS booking_count
        FROM bookings
        WHERE group_id = ? AND user_id = ?
    ");
    $stmt->bind_param("si", $group_id, $user_id);
    $stmt->execute();
    $stmt->bind_result($sum_total, $cnt);
    $stmt->fetch();
    $stmt->close();

    $total_amount_float = floatval($sum_total ?? 0);
    $booking_count = intval($cnt ?? 0);

    if ($total_amount_float <= 0 || $booking_count <= 0) {
        $_SESSION['error'] = "Booking amount not found.";
        redirect("user_dashboard.php");
    }

    // create transaction_uuid if not given
    $transaction_uuid = "TXN-" . bin2hex(random_bytes(6));
}

/**
 * Validate final values
 */
if ($group_id === '' || $transaction_uuid === '' || $total_amount_float <= 0) {
    $_SESSION['error'] = "Invalid request. Missing booking or transaction.";
    redirect("user_dashboard.php");
}

/**
 * eSewa sandbox config
 */
$product_code = "EPAYTEST";
$secret_key   = "8gBm/:&EnhH.1/q";

$total_amount_db = number_format($total_amount_float, 2, '.', '');

/**
 * Save/update DB
 * 1) optional: insert into esewa_transactions (ignore if table columns mismatch)
 * 2) update bookings payment_method/payment_status
 * 3) update payments payment_method/status (important)
 */

// 1) esewa_transactions (optional)
try {
    $ins = $conn->prepare("
        INSERT INTO esewa_transactions (group_id, user_id, transaction_uuid, total_amount, status, created_at)
        VALUES (?, ?, ?, ?, 'PENDING', NOW())
    ");
    $ins->bind_param("siss", $group_id, $user_id, $transaction_uuid, $total_amount_db);
    $ins->execute();
    $ins->close();
} catch (Exception $e) {
    // ignore if table structure is different
}

// 2) update bookings
$upd_booking = $conn->prepare("
    UPDATE bookings
    SET payment_method='esewa', payment_status='pending'
    WHERE group_id=? AND user_id=?
");
$upd_booking->bind_param("si", $group_id, $user_id);
$upd_booking->execute();
$upd_booking->close();

// 3) update payments (your screenshot table)
$upd_pay = $conn->prepare("
    UPDATE payments p
    JOIN bookings b ON b.id = p.booking_id
    SET p.payment_method='esewa', p.status='pending'
    WHERE p.transaction_uuid = ? AND b.user_id = ?
");
$upd_pay->bind_param("si", $transaction_uuid, $user_id);
$upd_pay->execute();
$upd_pay->close();

/**
 * Signature for v2 form
 */
$signed_field_names = "total_amount,transaction_uuid,product_code";
$message = "total_amount={$total_amount_db},transaction_uuid={$transaction_uuid},product_code={$product_code}";
$signature = base64_encode(hash_hmac('sha256', $message, $secret_key, true));

/**
 * Callback urls
 */
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$base_url = $protocol . "://" . $host;

$script_dir = dirname($_SERVER['SCRIPT_NAME']);
if ($script_dir === '/' || $script_dir === '\\') $script_dir = '';

$success_url = $base_url . $script_dir . "/esewa_success.php?transaction_uuid=" . urlencode($transaction_uuid);
$failure_url = $base_url . $script_dir . "/esewa_failure.php?transaction_uuid=" . urlencode($transaction_uuid);

// eSewa form endpoint
$epay_url = "https://rc-epay.esewa.com.np/api/epay/main/v2/form";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Redirecting to eSewa</title>
</head>
<body>
<form id="esewaForm" action="<?php echo htmlspecialchars($epay_url); ?>" method="POST">
    <input type="hidden" name="amount" value="<?php echo htmlspecialchars($total_amount_db); ?>">
    <input type="hidden" name="tax_amount" value="0">
    <input type="hidden" name="total_amount" value="<?php echo htmlspecialchars($total_amount_db); ?>">
    <input type="hidden" name="transaction_uuid" value="<?php echo htmlspecialchars($transaction_uuid); ?>">
    <input type="hidden" name="product_code" value="<?php echo htmlspecialchars($product_code); ?>">
    <input type="hidden" name="product_service_charge" value="0">
    <input type="hidden" name="product_delivery_charge" value="0">
    <input type="hidden" name="success_url" value="<?php echo htmlspecialchars($success_url); ?>">
    <input type="hidden" name="failure_url" value="<?php echo htmlspecialchars($failure_url); ?>">
    <input type="hidden" name="signed_field_names" value="<?php echo htmlspecialchars($signed_field_names); ?>">
    <input type="hidden" name="signature" value="<?php echo htmlspecialchars($signature); ?>">
</form>

<script>
    document.getElementById('esewaForm').submit();
</script>
</body>
</html>
