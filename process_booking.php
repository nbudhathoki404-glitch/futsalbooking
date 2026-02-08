<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$user_id = $_SESSION['user_id'];

$court_id = isset($_POST['court_id']) ? intval($_POST['court_id']) : 0;
$booking_date = isset($_POST['booking_date']) ? $conn->real_escape_string($_POST['booking_date']) : '';
$start_time = isset($_POST['start_time']) ? $conn->real_escape_string($_POST['start_time']) : '';
$duration_raw = isset($_POST['duration']) ? $_POST['duration'] : '1';
$repeat_type = isset($_POST['repeat_type']) ? $_POST['repeat_type'] : 'once';
$payment_method = isset($_POST['payment_method']) ? $conn->real_escape_string($_POST['payment_method']) : '';

if (!$court_id || !$booking_date || !$start_time) {
    $_SESSION['error'] = 'Invalid booking data.';
    redirect('index.php');
}

if (!in_array($repeat_type, ['once', 'month_weekly', 'year_weekly'])) {
    $repeat_type = 'once';
}

if (!in_array($payment_method, ['cash', 'esewa'])) {
    $_SESSION['error'] = 'Invalid payment method.';
    redirect("booking.php?court_id=$court_id");
}

// duration
if ($duration_raw === 'ALL_DAY') {
    $duration = count($time_slots);
    $start_time = array_key_first($time_slots);
} else {
    $duration = intval($duration_raw);
}

if ($duration < 1 || $duration > max(8, count($time_slots))) {
    $_SESSION['error'] = 'Invalid duration.';
    redirect("booking.php?court_id=$court_id");
}

// court
$court_query = "SELECT * FROM courts WHERE id = $court_id AND is_active = 1";
$court_result = $conn->query($court_query);

if (!$court_result || $court_result->num_rows == 0) {
    $_SESSION['error'] = 'Court not found.';
    redirect('index.php');
}
$court = $court_result->fetch_assoc();

function buildDates($startDate, $repeat_type) {
    $dates = [$startDate];
    if ($repeat_type === 'once') return $dates;

    $weeks = ($repeat_type === 'month_weekly') ? 4 : 52;
    for ($i=1; $i<=$weeks; $i++) {
        $dates[] = date('Y-m-d', strtotime($startDate . " +{$i} week"));
    }
    return $dates;
}

function buildTimeSlotsNeeded($start_time, $duration, $time_slots) {
    $needed = [];
    $t = $start_time;
    for ($i=0; $i<$duration; $i++) {
        if (!isset($time_slots[$t])) return null;
        $needed[] = $t;
        $t = date('H:i', strtotime($t . ' +1 hour'));
    }
    return [$needed, $t];
}

$dates = buildDates($booking_date, $repeat_type);
$group_id = bin2hex(random_bytes(8));

// ONE uuid for whole payment (same for all rows)
$transaction_uuid = "TXN-" . bin2hex(random_bytes(7));

$conn->begin_transaction();

try {
    $first_booking_id = 0;
    $first_booking_date = $booking_date;

    foreach ($dates as $d) {
        $build = buildTimeSlotsNeeded($start_time, $duration, $time_slots);
        if ($build === null) {
            throw new Exception('Out of open hours.');
        }
        [$slots_needed, $end_time_24] = $build;

        // Check if any slot already booked
        $placeholders = str_repeat('?,', count($slots_needed) - 1) . '?';
        $check_query = "SELECT start_time FROM bookings
                        WHERE court_id = ?
                        AND booking_date = ?
                        AND start_time IN ($placeholders)
                        AND status = 'active'
                        FOR UPDATE";

        $stmt = $conn->prepare($check_query);
        $types = 'is' . str_repeat('s', count($slots_needed));
        $params = array_merge([$court_id, $d], $slots_needed);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            throw new Exception("Some slots are already booked on $d");
        }

        $price_per_hour = getCourtPrice($court, $d);

        $payment_status = 'pending';

        // Insert booking per hour slot
        $insert_booking = "INSERT INTO bookings
            (user_id, court_id, booking_date, start_time, end_time, total_price,
             payment_method, payment_status, status, group_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)";

        $stmt_booking = $conn->prepare($insert_booking);

        // Insert payment per booking row (your current structure)
        $insert_payment = "INSERT INTO payments
            (booking_id, transaction_uuid, payment_method, amount, status, esewa_transaction_code)
            VALUES (?, ?, ?, ?, ?, NULL)";
        $stmt_payment = $conn->prepare($insert_payment);

        foreach ($slots_needed as $slot_time) {
            $slot_end = date('H:i', strtotime($slot_time . ' +1 hour'));
            $slot_price = $price_per_hour;

            $stmt_booking->bind_param(
                'iisssdsss',
                $user_id,
                $court_id,
                $d,
                $slot_time,
                $slot_end,
                $slot_price,
                $payment_method,
                $payment_status,
                $group_id
            );

            if (!$stmt_booking->execute()) {
                throw new Exception('Failed to create booking.');
            }

            $booking_id = $conn->insert_id;
            if ($first_booking_id == 0) {
                $first_booking_id = $booking_id;
                $first_booking_date = $d;
            }

            // Insert payment row
            $p_status = 'pending';
            $stmt_payment->bind_param(
                'issds',
                $booking_id,
                $transaction_uuid,
                $payment_method,
                $slot_price,
                $p_status
            );

            if (!$stmt_payment->execute()) {
                throw new Exception('Failed to create payment row.');
            }
        }
    }

    $conn->commit();

    createNotification(
        $user_id,
        'Booking Created',
        "Your booking has been created. Payment method: {$payment_method}."
    );

    if ($payment_method === 'esewa') {
        redirect("esewa_initiate.php?transaction_uuid=" . urlencode($transaction_uuid));
    }

    $_SESSION['success'] = 'Booking confirmed (cash).';
    redirect("booking_success.php?id=$first_booking_id");

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['error'] = $e->getMessage();
    redirect("booking.php?court_id=$court_id&date=" . urlencode($booking_date) . "&time=" . urlencode($start_time) . "&duration=" . urlencode($duration_raw) . "&repeat=" . urlencode($repeat_type));
}
