<?php
require_once 'config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$court_id = isset($_POST['court_id']) ? intval($_POST['court_id']) : 0;
$booking_date = isset($_POST['booking_date']) ? $_POST['booking_date'] : '';
$start_time = isset($_POST['start_time']) ? $_POST['start_time'] : '';

if (!$court_id || !$booking_date || !$start_time) {
    echo json_encode(['error' => 'Missing parameters']);
    exit();
}

// Calculate end time (1 hour later)
$end_time = date('H:i', strtotime($start_time . ' +1 hour'));

// Check if slot is already booked
$check_query = "SELECT * FROM bookings 
                WHERE court_id = $court_id 
                AND booking_date = '$booking_date' 
                AND start_time = '$start_time'";

$result = $conn->query($check_query);

if ($result->num_rows > 0) {
    echo json_encode([
        'available' => false,
        'message' => 'This time slot is already booked'
    ]);
} else {
    // Calculate price based on day
    $day_of_week = date('w', strtotime($booking_date)); // 0 = Sunday, 6 = Saturday
    
    // Get court pricing
    $court_query = "SELECT weekday_price, saturday_price FROM courts WHERE id = $court_id";
    $court_result = $conn->query($court_query);
    $court = $court_result->fetch_assoc();
    
    $price = ($day_of_week == 6) ? $court['saturday_price'] : $court['weekday_price'];
    
    echo json_encode([
        'available' => true,
        'message' => 'Time slot is available',
        'price' => $price,
        'end_time' => $end_time
    ]);
}
?>