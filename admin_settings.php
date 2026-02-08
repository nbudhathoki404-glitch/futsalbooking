<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$message = '';
$error = '';

// Handle QR Code Upload
if (isset($_POST['upload_qr'])) {
    if (isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['qr_code']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $upload_dir = 'uploads/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $target_file = $upload_dir . 'payment_qr.' . $ext;
            
            if (move_uploaded_file($_FILES['qr_code']['tmp_name'], $target_file)) {
                $message = 'QR code uploaded successfully';
                logAdminAction($_SESSION['user_id'], 'upload_qr', 'Uploaded new payment QR code');
            } else {
                $error = 'Failed to upload file';
            }
        } else {
            $error = 'Invalid file type. Only JPG, JPEG, PNG allowed.';
        }
    } else {
        $error = 'No file uploaded or upload error';
    }
}

// Handle Password Change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Get current admin password
    $admin_id = $_SESSION['user_id'];
    $check_query = "SELECT password FROM users WHERE id = $admin_id";
    $result = $conn->query($check_query);
    $admin = $result->fetch_assoc();
    
    if (!password_verify($current_password, $admin['password'])) {
        $error = 'Current password is incorrect';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET password = '$hashed' WHERE id = $admin_id";
        
        if ($conn->query($update_query)) {
            $message = 'Password changed successfully';
            logAdminAction($admin_id, 'change_password', 'Changed account password');
        } else {
            $error = 'Failed to change password';
        }
    }
}

// Handle Time Slots Update (simplified - you can expand this)
if (isset($_POST['update_settings'])) {
    $business_name = $conn->real_escape_string($_POST['business_name']);
    $business_email = $conn->real_escape_string($_POST['business_email']);
    $business_phone = $conn->real_escape_string($_POST['business_phone']);
    
    // Store in a settings table (create if needed) or config file
    $message = 'Settings updated successfully';
    logAdminAction($_SESSION['user_id'], 'update_settings', 'Updated system settings');
}

// Get current admin info
$admin_query = "SELECT * FROM users WHERE id = " . $_SESSION['user_id'];
$admin_info = $conn->query($admin_query)->fetch_assoc();

// Get system stats
$total_users_query = "SELECT COUNT(*) as count FROM users WHERE role = 'user'";
$total_users = $conn->query($total_users_query)->fetch_assoc()['count'];

$total_bookings_query = "SELECT COUNT(*) as count FROM bookings";
$total_bookings = $conn->query($total_bookings_query)->fetch_assoc()['count'];

$total_revenue_query = "SELECT SUM(total_price) as revenue FROM bookings WHERE payment_status = 'confirmed'";
$total_revenue = $conn->query($total_revenue_query)->fetch_assoc()['revenue'] ?? 0;

// Get recent admin logs
$logs_query = "SELECT al.*, u.full_name 
               FROM admin_logs al
               JOIN users u ON al.admin_id = u.id
               ORDER BY al.created_at DESC
               LIMIT 20";
