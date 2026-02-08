<?php
/**
 * eSewa Payment Failure Handler (Callback)
 * IMPORTANT: Do NOT force login here, because eSewa redirect must work.
 */

require_once 'config.php';

function safe($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

$data = !empty($_POST) ? $_POST : $_GET;

$group_id = trim($_GET['group_id'] ?? '');
$transaction_uuid = trim($data['transaction_uuid'] ?? '');
$status = trim($data['status'] ?? 'FAILED');
$message = trim($data['message'] ?? '');
$ref_id = trim($data['ref_id'] ?? '');
$reason = trim($data['reason'] ?? '');

$response_log = json_encode($data);
error_log("eSewa FAILURE Callback: " . $response_log);

// Find transaction if possible
$user_id = 0;
$db_group_id = '';

if ($transaction_uuid !== '') {
    $tx_stmt = $conn->prepare("
        SELECT user_id, group_id
        FROM esewa_transactions
        WHERE transaction_uuid = ?
        LIMIT 1
    ");
    $tx_stmt->bind_param("s", $transaction_uuid);
    $tx_stmt->execute();
    $tx = $tx_stmt->get_result()->fetch_assoc();

    if ($tx) {
        $user_id = (int)$tx['user_id'];
        $db_group_id = (string)$tx['group_id'];
    }
}

if ($group_id === '' && $db_group_id !== '') {
    $group_id = $db_group_id;
}

// Update transaction
if ($transaction_uuid !== '') {
    $upd = $conn->prepare("
        UPDATE esewa_transactions
        SET status='FAILED', esewa_ref_id=?, response_data=?, updated_at=NOW()
        WHERE transaction_uuid=?
    ");
    $upd->bind_param("sss", $ref_id, $response_log, $transaction_uuid);
    $upd->execute();
}

// Update bookings (optional)
if ($group_id !== '' && $user_id > 0) {
    $upd_b = $conn->prepare("
        UPDATE bookings
        SET payment_status='failed'
        WHERE group_id=? AND user_id=? AND payment_status='pending'
    ");
    $upd_b->bind_param("si", $group_id, $user_id);
    $upd_b->execute();
}

// Build message
$final_msg = "Payment was cancelled or failed. Please try again.";
if ($message !== '') $final_msg = "Payment failed: " . $message;
elseif ($reason !== '') $final_msg = "Payment failed: " . $reason;
elseif ($status !== '') $final_msg = "Payment failed. Status: " . $status;

// Debug mode
if (isset($_GET['debug']) && $_GET['debug'] == '1') {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>eSewa Failure Debug</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 20px; }
            .box { background: #f8f9fa; border: 1px solid #ddd; padding: 15px; border-radius: 8px; }
            pre { white-space: pre-wrap; word-wrap: break-word; }
        </style>
    </head>
    <body>
        <h2>eSewa Payment Failed / Cancelled</h2>
        <p><b>Message:</b> <?php echo safe($final_msg); ?></p>
        <p><b>Group ID:</b> <?php echo safe($group_id); ?></p>
        <p><b>Transaction UUID:</b> <?php echo safe($transaction_uuid); ?></p>

        <div class="box">
            <h3>Callback Data</h3>
            <pre><?php echo safe(print_r($data, true)); ?></pre>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Redirect user
$_SESSION['error'] = $final_msg;

if (!empty($_SESSION['user_id'])) {
    redirect("user_dashboard.php");
}

redirect("login.php");
