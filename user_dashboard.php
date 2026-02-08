<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Get user's bookings
$bookings_query = "SELECT b.*, c.court_name, c.description
                   FROM bookings b
                   JOIN courts c ON b.court_id = c.id
                   WHERE b.user_id = $user_id
                   ORDER BY b.booking_date DESC, b.start_time DESC";
$bookings = $conn->query($bookings_query);

// Statistics
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE user_id = $user_id AND status='active'")
                        ->fetch_assoc()['count'];

$upcoming_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings 
                                   WHERE user_id = $user_id 
                                   AND booking_date >= CURDATE() 
                                   AND status='active'")
                                   ->fetch_assoc()['count'];

$total_spent = $conn->query("SELECT SUM(total_price) as total 
                             FROM bookings 
                             WHERE user_id = $user_id 
                             AND payment_status='confirmed' 
                             AND status='active'")
                             ->fetch_assoc()['total'] ?? 0;

// Notifications
$notifications = $conn->query("SELECT * FROM notifications 
                               WHERE user_id = $user_id 
                               ORDER BY created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>My Dashboard - Futsal Booking</title>

<style>
*{margin:0;padding:0;box-sizing:border-box}
body{
    font-family:Segoe UI,Tahoma,Geneva,Verdana,sans-serif;
    background:linear-gradient(135deg,#f5f7fa 0%,#c3cfe2 100%);
    min-height:100vh;
    display:flex;
    flex-direction:column;
}
.container{max-width:1200px;margin:auto;padding:0 20px;width:100%}

/* Navbar */
.navbar{
    background:#2c3e50;
    color:#fff;
    padding:15px 0;
}
.navbar .container{
    display:flex;
    justify-content:space-between;
    align-items:center;
}
.logo{color:#fff;text-decoration:none;font-weight:700;font-size:1.5rem}
.nav-links{display:flex;gap:15px;align-items:center}
.nav-links a{color:#fff;text-decoration:none;padding:8px 15px;border-radius:6px}
.nav-links a.active{background:rgba(255,255,255,.2)}
.btn-logout{
    background:#e74c3c;
    padding:8px 15px;
    border-radius:6px;
}

/* Page */
.dashboard-container{padding:30px 0}
.page-header h1{font-size:2.2rem;color:#2c3e50}
.page-header p{color:#7f8c8d;margin-bottom:25px}

/* Stats Cards (UPDATED – no square box) */
.dashboard-stats{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(280px,1fr));
    gap:25px;
    margin-bottom:35px;
}
.stat-card{
    background:#fff;
    border-radius:15px;
    padding:30px;
    text-align:center;
    box-shadow:0 4px 15px rgba(0,0,0,.1);
    position:relative;
}
.stat-card:before{
    content:'';
    position:absolute;
    left:0;
    top:0;
    width:5px;
    height:100%;
}
.stat-card.blue:before{background:#3498db}
.stat-card.green:before{background:#27ae60}
.stat-card.purple:before{background:#9b59b6}

.stat-info h3{
    font-size:2.2rem;
    color:#2c3e50;
    margin-bottom:5px;
}
.stat-info p{
    color:#7f8c8d;
    font-weight:600;
}

/* Bookings */
.dashboard-section{
    background:#fff;
    padding:30px;
    border-radius:15px;
    box-shadow:0 4px 15px rgba(0,0,0,.1);
}
.bookings-list{display:grid;gap:20px;margin-top:20px}
.booking-card{
    border:2px solid #ecf0f1;
    border-radius:12px;
    overflow:hidden;
}
.booking-header-card{
    background:#f8f9fa;
    padding:15px 20px;
    display:flex;
    justify-content:space-between;
}
.booking-details-list{padding:15px 20px}
.detail-item{
    display:flex;
    justify-content:space-between;
    padding:8px 0;
}
.btn-view{
    background:#3498db;
    color:#fff;
    padding:8px 15px;
    border-radius:6px;
    text-decoration:none;
}
.empty-state{text-align:center;padding:40px;color:#7f8c8d}

/* Footer */
footer{
    margin-top:auto;
    background:#2c3e50;
    color:#fff;
    text-align:center;
    padding:20px 0;
}
</style>
</head>

<body>

<nav class="navbar">
<div class="container">
<a href="index.php" class="logo">Futsal Booking</a>
<div class="nav-links">
<a href="index.php">Home</a>
<a href="user_dashboard.php" class="active">My Dashboard</a>
<span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
<a href="logout.php" class="btn-logout">Logout</a>
</div>
</div>
</nav>

<div class="container">
<div class="dashboard-container">

<div class="page-header">
<h1>My Dashboard</h1>
<p>Manage your bookings and view your activity</p>
</div>

<!-- Statistics -->
<div class="dashboard-stats">

<div class="stat-card blue">
<div class="stat-info">
<h3><?php echo $total_bookings; ?></h3>
<p>Total Bookings</p>
</div>
</div>

<div class="stat-card green">
<div class="stat-info">
<h3><?php echo $upcoming_bookings; ?></h3>
<p>Upcoming Bookings</p>
</div>
</div>

<div class="stat-card purple">
<div class="stat-info">
<h3>Rs. <?php echo number_format($total_spent,2); ?></h3>
<p>Total Spent</p>
</div>
</div>

</div>

<!-- Bookings -->
<div class="dashboard-section">
<h3>My Bookings</h3>

<?php if($bookings->num_rows>0): ?>
<div class="bookings-list">
<?php while($booking=$bookings->fetch_assoc()): ?>
<div class="booking-card">
<div class="booking-header-card">
<h4><?php echo htmlspecialchars($booking['court_name']); ?></h4>
</div>

<div class="booking-details-list">
<div class="detail-item">
<span>Booking ID</span>
<span>#<?php echo str_pad($booking['id'],6,'0',STR_PAD_LEFT); ?></span>
</div>

<div class="detail-item">
<span>Date</span>
<span><?php echo date('F j, Y',strtotime($booking['booking_date'])); ?></span>
</div>

<div class="detail-item">
<span>Time</span>
<span><?php echo date('g:i A',strtotime($booking['start_time'])); ?> - 
<?php echo date('g:i A',strtotime($booking['end_time'])); ?></span>
</div>

<div class="detail-item">
<span>Amount</span>
<span>Rs. <?php echo number_format($booking['total_price'],2); ?></span>
</div>

<div class="detail-item">
<span>Payment Status</span>
<span><?php echo ucfirst($booking['payment_status']); ?></span>
</div>

<a href="booking_details.php?id=<?php echo $booking['id']; ?>" class="btn-view">View Details</a>

</div>
</div>
<?php endwhile; ?>
</div>
<?php else: ?>
<div class="empty-state">
<p>You haven't made any bookings yet.</p>
</div>
<?php endif; ?>

</div>
</div>
</div>

<footer>
<div class="container">
<p>&copy; 2026 Futsal Booking System</p>
</div>
</footer>

</body>
</html>
