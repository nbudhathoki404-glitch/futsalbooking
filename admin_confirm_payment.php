<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($booking_id > 0) {
    // Update payment status
    $update_query = "UPDATE bookings SET payment_status = 'confirmed' WHERE id = $booking_id";
    
    if ($conn->query($update_query)) {
        // Get booking details for notification
        $booking_query = "SELECT user_id, court_id FROM bookings WHERE id = $booking_id";
        $booking = $conn->query($booking_query)->fetch_assoc();
        
        // Create notification for user
        createNotification($booking['user_id'], 'Payment Confirmed', 'Your payment has been confirmed for booking #' . str_pad($booking_id, 6, '0', STR_PAD_LEFT));
        
        // Log admin action
        logAdminAction($_SESSION['user_id'], 'confirm_payment', "Confirmed payment for booking ID: $booking_id");
        
        $_SESSION['success'] = 'Payment confirmed successfully';
    } else {
        $_SESSION['error'] = 'Failed to confirm payment';
    }
}

redirect('admin_bookings.php');
?>