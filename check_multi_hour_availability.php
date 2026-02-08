<?php
require_once 'config.php';

header('Content-Type: application/json');

$court_id = isset($_POST['court_id']) ? intval($_POST['court_id']) : 0;
$booking_date = isset($_POST['booking_date']) ? $_POST['booking_date'] : '';
$start_time = isset($_POST['start_time']) ? $_POST['start_time'] : '';
$duration_raw = isset($_POST['duration']) ? $_POST['duration'] : '1';
$repeat_type = isset($_POST['repeat_type']) ? $_POST['repeat_type'] : 'once';

if (!$court_id || !$booking_date || !$start_time) {
    echo json_encode(['available' => false, 'message' => 'Invalid parameters']);
    exit();
}

if (!strtotime($booking_date) || $booking_date < date('Y-m-d')) {
    echo json_encode(['available' => false, 'message' => 'Invalid date']);
    exit();
}

if (!in_array($repeat_type, ['once', 'month_weekly', 'year_weekly'])) {
    $repeat_type = 'once';
}

// duration
if ($duration_raw === 'ALL_DAY') {
    $duration = count($time_slots);
    $start_time = array_key_first($time_slots);
} else {
    $duration = intval($duration_raw);
}

if ($duration < 1 || $duration > max(8, count($time_slots))) {
    echo json_encode(['available' => false, 'message' => 'Invalid duration']);
    exit();
}

// court
$court_query = "SELECT * FROM courts WHERE id = $court_id AND is_active = 1";
$court_result = $conn->query($court_query);
if (!$court_result || $court_result->num_rows == 0) {
    echo json_encode(['available' => false, 'message' => 'Court not found']);
    exit();
}
$court = $court_result->fetch_assoc();

function buildTimeSlotsNeeded($start_time, $duration, $time_slots) {
    $needed = [];
    $t = $start_time;

    for ($i=0; $i<$duration; $i++) {
        if (!isset($time_slots[$t])) return null;
        $needed[] = $t;
        $t = date('H:i', strtotime($t . ' +1 hour'));
    }
    return [$needed, $t]; // end time (24h)
}

function buildDates($startDate, $repeat_type) {
    $dates = [$startDate];
    if ($repeat_type === 'once') return $dates;

    $weeks = ($repeat_type === 'month_weekly') ? 4 : 52;
    for ($i=1; $i<=$weeks; $i++) {
        $dates[] = date('Y-m-d', strtotime($startDate . " +{$i} week"));
    }
    return $dates;
}

$dates = buildDates($booking_date, $repeat_type);

$total_price_all = 0;
$first_end_time = null;

foreach ($dates as $d) {
    $build = buildTimeSlotsNeeded($start_time, $duration, $time_slots);
    if ($build === null) {
        echo json_encode(['available' => false, 'message' => 'Out of open hours']);
        exit();
    }
    [$needed, $end_time_24] = $build;

    if ($first_end_time === null) $first_end_time = $end_time_24;

    $placeholders = str_repeat('?,', count($needed) - 1) . '?';
    $check_query = "SELECT start_time FROM bookings
                    WHERE court_id = ?
                    AND booking_date = ?
                    AND start_time IN ($placeholders)
                    AND status = 'active'";
    $stmt = $conn->prepare($check_query);

    $types = 'is' . str_repeat('s', count($needed));
    $params = array_merge([$court_id, $d], $needed);
    $stmt->bind_param($types, ...$params);

    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        echo json_encode(['available' => false, 'message' => "Booked on $d"]);
        exit();
    }

    $price_per_hour = getCourtPrice($court, $d);
    $total_price_all += ($price_per_hour * $duration);
}

echo json_encode([
    'available' => true,
    'start_time' => $start_time,
    'end_time' => $first_end_time,
    'duration' => $duration_raw,
    'repeat_type' => $repeat_type,
    'occurrences' => count($dates),
    'total_price' => $total_price_all
]);
