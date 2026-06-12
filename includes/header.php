<?php
if (!isset($_SESSION)) {
    session_start();
}
?>
<header>
    <div class="header-content">
        <div class="logo">XYSHOP</div>
        <div class="user-info">
            <span>Welcome, <?php echo $_SESSION['full_name'] ?? 'Shopkeeper'; ?></span>
            <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>
</header>

<nav>
    <ul class="nav-menu">
        <li><a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a></li>
        <li><a href="products.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>">Products</a></li>
        <li><a href="stock_in.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'stock_in.php' ? 'active' : ''; ?>">Stock In</a></li>
        <li><a href="stock_out.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'stock_out.php' ? 'active' : ''; ?>">Stock Out</a></li>
        <li><a href="reports.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">Reports</a></li>
    </ul>
</nav>