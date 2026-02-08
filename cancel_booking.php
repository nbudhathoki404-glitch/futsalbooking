<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

if ($booking_id > 0) {
    // Verify this booking belongs to the user
    $verify_query = "SELECT * FROM bookings WHERE id = $booking_id AND user_id = $user_id AND status = 'active'";
    $result = $conn->query($verify_query);
    
    if ($result->num_rows > 0) {
        $booking = $result->fetch_assoc();
        
        // Check if booking is at least 24 hours away
        $booking_datetime = strtotime($booking['booking_date'] . ' ' . $booking['start_time']);
        $hours_until_booking = ($booking_datetime - time()) / 3600;
        
        if ($hours_until_booking < 24) {
            $_SESSION['error'] = 'Cancellations must be made at least 24 hours before the booking time.';
        } else {
            // Cancel the booking
            $cancel_query = "UPDATE bookings SET status = 'cancelled', cancelled_at = NOW() WHERE id = $booking_id";
            
            if ($conn->query($cancel_query)) {
                $_SESSION['success'] = 'Booking cancelled successfully.';
            } else {
                $_SESSION['error'] = 'Failed to cancel booking. Please try again.';
            }
        }
    } else {
        $_SESSION['error'] = 'Booking not found or already cancelled.';
    }
} else {
    $_SESSION['error'] = 'Invalid booking ID.';
}

redirect('user_dashboard.php');
?>