<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="admin-sidebar">
    <ul class="sidebar-menu">
        <li class="<?php echo $current_page == 'admin_dashboard.php' ? 'active' : ''; ?>">
            <a href="admin_dashboard.php">
                <span class="menu-icon"></span>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="<?php echo $current_page == 'admin_bookings.php' ? 'active' : ''; ?>">
            <a href="admin_bookings.php">
                <span class="menu-icon"></span>
                <span>All Bookings</span>
            </a>
        </li>
        <li class="<?php echo $current_page == 'admin_courts.php' ? 'active' : ''; ?>">
            <a href="admin_courts.php">
                <span class="menu-icon"></span>
                <span>Manage Courts</span>
            </a>
        </li>
        <li class="<?php echo $current_page == 'admin_users.php' ? 'active' : ''; ?>">
            <a href="admin_users.php">
                <span class="menu-icon"></span>
                <span>Users</span>
            </a>
        </li>
        <li class="<?php echo $current_page == 'admin_reports.php' ? 'active' : ''; ?>">
            <a href="admin_reports.php">
                <span class="menu-icon"></span>
                <span>Reports</span>
            </a>
        </li>
        <li class="<?php echo $current_page == 'admin_settings.php' ? 'active' : ''; ?>">
            <a href="admin_settings.php">
                <span class="menu-icon"></span>
                <span>Settings</span>
            </a>
        </li>
    </ul>
</div>