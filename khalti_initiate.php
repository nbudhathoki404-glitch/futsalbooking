<?php
require_once 'config.php';
require_once 'khalti_config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$group_id = isset($_GET['group_id']) ? $conn->real_escape_string($_GET['group_id']) : '';
if (!$group_id) {
    echo "Missing group_id";
    exit;
}

// Total amount from DB (only active bookings)
$sumQ = "SELECT SUM(total_price) as total
         FROM bookings
         WHERE group_id='$group_id' AND status='active'";
$sumR = $conn->query($sumQ);
if (!$sumR) {
    echo "DB error";
    exit;
}

$total_amount = (float)$sumR->fetch_assoc()['total'];
if ($total_amount <= 0) {
    echo "Invalid amount";
    exit;
}

// Get court name for purchase_order_name
$q = "SELECT b.*, c.court_name
      FROM bookings b
      JOIN courts c ON c.id = b.court_id
      WHERE b.group_id='$group_id' AND b.status='active'
      LIMIT 1";
$r = $conn->query($q);
if (!$r || $r->num_rows == 0) {
    echo "Booking not found";
    exit;
}
$row = $r->fetch_assoc();

$amount_paisa = (int) round($total_amount * 100);

$purchase_order_id = "FUTSAL-" . $group_id;
$purchase_order_name = $row['court_name'] . " Booking";

// Insert payment row first (Initiated)
$poidEsc = $conn->real_escape_string($purchase_order_id);
$ponameEsc = $conn->real_escape_string($purchase_order_name);

$conn->query("INSERT INTO khalti_payments (group_id, purchase_order_id, purchase_order_name, amount_paisa, status)
              VALUES ('$group_id', '$poidEsc', '$ponameEsc', $amount_paisa, 'Initiated')");

// Prepare payload
$payload = [
    "return_url" => KHALTI_RETURN_URL,
    "website_url" => KHALTI_WEBSITE_URL,
    "amount" => $amount_paisa,
    "purchase_order_id" => $purchase_order_id,
    "purchase_order_name" => $purchase_order_name,
];

// Call Khalti initiate
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => KHALTI_BASE_URL . "/epayment/initiate/",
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
    echo "cURL error: " . $err;
    exit;
}

$data = json_decode($response, true);

if (!isset($data['pidx']) || !isset($data['payment_url'])) {
    echo "Khalti initiate failed: " . htmlspecialchars($response);
    exit;
}

$pidx = $conn->real_escape_string($data['pidx']);
$payment_url = $conn->real_escape_string($data['payment_url']);
$respEsc = $conn->real_escape_string($response);

// Update khalti_payments row
$conn->query("UPDATE khalti_payments
              SET pidx='$pidx', payment_url='$payment_url', initiated_response='$respEsc'
              WHERE group_id='$group_id' AND purchase_order_id='$poidEsc'
              ORDER BY id DESC LIMIT 1");

// Update bookings with pidx (all bookings in group)
$conn->query("UPDATE bookings
              SET khalti_pidx='$pidx'
              WHERE group_id='$group_id' AND status='active'");

// Redirect user to Khalti payment page
header("Location: " . $data['payment_url']);
exit;
