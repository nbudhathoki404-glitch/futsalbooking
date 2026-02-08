<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle Profile Update
if (isset($_POST['update_profile'])) {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    
    // Check if email is already taken by another user
    $check_query = "SELECT id FROM users WHERE email = '$email' AND id != $user_id";
    $check_result = $conn->query($check_query);
    
    if ($check_result->num_rows > 0) {
        $error = 'Email is already registered to another account';
    } else {
        $update_query = "UPDATE users SET 
                        full_name = '$full_name',
                        email = '$email',
                        phone = '$phone'
                        WHERE id = $user_id";
        
        if ($conn->query($update_query)) {
            $_SESSION['user_name'] = $full_name;
            $_SESSION['user_email'] = $email;
            $message = 'Profile updated successfully';
        } else {
            $error = 'Failed to update profile';
        }
    }
}

// Handle Password Change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Get current password
    $check_query = "SELECT password FROM users WHERE id = $user_id";
    $result = $conn->query($check_query);
    $user = $result->fetch_assoc();
    
    if (!password_verify($current_password, $user['password'])) {
        $error = 'Current password is incorrect';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET password = '$hashed' WHERE id = $user_id";
        
        if ($conn->query($update_query)) {
            $message = 'Password changed successfully';
        } else {
            $error = 'Failed to change password';
        }
    }
}

// Get user information
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_info = $conn->query($user_query)->fetch_assoc();

// Get user statistics
$stats_query = "SELECT 
                   COUNT(*) as total_bookings,
                   SUM(CASE WHEN status = 'active' AND booking_date >= CURDATE() THEN 1 ELSE 0 END) as upcoming_bookings,
                   SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_bookings,
                   SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings,
                   SUM(CASE WHEN payment_status = 'confirmed' THEN total_price ELSE 0 END) as total_spent
                FROM bookings 
                WHERE user_id = $user_id";
$stats = $conn->query($stats_query)->fetch_assoc();

// Get recent bookings
$recent_bookings_query = "SELECT b.*, c.court_name 
                          FROM bookings b 
                          JOIN courts c ON b.court_id = c.id 
                          WHERE b.user_id = $user_id 
                          ORDER BY b.created_at DESC 
                          LIMIT 5";
