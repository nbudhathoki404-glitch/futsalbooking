<?php
require_once 'config.php';
require_once 'khalti_config.php';

$pidx = isset($_GET['pidx']) ? $conn->real_escape_string($_GET['pidx']) : '';
if (!$pidx) {
    echo "Missing pidx";
    exit;
}

// Lookup request
$payload = ["pidx" => $pidx];

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => KHALTI_BASE_URL . "/epayment/lookup/",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => "POST",
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => [
        "Authorization: Key " . KHALTI_SECRET_KEY,
        "Content-Type: application/json"
    ],
]);

$response = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    $_SESSION['error'] = "cURL error: " . $err;
    redirect('index.php');
}

$data = json_decode($response, true);
$status = $data['status'] ?? '';
$txn = $data['transaction_id'] ?? '';
$total_amount = isset($data['total_amount']) ? intval($data['total_amount']) : 0;

$respEsc = $conn->real_escape_string($response);
$txnEsc = $conn->real_escape_string($txn);
$statusEsc = $conn->real_escape_string($status);

// Find payment row
$payRowQ = "SELECT * FROM khalti_payments WHERE pidx='$pidx' ORDER BY id DESC LIMIT 1";
$payRowR = $conn->query($payRowQ);
$payRow = $payRowR ? $payRowR->fetch_assoc() : null;

if (!$payRow) {
    $_SESSION['error'] = "Payment record not found for pidx.";
    redirect('index.php');
}

$expected_amount = intval($payRow['amount_paisa']);
$group_id = $conn->real_escape_string($payRow['group_id']);

// Update khalti_payments with lookup result
$conn->query("UPDATE khalti_payments
              SET status='$statusEsc',
                  transaction_id='$txnEsc',
                  lookup_response='$respEsc'
              WHERE pidx='$pidx'");

// Extra safety: amount must match
if ($status === 'Completed' && $total_amount !== $expected_amount) {
    $_SESSION['error'] = "Amount mismatch. Please contact support.";
    redirect("booking_success.php?pidx=" . urlencode($pidx));
}

if ($status === 'Completed') {
    // Mark bookings as paid
    $conn->query("UPDATE bookings
                  SET payment_status='paid',
                      khalti_txn_id='$txnEsc'
                  WHERE group_id='$group_id'
                    AND khalti_pidx='$pidx'
                    AND status='active'");

    $_SESSION['success'] = "Payment completed.";
    redirect("booking_success.php?pidx=" . urlencode($pidx));
} else {
    // Keep it pending/failed
    $_SESSION['error'] = "Payment not completed. Status: " . $status;
    redirect("booking_success.php?pidx=" . urlencode($pidx));
}
