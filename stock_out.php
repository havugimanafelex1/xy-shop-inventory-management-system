<?php
require_once 'config/db_connection.php';
requireLogin();

$message = '';
$message_type = '';

// Handle stock out
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_stock_out'])) {
    $product_code = sanitizeInput($_POST['product_code']);
    $quantity = (int)$_POST['quantity'];
    $unit_price = (float)$_POST['unit_price'];
    $customer_name = sanitizeInput($_POST['customer_name']);
    $notes = sanitizeInput($_POST['notes']);
    
    // Calculate total price
    $total_price = $quantity * $unit_price;
    
    // Insert stock out record
    $sql = "INSERT INTO productOut (product_code, quantity, unit_price, total_price, customer_name, notes) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = executeQuery($conn, $sql, [$product_code, $quantity, $unit_price, $total_price, $customer_name, $notes], 'siddss');
    
    if ($stmt) {
        $message = 'Stock out recorded successfully!';
        $message_type = 'success';
    } else {
        $message = 'Failed to record stock out. Please check product code.';
        $message_type = 'error';
    }
}

// Fetch products for dropdown
$sql = "SELECT product_code, product_name FROM product ORDER BY product_name";
$products = mysqli_query($conn, $sql);

// Fetch stock out records
$sql = "SELECT p.product_name, po.* FROM productOut po 
        JOIN product p ON po.product_code = p.product_code 
        ORDER BY po.date_time DESC";
$stock_out_records = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XYSHOP - Stock Out</title>
    <link rel="stylesheet" href="css/style.css">
    <script>
        function calculateTotal() {
            var quantity = document.getElementById('quantity').value;
            var unitPrice = document.getElementById('unit_price').value;
            
            if (quantity && unitPrice) {
                var total = quantity * unitPrice;
                document.getElementById('total_price').value = total.toFixed(2);
            }
        }
    </script>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1 style="margin-bottom: 30px;">Stock Out Management</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <!-- Stock Out Form -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Record Stock Out</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label" for="product_code">Product *</label>
                        <select class="form-control" id="product_code" name="product_code" required>
                            <option value="">Select Product</option>
                            <?php while ($product = mysqli_fetch_assoc($products)): ?>
                            <option value="<?php echo $product['product_code']; ?>">
                                <?php echo htmlspecialchars($product['product_code'] . ' - ' . $product['product_name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="quantity">Quantity *</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" 
                               min="1" required oninput="calculateTotal()">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="unit_price">Unit Price (RWF) *</label>
                        <input type="number" class="form-control" id="unit_price" name="unit_price" 
                               step="0.01" min="0" required oninput="calculateTotal()">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="total_price">Total Price (RWF)</label>
                        <input type="text" class="form-control" id="total_price" name="total_price" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="customer_name">Customer Name</label>
                        <input type="text" class="form-control" id="customer_name" name="customer_name">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="notes">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="add_stock_out" class="btn btn-primary">Record Stock Out</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Stock Out Records -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Recent Stock Out Records</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total Price</th>
                                <th>Customer</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($stock_out_records, 0); // Reset pointer
                            while ($record = mysqli_fetch_assoc($stock_out_records)): 
                            ?>
                            <tr>
                                <td><?php echo date('Y-m-d H:i', strtotime($record['date_time'])); ?></td>
                                <td><?php echo htmlspecialchars($record['product_name']); ?></td>
                                <td><?php echo $record['quantity']; ?></td>
                                <td>RWF <?php echo number_format($record['unit_price'], 2); ?></td>
                                <td>RWF <?php echo number_format($record['total_price'], 2); ?></td>
                                <td><?php echo htmlspecialchars($record['customer_name']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>