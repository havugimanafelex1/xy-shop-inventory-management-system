<?php
require_once 'config/db_connection.php';
requireLogin();

// Set default date range (today)
$start_date = date('Y-m-d');
$end_date = date('Y-m-d');

// Handle date filter
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $start_date = sanitizeInput($_POST['start_date']);
    $end_date = sanitizeInput($_POST['end_date']);
}

// Get daily stock in report
$sql = "SELECT DATE(date_time) as date, SUM(quantity) as total_quantity, 
               SUM(total_price) as total_value, COUNT(*) as transactions 
        FROM productIn 
        WHERE DATE(date_time) BETWEEN ? AND ? 
        GROUP BY DATE(date_time) 
        ORDER BY date DESC";
$stmt = executeQuery($conn, $sql, [$start_date, $end_date], 'ss');
$daily_stock_in = mysqli_stmt_get_result($stmt);

// Get daily stock out report
$sql = "SELECT DATE(date_time) as date, SUM(quantity) as total_quantity, 
               SUM(total_price) as total_value, COUNT(*) as transactions 
        FROM productOut 
        WHERE DATE(date_time) BETWEEN ? AND ? 
        GROUP BY DATE(date_time) 
        ORDER BY date DESC";
$stmt = executeQuery($conn, $sql, [$start_date, $end_date], 'ss');
$daily_stock_out = mysqli_stmt_get_result($stmt);

// Get total values
$sql = "SELECT SUM(total_price) as total FROM productIn WHERE DATE(date_time) BETWEEN ? AND ?";
$stmt = executeQuery($conn, $sql, [$start_date, $end_date], 'ss');
$total_stock_in_value = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?: 0;

$sql = "SELECT SUM(total_price) as total FROM productOut WHERE DATE(date_time) BETWEEN ? AND ?";
$stmt = executeQuery($conn, $sql, [$start_date, $end_date], 'ss');
$total_stock_out_value = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?: 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XYSHOP - Reports</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1 style="margin-bottom: 30px;">Stock Reports</h1>
        
        <!-- Date Filter -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Filter Reports by Date</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div style="display: flex; gap: 20px; margin-bottom: 20px;">
                        <div class="form-group" style="flex: 1;">
                            <label class="form-label" for="start_date">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo $start_date; ?>" required>
                        </div>
                        
                        <div class="form-group" style="flex: 1;">
                            <label class="form-label" for="end_date">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                   value="<?php echo $end_date; ?>" required>
                        </div>
                        
                        <div class="form-group" style="align-self: flex-end;">
                            <button type="submit" class="btn btn-primary">Generate Report</button>
                        </div>
                    </div>
                </form>
                
                <!-- Summary Stats -->
                <div class="stats-container" style="margin-top: 20px;">
                    <div class="stat-card">
                        <div class="stat-label">Total Stock In Value</div>
                        <div class="stat-value">RWF <?php echo number_format($total_stock_in_value, 2); ?></div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">Total Stock Out Value</div>
                        <div class="stat-value">RWF <?php echo number_format($total_stock_out_value, 2); ?></div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-label">Net Movement</div>
                        <div class="stat-value">RWF <?php echo number_format($total_stock_in_value - $total_stock_out_value, 2); ?></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Daily Stock In Report -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Daily Stock In Report (<?php echo $start_date; ?> to <?php echo $end_date; ?>)</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Total Quantity</th>
                                <th>Total Value</th>
                                <th>Transactions</th>
                                <th>Average Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($daily_stock_in)): ?>
                            <tr>
                                <td><?php echo $row['date']; ?></td>
                                <td><?php echo $row['total_quantity']; ?></td>
                                <td>RWF <?php echo number_format($row['total_value'], 2); ?></td>
                                <td><?php echo $row['transactions']; ?></td>
                                <td>RWF <?php echo number_format($row['total_value'] / max($row['transactions'], 1), 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if (mysqli_num_rows($daily_stock_in) == 0): ?>
                            <tr>
                                <td colspan="5" style="text-align: center;">No stock in records found for this period</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Daily Stock Out Report -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Daily Stock Out Report (<?php echo $start_date; ?> to <?php echo $end_date; ?>)</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Total Quantity</th>
                                <th>Total Value</th>
                                <th>Transactions</th>
                                <th>Average Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($daily_stock_out)): ?>
                            <tr>
                                <td><?php echo $row['date']; ?></td>
                                <td><?php echo $row['total_quantity']; ?></td>
                                <td>RWF <?php echo number_format($row['total_value'], 2); ?></td>
                                <td><?php echo $row['transactions']; ?></td>
                                <td>RWF <?php echo number_format($row['total_value'] / max($row['transactions'], 1), 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                            
                            <?php if (mysqli_num_rows($daily_stock_out) == 0): ?>
                            <tr>
                                <td colspan="5" style="text-align: center;">No stock out records found for this period</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Export Options -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Export Reports</h2>
            </div>
            <div class="card-body">
                <div style="display: flex; gap:对整个 15px;">
                    <a href="export_report.php?type=stock_in&start=<?php echo $start_date; ?>&end=<?php echo $end_date; ?>" 
                       class="btn btn-success">Export Stock In Report</a>
                    <a href="export_report.php?type=stock_out&start=<?php echo $start_date; ?>&end=<?php echo $end_date; ?>" 
                       class="btn btn-success">Export Stock Out Report</a>
                    <a href="export_report.php?type=summary&start=<?php echo $start_date; ?>&end=<?php echo $end_date; ?>" 
                       class="btn btn-primary">Export Summary Report</a>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>