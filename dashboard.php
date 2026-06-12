<?php
require_once 'config/db_connection.php';
requireLogin();

// Get statistics
$stats = [];

// Total products
$sql = "SELECT COUNT(*) as total FROM product";
$result = mysqli_query($conn, $sql);
$stats['total_products'] = mysqli_fetch_assoc($result)['total'];

// Today's stock in
$sql = "SELECT SUM(quantity) as total FROM productIn WHERE DATE(date_time) = CURDATE()";
$result = mysqli_query($conn, $sql);
$stats['today_stock_in'] = mysqli_fetch_assoc($result)['total'] ?: 0;

// Today's stock out
$sql = "SELECT SUM(quantity) as total FROM productOut WHERE DATE(date_time) = CURDATE()";
$result = mysqli_query($conn, $sql);
$stats['today_stock_out'] = mysqli_fetch_assoc($result)['total'] ?: 0;

// Total stock value
$sql = "SELECT SUM(total_price) as total FROM productIn";
$result = mysqli_query($conn, $sql);
$stats['total_stock_value'] = mysqli_fetch_assoc($result)['total'] ?: 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XYSHOP - Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1 style="margin-bottom: 30px;">Dashboard</h1>
        
        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-label">Total Products</div>
                <div class="stat-value"><?php echo $stats['total_products']; ?></div>
            </div>
            
            <div class="stat-card">
                <div class="stat-label">Today's Stock In</div>
                <div class="stat-value"><?php echo $stats['today_stock_in']; ?></div>
            </div>
            
            <div class="stat-card">
                <div class="stat-label">Today's Stock Out</div>
                <div class="stat-value"><?php echo $stats['today_stock_out']; ?></div>
            </div>
            
            <div class="stat-card">
                <div class="stat-label">Total Stock Value</div>
                <div class="stat-value">RWF <?php echo number_format($stats['total_stock_value'], 2); ?></div>
            </div>
        </div>
        
        <!-- Recent Stock Movements -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Recent Stock Movements</h2>
            </div>
            
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Total Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Get recent stock in
                        $sql = "SELECT p.product_name, pi.* FROM productIn pi 
                                JOIN product p ON pi.product_code = p.product_code 
                                ORDER BY pi.date_time DESC LIMIT 5";
                        $result = mysqli_query($conn, $sql);
                        
                        while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo date('Y-m-d H:i', strtotime($row['date_time'])); ?></td>
                            <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                            <td><span style="color: #10b981; font-weight: bold;">Stock In</span></td>
                            <td><?php echo $row['quantity']; ?></td>
                            <td>RWF <?php echo number_format($row['unit_price'], 2); ?></td>
                            <td>RWF <?php echo number_format($row['total_price'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php
                        // Get recent stock out
                        $sql = "SELECT p.product_name, po.* FROM productOut po 
                                JOIN product p ON po.product_code = p.product_code 
                                ORDER BY po.date_time DESC LIMIT 5";
                        $result = mysqli_query($conn, $sql);
                        
                        while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo date('Y-m-d H:i', strtotime($row['date_time'])); ?></td>
                            <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                            <td><span style="color: #ef4444; font-weight: bold;">Stock Out</span></td>
                            <td><?php echo $row['quantity']; ?></td>
                            <td>RWF <?php echo number_format($row['unit_price'], 2); ?></td>
                            <td>RWF <?php echo number_format($row['total_price'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>