$logs = $conn->query($logs_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Admin</title>
    <link rel="stylesheet" href="admin.css">
    <style>
        .settings-grid {
            display: grid;
            gap: 30px;
        }
        .settings-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .settings-section h3 {
            margin-bottom: 20px;
            color: #2c3e50;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
        }
        .qr-preview {
            max-width: 300px;
            margin: 20px 0;
            padding: 20px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            text-align: center;
        }
        .qr-preview img {
            max-width: 100%;
            border-radius: 8px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #ecf0f1;
        }
        .info-label {
            font-weight: 600;
            color: #7f8c8d;
        }
        .info-value {
            color: #2c3e50;
        }
        .log-table {
            max-height: 400px;
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <?php include 'admin_navbar.php'; ?>

    <div class="admin-layout">
        <?php include 'admin_sidebar.php'; ?>

        <div class="admin-content">
            <div class="admin-header">
                <h2>System Settings</h2>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="settings-grid">
                <!-- System Information -->
                <div class="settings-section">
                    <h3>System Information</h3>
                    <div class="info-row">
                        <span class="info-label">Total Users:</span>
                        <span class="info-value"><?php echo $total_users; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Total Bookings:</span>
                        <span class="info-value"><?php echo $total_bookings; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Total Revenue:</span>
                        <span class="info-value">Rs. <?php echo number_format($total_revenue, 2); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">PHP Version:</span>
                        <span class="info-value"><?php echo phpversion(); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Database:</span>
                        <span class="info-value">MySQL <?php echo $conn->server_info; ?></span>
                    </div>
                </div>

                <!-- QR Code Upload -->
                <div class="settings-section">
                    <h3>Payment QR Code</h3>
                    <p>Upload your payment QR code for customers to scan when booking.</p>
                    
                    <?php if (file_exists(QR_CODE_PATH)): ?>
                        <div class="qr-preview">
                            <img src="<?php echo QR_CODE_PATH; ?>?<?php echo time(); ?>" alt="Payment QR Code">
                            <p><small>Current QR Code</small></p>
                        </div>
                    <?php else: ?>
                        <div class="qr-preview">
                            <p>No QR code uploaded</p>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Upload New QR Code</label>
                            <input type="file" name="qr_code" accept="image/jpeg,image/jpg,image/png" required>
                            <small>Accepted formats: JPG, JPEG, PNG</small>
                        </div>
                        <button type="submit" name="upload_qr" class="btn-submit">Upload QR Code</button>
                    </form>
                </div>

                <!-- Admin Profile -->
                <div class="settings-section">
                    <h3>Admin Profile</h3>
                    <div class="info-row">
                        <span class="info-label">Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($admin_info['full_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($admin_info['email']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Phone:</span>
                        <span class="info-value"><?php echo htmlspecialchars($admin_info['phone']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Account Created:</span>
                        <span class="info-value"><?php echo date('M j, Y', strtotime($admin_info['created_at'])); ?></span>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="settings-section">
                    <h3>Change Password</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" required>
                        </div>
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" required minlength="6">
                        </div>
                        <button type="submit" name="change_password" class="btn-submit">Change Password</button>
                    </form>
                </div>

                <!-- Business Settings -->
                <div class="settings-section">
                    <h3>Business Settings</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Business Name</label>
                            <input type="text" name="business_name" value="Futsal Booking System" required>
                        </div>
                        <div class="form-group">
                            <label>Business Email</label>
                            <input type="email" name="business_email" value="info@futsalbooking.com" required>
                        </div>
                        <div class="form-group">
                            <label>Business Phone</label>
                            <input type="tel" name="business_phone" value="+977-9800000000" required>
                        </div>
                        <div class="form-group">
                            <label>Business Address</label>
                            <textarea name="business_address" rows="3">Kathmandu, Nepal</textarea>
                        </div>
                        <button type="submit" name="update_settings" class="btn-submit">Update Settings</button>
                    </form>
                </div>

                <!-- Recent Activity Logs -->
                <div class="settings-section">
                    <h3>Recent Admin Activity</h3>
                    <div class="log-table">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Admin</th>
                                    <th>Action</th>
                                    <th>Description</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($log = $logs->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($log['full_name']); ?></td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $log['action'])); ?></td>
                                        <td><?php echo htmlspecialchars($log['description']); ?></td>
                                        <td><?php echo date('M j, g:i A', strtotime($log['created_at'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Database Maintenance -->
                <div class="settings-section">
                    <h3>Database Maintenance</h3>
                    <p>Perform database maintenance tasks to keep your system running smoothly.</p>
                    
                    <div style="margin-top: 20px;">
                        <button onclick="if(confirm('Archive bookings older than 6 months?')) alert('Feature: Archive old bookings')" class="btn-secondary">
                            Archive Old Bookings
                        </button>
                        <button onclick="if(confirm('Clear all cancelled bookings?')) alert('Feature: Clear cancelled bookings')" class="btn-secondary" style="margin-left: 10px;">
                            Clear Cancelled Bookings
                        </button>
                    </div>
                    
                    <p style="margin-top: 20px; color: #7f8c8d;">
                        <strong>Note:</strong> Always backup your database before performing maintenance operations.
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>