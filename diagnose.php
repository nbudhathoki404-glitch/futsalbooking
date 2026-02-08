<?php
require_once 'config.php';

echo "<h1>Futsal Booking System Diagnostics</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; max-width: 1000px; margin: 20px auto; padding: 20px; }
    .success { color: green; font-weight: bold; }
    .error { color: red; font-weight: bold; }
    .warning { color: orange; font-weight: bold; }
    table { border-collapse: collapse; width: 100%; margin: 20px 0; }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background-color: #4CAF50; color: white; }
    .section { background: #f9f9f9; padding: 15px; margin: 20px 0; border-left: 4px solid #4CAF50; }
</style>";

// 1. Check Database Connection
echo "<div class='section'>";
echo "<h2>1. Database Connection</h2>";
if ($conn->connect_error) {
    echo "<p class='error'>✗ Database connection failed: " . $conn->connect_error . "</p>";
} else {
    echo "<p class='success'>✓ Database connected successfully</p>";
}
echo "</div>";

// 2. Check if users table has role column
echo "<div class='section'>";
echo "<h2>2. Users Table Structure</h2>";
$columns_query = "DESCRIBE users";
$columns_result = $conn->query($columns_query);

$has_role = false;
echo "<table><tr><th>Column</th><th>Type</th><th>Null</th><th>Default</th></tr>";
while ($col = $columns_result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $col['Field'] . "</td>";
    echo "<td>" . $col['Type'] . "</td>";
    echo "<td>" . $col['Null'] . "</td>";
    echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
    echo "</tr>";
    
    if ($col['Field'] == 'role') {
        $has_role = true;
    }
}
echo "</table>";

if ($has_role) {
    echo "<p class='success'>✓ Role column exists</p>";
} else {
    echo "<p class='error'>✗ Role column is missing! Run this SQL:</p>";
    echo "<code>ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user' AFTER phone;</code>";
}
echo "</div>";

// 3. Check for admin users
echo "<div class='section'>";
echo "<h2>3. Admin Users</h2>";
$admin_query = "SELECT id, full_name, email, role FROM users WHERE role = 'admin'";
$admin_result = $conn->query($admin_query);

if ($admin_result && $admin_result->num_rows > 0) {
    echo "<p class='success'>✓ Found " . $admin_result->num_rows . " admin user(s)</p>";
    echo "<table><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
    while ($admin = $admin_result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $admin['id'] . "</td>";
        echo "<td>" . $admin['full_name'] . "</td>";
        echo "<td>" . $admin['email'] . "</td>";
        echo "<td><strong>" . $admin['role'] . "</strong></td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='error'>✗ No admin users found!</p>";
    echo "<p>Solution: <a href='create_admin.php'>Click here to create an admin user</a></p>";
}
echo "</div>";

// 4. Check all users
echo "<div class='section'>";
echo "<h2>4. All Users</h2>";
$users_query = "SELECT id, full_name, email, role, created_at FROM users ORDER BY id DESC LIMIT 10";
$users_result = $conn->query($users_query);

if ($users_result && $users_result->num_rows > 0) {
    echo "<p>Showing last 10 users:</p>";
    echo "<table><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr>";
    while ($user = $users_result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . $user['full_name'] . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td>" . ($user['role'] ?? 'N/A') . "</td>";
        echo "<td>" . $user['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p class='warning'>⚠ No users in database</p>";
}
echo "</div>";

// 5. Check bookings table structure
echo "<div class='section'>";
echo "<h2>5. Bookings Table Structure</h2>";
$booking_columns_query = "DESCRIBE bookings";
$booking_columns_result = $conn->query($booking_columns_query);

$has_status = false;
echo "<table><tr><th>Column</th><th>Type</th></tr>";
while ($col = $booking_columns_result->fetch_assoc()) {
    echo "<tr><td>" . $col['Field'] . "</td><td>" . $col['Type'] . "</td></tr>";
    if ($col['Field'] == 'status') {
        $has_status = true;
    }
}
echo "</table>";

if ($has_status) {
    echo "<p class='success'>✓ Status column exists in bookings</p>";
} else {
    echo "<p class='error'>✗ Status column missing! Run the Additional Database Changes SQL</p>";
}
echo "</div>";

// 6. Check notifications table
echo "<div class='section'>";
echo "<h2>6. Notifications Table</h2>";
$tables_query = "SHOW TABLES LIKE 'notifications'";
$tables_result = $conn->query($tables_query);

if ($tables_result->num_rows > 0) {
    echo "<p class='success'>✓ Notifications table exists</p>";
} else {
    echo "<p class='error'>✗ Notifications table missing! Run the Additional Database Changes SQL</p>";
}
echo "</div>";

// 7. Check admin_logs table
echo "<div class='section'>";
echo "<h2>7. Admin Logs Table</h2>";
$logs_query = "SHOW TABLES LIKE 'admin_logs'";
$logs_result = $conn->query($logs_query);

if ($logs_result->num_rows > 0) {
    echo "<p class='success'>✓ Admin logs table exists</p>";
} else {
    echo "<p class='error'>✗ Admin logs table missing! Run the Additional Database Changes SQL</p>";
}
echo "</div>";

// 8. Check session configuration
echo "<div class='section'>";
echo "<h2>8. Session Configuration</h2>";
if (session_status() == PHP_SESSION_ACTIVE) {
    echo "<p class='success'>✓ Session is active</p>";
    echo "<p>Session ID: " . session_id() . "</p>";
    
    if (isset($_SESSION['user_id'])) {
        echo "<p class='success'>✓ User is logged in</p>";
        echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
        echo "<p>User Name: " . ($_SESSION['user_name'] ?? 'Not set') . "</p>";
        echo "<p>User Role: " . ($_SESSION['user_role'] ?? 'Not set') . "</p>";
    } else {
        echo "<p class='warning'>⚠ No user logged in</p>";
    }
} else {
    echo "<p class='error'>✗ Session not active</p>";
}
echo "</div>";

// 9. Test password hashing
echo "<div class='section'>";
echo "<h2>9. Password Test</h2>";
$test_password = 'admin123';
$test_hash = password_hash($test_password, PASSWORD_DEFAULT);
echo "<p>Test password: <code>$test_password</code></p>";
echo "<p>Generated hash: <code>$test_hash</code></p>";
echo "<p>Verification: " . (password_verify($test_password, $test_hash) ? "<span class='success'>✓ Works</span>" : "<span class='error'>✗ Failed</span>") . "</p>";
echo "</div>";

// Summary and recommendations
echo "<div class='section'>";
echo "<h2>10. Summary & Next Steps</h2>";

$issues = [];

if (!$has_role) {
    $issues[] = "Role column missing from users table";
}

if (!$admin_result || $admin_result->num_rows == 0) {
    $issues[] = "No admin users found";
}

if (!$has_status) {
    $issues[] = "Status column missing from bookings table";
}

if (count($issues) > 0) {
    echo "<p class='error'><strong>Issues Found:</strong></p><ul>";
    foreach ($issues as $issue) {
        echo "<li>$issue</li>";
    }
    echo "</ul>";
    
    echo "<p><strong>To fix:</strong></p>";
    echo "<ol>";
    echo "<li><a href='create_admin.php'>Create admin user</a> (if role column exists)</li>";
    echo "<li>If tables are missing columns, run the Additional Database Changes SQL in phpMyAdmin</li>";
    echo "<li>Refresh this page to verify fixes</li>";
    echo "</ol>";
} else {
    echo "<p class='success'>✓ All checks passed! System is configured correctly.</p>";
    echo "<p><a href='login.php'>Go to login page</a></p>";
}
echo "</div>";

echo "<hr><p><strong>DELETE THIS FILE (diagnose.php) after fixing issues for security!</strong></p>";
?>