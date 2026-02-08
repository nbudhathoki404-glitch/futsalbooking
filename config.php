<?php
// ============================================
// DATABASE CONFIGURATION
// ============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'futsal_booking');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================
// SYSTEM CONFIGURATION
// ============================================
// QR Code Image Path
define('QR_CODE_PATH', 'uploads/payment_qr.jpg');

// Time slots available (24-hour format)
$time_slots = [
    '06:00' => '06:00 - 07:00',
    '07:00' => '07:00 - 08:00',
    '08:00' => '08:00 - 09:00',
    '09:00' => '09:00 - 10:00',
    '10:00' => '10:00 - 11:00',
    '11:00' => '11:00 - 12:00',
    '12:00' => '12:00 - 13:00',
    '13:00' => '13:00 - 14:00',
    '14:00' => '14:00 - 15:00',
    '15:00' => '15:00 - 16:00',
    '16:00' => '16:00 - 17:00',
    '17:00' => '17:00 - 18:00',
    '18:00' => '18:00 - 19:00',
    '19:00' => '19:00 - 20:00',
    '20:00' => '20:00 - 21:00',
    '21:00' => '21:00 - 22:00'
];

// ============================================
// AUTHENTICATION HELPER FUNCTIONS
// ============================================

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
//function isAdmin() {
    //return isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin';
//}//
function isAdmin() {
    return isset($_SESSION['user_role']) 
        && strtolower(trim($_SESSION['user_role'])) === 'admin';
}


/**
 * Redirect to another page
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

// ============================================
// NOTIFICATION FUNCTIONS
// ============================================

/**
 * Create notification for user
 */
function createNotification($user_id, $title, $message) {
    global $conn;
    $title = $conn->real_escape_string($title);
    $message = $conn->real_escape_string($message);
    
    $query = "INSERT INTO notifications (user_id, title, message) VALUES ($user_id, '$title', '$message')";
    return $conn->query($query);
}

/**
 * Log admin actions
 */
function logAdminAction($admin_id, $action, $description) {
    global $conn;
    $action = $conn->real_escape_string($action);
    $description = $conn->real_escape_string($description);
    
    $query = "INSERT INTO admin_logs (admin_id, action, description) VALUES ($admin_id, '$action', '$description')";
    return $conn->query($query);
}

// ============================================
// PRICING HELPER FUNCTIONS
// ============================================

/**
 * Get price for a court on a specific date
 * @param array $court - Court data from database
 * @param string $date - Date in Y-m-d format
 * @return float - Price for that day
 */
function getCourtPrice($court, $date) {
    $day_of_week = date('w', strtotime($date)); // 0=Sunday, 1=Monday, ..., 6=Saturday
    
    // Map day number to price column
    $price_columns = [
        0 => 'sunday_price',
        1 => 'monday_price',
        2 => 'tuesday_price',
        3 => 'wednesday_price',
        4 => 'thursday_price',
        5 => 'friday_price',
        6 => 'saturday_price'
    ];
    
    $price_column = $price_columns[$day_of_week];
    
    // If day-specific price exists and is greater than 0, use it
    if (isset($court[$price_column]) && $court[$price_column] !== null && $court[$price_column] > 0) {
        return floatval($court[$price_column]);
    }
    
    // Fallback: Saturday gets saturday_price, others get weekday_price
    if ($day_of_week == 6) {
        return floatval($court['saturday_price']);
    } else {
        return floatval($court['weekday_price']);
    }
}

/**
 * Get all prices for a court (for display purposes)
 * @param array $court - Court data from database
 * @return array - Array of day => price
 */
function getAllCourtPrices($court) {
    $prices = [];
    $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    
    for ($i = 0; $i <= 6; $i++) {
        // Create a date for that day of week
        $date = date('Y-m-d', strtotime('next ' . $days[$i]));
        $prices[$days[$i]] = getCourtPrice($court, $date);
    }
    
    return $prices;
}

/**
 * Get day name from date
 * @param string $date - Date in Y-m-d format
 * @return string - Day name (e.g., "Monday")
 */
function getDayName($date) {
    return date('l', strtotime($date));
}

// ============================================
// VALIDATION FUNCTIONS
// ============================================

/**
 * Validate email format
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Sanitize input string
 */
function sanitizeInput($input) {
    global $conn;
    return $conn->real_escape_string(trim($input));
}

/**
 * Validate phone number (basic validation)
 */
function validatePhone($phone) {
    // Remove all non-numeric characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    // Check if length is reasonable (10 digits for most countries)
    return strlen($phone) >= 10 && strlen($phone) <= 15;
}

// ============================================
// DATE/TIME HELPER FUNCTIONS
// ============================================

/**
 * Format date for display
 */
function formatDate($date, $format = 'M j, Y') {
    return date($format, strtotime($date));
}

/**
 * Format time for display
 */
function formatTime($time, $format = 'g:i A') {
    return date($format, strtotime($time));
}

/**
 * Check if date is in the past
 */
function isPastDate($date) {
    return strtotime($date) < strtotime(date('Y-m-d'));
}

/**
 * Check if date is today
 */
function isToday($date) {
    return $date === date('Y-m-d');
}

// ============================================
// ERROR HANDLING
// ============================================

/**
 * Set error message in session
 */
function setError($message) {
    $_SESSION['error'] = $message;
}

/**
 * Set success message in session
 */
function setSuccess($message) {
    $_SESSION['success'] = $message;
}

/**
 * Get and clear error message
 */
function getError() {
    if (isset($_SESSION['error'])) {
        $error = $_SESSION['error'];
        unset($_SESSION['error']);
        return $error;
    }
    return null;
}

/**
 * Get and clear success message
 */
function getSuccess() {
    if (isset($_SESSION['success'])) {
        $success = $_SESSION['success'];
        unset($_SESSION['success']);
        return $success;
    }
    return null;
}

// ============================================
// DEBUG MODE (Set to false in production)
// ============================================
define('DEBUG_MODE', false);

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
?>