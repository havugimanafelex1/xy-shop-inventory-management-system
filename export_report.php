<?php
require_once 'config/db_connection.php';
requireLogin();

$type = sanitizeInput($_GET['type'] ?? 'summary');
$start_date = sanitizeInput($_GET['start'] ?? date('Y-m-d'));
$end_date = sanitizeInput($_GET['end'] ?? date('Y-m-d'));

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="xyshop_report_' . $type . '_' . $start_date . '_to_' . $end_date . '.csv"');

// Create output stream
$output = fopen('php://output', 'w');

switch ($type) {
    case 'stock_in':
        // Stock In Report
        fputcsv($output, ['Date', 'Product Code', 'Product Name', 'Quantity', 'Unit Price', 'Total Price', 'Supplier']);
        
        $sql = "SELECT pi.date_time, pi.product_code, p.product_name, pi.quantity, 
                       pi.unit_price, pi.total_price, pi.supplier 
                FROM productIn pi 
                JOIN product p ON pi.product_code = p.product_code 
                WHERE DATE(pi.date_time) BETWEEN ? AND ? 
                ORDER BY pi.date_time DESC";
        $stmt = executeQuery($conn, $sql, [$start_date, $end_date], 'ss');
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            fputcsv($output, [
                $row['date_time'],
                $row['product_code'],
                $row['product_name'],
                $row['quantity'],
                $row['unit_price'],
                $row['total_price'],
                $row['supplier']
            ]);
        }
        break;
        
    case 'stock_out':
        // Stock Out Report
        fputcsv($output, ['Date', 'Product Code', 'Product Name', 'Quantity', 'Unit Price', 'Total Price', 'Customer']);
        
        $sql = "SELECT po.date_time, po.product_code, p.product_name, po.quantity, 
                       po.unit_price, po.total_price, po.customer_name 
                FROM productOut po 
                JOIN product p ON po.product_code = p.product_code 
                WHERE DATE(po.date_time) BETWEEN ? AND ? 
                ORDER BY po.date_time DESC";
        $stmt = executeQuery($conn, $sql, [$start_date, $end_date], 'ss');
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            fputcsv($output, [
                $row['date_time'],
                $row['product_code'],
                $row['product_name'],
                $row['quantity'],
                $row['unit_price'],
                $row['total_price'],
                $row['customer_name']
            ]);
        }
        break;
        
    case 'summary':
        // Summary Report
        fputcsv($output, ['Report Type', 'Date Range', 'Value']);
        
        // Stock In Summary
        $sql = "SELECT SUM(total_price) as total FROM productIn WHERE DATE(date_time) BETWEEN ? AND ?";
        $stmt = executeQuery($conn, $sql, [$start_date, $end_date], 'ss');
        $stock_in_total = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?: 0;
        
        // Stock Out Summary
        $sql = "SELECT SUM(total_price) as total FROM productOut WHERE DATE(date_time) BETWEEN ? AND ?";
        $stmt = executeQuery($conn, $sql, [$start_date, $end_date], 'ss');
        $stock_out_total = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?: 0;
        
        fputcsv($output, ['Stock In Total', $start_date . ' to ' . $end_date, $stock_in_total]);
        fputcsv($output, ['Stock Out Total', $start_date . ' to ' . $end_date, $stock_out_total]);
        fputcsv($output, ['Net Movement', $start_date . ' to ' . $end_date, $stock_in_total - $stock_out_total]);
        break;
}

fclose($output);
exit();
?>