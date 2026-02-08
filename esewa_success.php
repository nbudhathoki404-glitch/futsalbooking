<?php
require_once 'config.php';

function safe($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}

// eSewa v2 usually returns base64 "data" in GET
$data_b64 = $_GET['data'] ?? '';
$transaction_uuid = trim($_GET['transaction_uuid'] ?? '');

// Decode base64 JSON if available
$transaction_code = '';
$status_from_esewa = '';
$total_amount = '';
$product_code = '';

if ($data_b64 !== '') {
    $decoded = base64_decode($data_b64, true);
    if ($decoded !== false) {
        $j = json_decode($decoded, true);
        if (is_array($j)) {
            $transaction_uuid = trim($j['transaction_uuid'] ?? $transaction_uuid);
            $transaction_code = trim($j['transaction_code'] ?? '');
            $status_from_esewa = trim($j['status'] ?? '');
            $total_amount = trim($j['total_amount'] ?? '');
            $product_code = trim($j['product_code'] ?? '');
        }
    }
}

// Fallback for non-base64 callbacks (rare)
if ($transaction_uuid === '') {
    $transaction_uuid = trim($_POST['transaction_uuid'] ?? $_GET['transaction_uuid'] ?? '');
}
if ($transaction_code === '') {
    $transaction_code = trim($_POST['ref_id'] ?? $_POST['refId'] ?? $_GET['ref_id'] ?? $_GET['refId'] ?? '');
}
if ($status_from_esewa === '') {
    $status_from_esewa = trim($_POST['status'] ?? $_GET['status'] ?? '');
}

if ($transaction_uuid === '') {
    $_SESSION['error'] = "Invalid payment callback (missing transaction_uuid).";
    redirect("user_dashboard.php");
}

// Accept success statuses
if ($status_from_esewa !== '') {
    $s = strtolower($status_from_esewa);
    $ok = in_array($s, ['complete', 'completed', 'success'], true);
    if (!$ok) {
        $_SESSION['error'] = "Payment not completed. Status: " . safe($status_from_esewa);
        redirect("user_dashboard.php");
    }
}

// ---- Update DB ----
$conn->begin_transaction();

try {
    // 1) Update payments table: mark paid + save transaction code
    // NOTE: your payments.status currently shows "pending" so we use "paid"
    $paid = 'paid';

    $stmt = $conn->prepare("
        UPDATE payments
        SET status = ?, payment_method = 'esewa', esewa_transaction_code = ?
        WHERE transaction_uuid = ?
    ");
    $stmt->bind_param("sss", $paid, $transaction_code, $transaction_uuid);

    if (!$stmt->execute()) {
        throw new Exception("Failed to update payments.");
    }
    $stmt->close();

    // 2) Update bookings linked to those payments
    $stmt2 = $conn->prepare("
        UPDATE bookings b
        JOIN payments p ON p.booking_id = b.id
        SET b.payment_status='paid', b.payment_method='esewa'
        WHERE p.transaction_uuid = ?
    ");
    $stmt2->bind_param("s", $transaction_uuid);

    if (!$stmt2->execute()) {
        throw new Exception("Failed to update bookings.");
    }
    $stmt2->close();

    // 3) Optional: update esewa_transactions table if exists
    // This block will not break even if table has different columns (try/catch)
    try {
        $stmt3 = $conn->prepare("
            UPDATE esewa_transactions
            SET status='COMPLETE', esewa_ref_id = ?, updated_at = NOW()
            WHERE transaction_uuid = ?
        ");
        $stmt3->bind_param("ss", $transaction_code, $transaction_uuid);
        $stmt3->execute();
        $stmt3->close();
    } catch (Exception $e) {
        // ignore
    }

    $conn->commit();

    $_SESSION['success'] = "Payment successful. Transaction ID: " . safe($transaction_code);
    redirect("user_dashboard.php");

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = "Payment update failed: " . safe($e->getMessage());
    redirect("user_dashboard.php");
}