$recent_bookings = $conn->query($recent_bookings_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Futsal Booking</title>
    <link rel="stylesheet" href="admin.css">
    <style>
        .profile-container {
            max-width: 1200px;
            margin: 40px auto;
        }
        .profile-header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 30px;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            font-weight: bold;
        }
        .profile-info h2 {
            margin-bottom: 5px;
            color: #2c3e50;
        }
        .profile-info p {
            color: #7f8c8d;
            margin: 5px 0;
        }
        .profile-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        .profile-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .profile-section h3 {
            margin-bottom: 20px;
            color: #2c3e50;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
        }
        .stats-mini-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        .stat-mini-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #3498db;
        }
        .stat-mini-value {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .stat-mini-label {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-top: 5px;
        }
        .recent-activity-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
            border-left: 3px solid #3498db;
        }
        .recent-activity-item h4 {
            margin-bottom: 5px;
            color: #2c3e50;
        }
        .recent-activity-item p {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin: 3px 0;
        }
        @media (max-width: 768px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">Futsal Booking</a>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="user_dashboard.php">My Dashboard</a>
                <a href="user_profile.php" class="active">My Profile</a>
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="profile-container">
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($user_info['full_name'], 0, 1)); ?>
                </div>
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars($user_info['full_name']); ?></h2>
                    <p><?php echo htmlspecialchars($user_info['email']); ?></p>
                    <p><?php echo htmlspecialchars($user_info['phone']); ?></p>
                    <p><small>Member since <?php echo date('F Y', strtotime($user_info['created_at'])); ?></small></p>
                </div>
            </div>

            <div class="profile-grid">
                <!-- Left Column -->
                <div>
                    <!-- Edit Profile -->
                    <div class="profile-section">
                        <h3>Edit Profile</h3>
                        <form method="POST">
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user_info['full_name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user_info['email']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="tel" name="phone" value="<?php echo htmlspecialchars($user_info['phone']); ?>" required>
                            </div>
                            <button type="submit" name="update_profile" class="btn-submit">Update Profile</button>
                        </form>
                    </div>

                    <!-- Change Password -->
                    <div class="profile-section" style="margin-top: 30px;">
                        <h3>Change Password</h3>
                        <form method="POST">
                            <div class="form-group">
                                <label>Current Password</label>
                                <input type="password" name="current_password" required>
                            </div>
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" required minlength="6">
                                <small>Minimum 6 characters</small>
                            </div>
                            <div class="form-group">
                                <label>Confirm New Password</label>
                                <input type="password" name="confirm_password" required minlength="6">
                            </div>
                            <button type="submit" name="change_password" class="btn-submit">Change Password</button>
                        </form>
                    </div>
                </div>

                <!-- Right Column -->
                <div>
                    <!-- Statistics -->
                    <div class="profile-section">
                        <h3>My Statistics</h3>
                        <div class="stats-mini-grid">
                            <div class="stat-mini-card">
                                <div class="stat-mini-value"><?php echo $stats['total_bookings']; ?></div>
                                <div class="stat-mini-label">Total Bookings</div>
                            </div>
                            <div class="stat-mini-card" style="border-left-color: #27ae60;">
                                <div class="stat-mini-value" style="color: #27ae60;"><?php echo $stats['upcoming_bookings']; ?></div>
                                <div class="stat-mini-label">Upcoming</div>
                            </div>
                            <div class="stat-mini-card" style="border-left-color: #9b59b6;">
                                <div class="stat-mini-value" style="color: #9b59b6;"><?php echo $stats['completed_bookings']; ?></div>
                                <div class="stat-mini-label">Completed</div>
                            </div>
                            <div class="stat-mini-card" style="border-left-color: #e74c3c;">
                                <div class="stat-mini-value" style="color: #e74c3c;"><?php echo $stats['cancelled_bookings']; ?></div>
                                <div class="stat-mini-label">Cancelled</div>
                            </div>
                        </div>
                        <div style="margin-top: 20px; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px; text-align: center; color: white;">
                            <div style="font-size: 0.9rem; opacity: 0.9;">Total Spent</div>
                            <div style="font-size: 2rem; font-weight: bold; margin-top: 5px;">
                                Rs. <?php echo number_format($stats['total_spent'], 2); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="profile-section" style="margin-top: 30px;">
                        <h3>Recent Bookings</h3>
                        <?php if ($recent_bookings->num_rows > 0): ?>
                            <?php while ($booking = $recent_bookings->fetch_assoc()): ?>
                                <div class="recent-activity-item">
                                    <h4><?php echo htmlspecialchars($booking['court_name']); ?></h4>
                                    <p><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?> at <?php echo date('g:i A', strtotime($booking['start_time'])); ?></p>
                                    <p>
                                        <span class="badge badge-<?php echo $booking['status']; ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                        <span class="badge badge-<?php echo $booking['payment_status']; ?>">
                                            <?php echo ucfirst($booking['payment_status']); ?>
                                        </span>
                                    </p>
                                </div>
                            <?php endwhile; ?>
                            <a href="user_dashboard.php" class="btn-secondary" style="width: 100%; text-align: center; margin-top: 15px; display: block;">
                                View All Bookings
                            </a>
                        <?php else: ?>
                            <p style="text-align: center; color: #7f8c8d; padding: 40px 0;">
                                No bookings yet. <a href="index.php">Book your first court!</a>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- Account Actions -->
                    <div class="profile-section" style="margin-top: 30px;">
                        <h3>Account Actions</h3>
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <a href="user_dashboard.php" class="btn-primary" style="text-align: center;">Go to Dashboard</a>
                            <a href="index.php" class="btn-secondary" style="text-align: center;">Book New Court</a>
                            <button onclick="if(confirm('Are you sure you want to logout?')) window.location.href='logout.php'" 
                                    class="btn-secondary" style="background: #95a5a6;">
                                Logout
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2024 Futsal Booking System. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>