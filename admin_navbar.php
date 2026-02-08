<nav class="admin-navbar">
    <div class="admin-nav-container">
        <div class="admin-brand">
            <h1>Futsal Admin Panel</h1>
        </div>
        <div class="admin-nav-right">
            <a href="index.php" class="nav-link" target="_blank">View Site</a>
            <div class="admin-user-menu">
                <span><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="logout.php" class="btn-logout-admin">Logout</a>
            </div>
        </div>
    </div>
</nav>