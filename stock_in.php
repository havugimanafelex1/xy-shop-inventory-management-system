<?php
require_once 'config/db_connection.php';
requireLogin();

$message = '';
$message_type = '';

// Handle stock in
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_stock_in'])) {
    $product_code = sanitizeInput($_POST['product_code']);
    $quantity = (int)$_POST['quantity'];
    $unit_price = (float)$_POST['unit_price'];
    $supplier = sanitizeInput($_POST['supplier']);
    $notes = sanitizeInput($_POST['notes']);
    
    // Calculate total price
    $total_price = $quantity * $unit_price;
    
    // Insert stock in record
    $sql = "INSERT INTO productIn (product_code, quantity, unit_price, total_price, supplier, notes) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = executeQuery($conn, $sql, [$product_code, $quantity, $unit_price, $total_price, $supplier, $notes], 'siddss');
    
    if ($stmt) {
        $message = 'Stock added successfully!';
        $message_type = 'success';
    } else {
        $message = 'Failed to add stock. Please check product code.';
        $message_type = 'error';
    }
}

// Fetch products for dropdown
$sql = "SELECT product_code, product_name FROM product ORDER BY product_name";
$products = mysqli_query($conn, $sql);

// Fetch stock in records
$sql = "SELECT p.product_name, pi.* FROM productIn pi 
        JOIN product p ON pi.product_code = p.product_code 
        ORDER BY pi.date_time DESC";
$stock_in_records = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XYSHOP - Stock In</title>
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
        <h1 style="margin-bottom: 30px;">Stock In Management</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <!-- Stock In Form -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Add Stock In</h2>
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
                        <label class="form-label" for="supplier">Supplier</label>
                        <input type="text" class="form-control" id="supplier" name="supplier">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="notes">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="add_stock_in" class="btn btn-primary">Add Stock In</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Stock In Records -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Recent Stock In Records</h2>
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
                                <th>Supplier</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($stock_in_records, 0); // Reset pointer
                            while ($record = mysqli_fetch_assoc($stock_in_records)): 
                            ?>
                            <tr>
                                <td><?php echo date('Y-m-d H:i', strtotime($record['date_time'])); ?></td>
                                <td><?php echo htmlspecialchars($record['product_name']); ?></td>
                                <td><?php echo $record['quantity']; ?></td>
                                <td>RWF <?php echo number_format($record['unit_price'], 2); ?></td>
                                <td>RWF <?php echo number_format($record['total_price'], 2); ?></td>
                                <td><?php echo htmlspecialchars($record['supplier']); ?></td>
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