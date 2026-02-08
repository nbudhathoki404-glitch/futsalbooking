<?php
require_once 'config.php';

header('Content-Type: application/json');

$court_id = isset($_GET['court_id']) ? intval($_GET['court_id']) : 0;
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$duration_raw = isset($_GET['duration']) ? $_GET['duration'] : '1';

if (!$court_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid court ID']);
    exit();
}

if (!strtotime($date) || $date < date('Y-m-d')) {
    echo json_encode(['success' => false, 'error' => 'Invalid date']);
    exit();
}

// court
$court_query = "SELECT * FROM courts WHERE id = $court_id AND is_active = 1";
$court_result = $conn->query($court_query);
if (!$court_result || $court_result->num_rows == 0) {
    echo json_encode(['success' => false, 'error' => 'Court not found']);
    exit();
}
$court = $court_result->fetch_assoc();

// duration
if ($duration_raw === 'ALL_DAY') {
    $duration = count($time_slots);
} else {
    $duration = intval($duration_raw);
}
if ($duration < 1 || $duration > max(8, count($time_slots))) {
    echo json_encode(['success' => false, 'error' => 'Invalid duration']);
    exit();
}

// bookings for that date
$bookings_query = "SELECT start_time FROM bookings
                   WHERE court_id = $court_id
                   AND booking_date = '$date'
                   AND status = 'active'";
$bookings_result = $conn->query($bookings_query);

$booked = [];
while ($b = $bookings_result->fetch_assoc()) {
    $booked[$b['start_time']] = true;
}

function canFitDuration($startTime, $duration, $time_slots, $booked) {
    $t = $startTime;
    for ($i=0; $i<$duration; $i++) {
        if (!isset($time_slots[$t])) return false;
        if (isset($booked[$t])) return false;
        $t = date('H:i', strtotime($t . ' +1 hour'));
    }
    return true;
}

$open_start = array_key_first($time_slots);

$slots = [];
foreach ($time_slots as $time => $label) {
    if ($duration_raw === 'ALL_DAY' && $time !== $open_start) {
        continue;
    }

    $ok = canFitDuration($time, $duration, $time_slots, $booked);

    $slots[] = [
        'time' => $time,
        'label' => $label,
        'available' => $ok
    ];
}

echo json_encode([
    'success' => true,
    'date' => $date,
    'court_name' => $court['court_name'],
    'duration' => $duration_raw,
    'slots' => $slots
]);
