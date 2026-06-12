<?php
require_once 'config/db_connection.php';
requireLogin();

$message = '';
$message_type = '';

// Handle product operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_product'])) {
        // Add new product
        $product_code = sanitizeInput($_POST['product_code']);
        $product_name = sanitizeInput($_POST['product_name']);
        $description = sanitizeInput($_POST['description']);
        $category = sanitizeInput($_POST['category']);
        
        // Validate required fields
        if (empty($product_code) || empty($product_name)) {
            $message = 'Product code and name are required!';
            $message_type = 'error';
        } else {
            $sql = "INSERT INTO product (product_code, product_name, description, category) VALUES (?, ?, ?, ?)";
            $stmt = executeQuery($conn, $sql, [$product_code, $product_name, $description, $category], 'ssss');
            
            if ($stmt) {
                $message = 'Product added successfully!';
                $message_type = 'success';
            } else {
                $message = 'Failed to add product. Product code might already exist.';
                $message_type = 'error';
            }
        }
    }
    
    if (isset($_POST['update_product'])) {
        // Update product
        $product_code = sanitizeInput($_POST['product_code']);
        $product_name = sanitizeInput($_POST['product_name']);
        $description = sanitizeInput($_POST['description']);
        $category = sanitizeInput($_POST['category']);
        
        // Validate required fields
        if (empty($product_code) || empty($product_name)) {
            $message = 'Product code and name are required!';
            $message_type = 'error';
        } else {
            $sql = "UPDATE product SET product_name = ?, description = ?, category = ? WHERE product_code = ?";
            $stmt = executeQuery($conn, $sql, [$product_name, $description, $category, $product_code], 'ssss');
            
            if ($stmt && mysqli_stmt_affected_rows($stmt) > 0) {
                $message = 'Product updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Failed to update product. Product might not exist.';
                $message_type = 'error';
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $product_code = sanitizeInput($_GET['delete']);
    
    // Check if product exists in stock transactions
    $check_sql = "SELECT COUNT(*) as count FROM productIn WHERE product_code = ? 
                  UNION ALL 
                  SELECT COUNT(*) as count FROM productOut WHERE product_code = ?";
    
    // First check if product has any stock transactions
    $check_stock_in = "SELECT COUNT(*) as count FROM productIn WHERE product_code = ?";
    $stmt1 = executeQuery($conn, $check_stock_in, [$product_code], 's');
    $result1 = mysqli_stmt_get_result($stmt1);
    $row1 = mysqli_fetch_assoc($result1);
    
    $check_stock_out = "SELECT COUNT(*) as count FROM productOut WHERE product_code = ?";
    $stmt2 = executeQuery($conn, $check_stock_out, [$product_code], 's');
    $result2 = mysqli_stmt_get_result($stmt2);
    $row2 = mysqli_fetch_assoc($result2);
    
    $total_transactions = ($row1['count'] ?? 0) + ($row2['count'] ?? 0);
    
    if ($total_transactions > 0) {
        $message = 'Cannot delete product. It has existing stock transactions.';
        $message_type = 'error';
    } else {
        $sql = "DELETE FROM product WHERE product_code = ?";
        $stmt = executeQuery($conn, $sql, [$product_code], 's');
        
        if ($stmt && mysqli_stmt_affected_rows($stmt) > 0) {
            $message = 'Product deleted successfully!';
            $message_type = 'success';
        } else {
            $message = 'Failed to delete product. Product might not exist.';
            $message_type = 'error';
        }
    }
}

// Fetch all products
$sql = "SELECT * FROM product ORDER BY product_name";
$products_result = mysqli_query($conn, $sql);

// Check for query error
if (!$products_result) {
    $message = 'Error fetching products: ' . mysqli_error($conn);
    $message_type = 'error';
    $products = [];
} else {
    $products = $products_result;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XYSHOP - Products</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .alert {
            padding: III 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
        }
        .btn-warning {
            background-color: #ffc107;
            color: black;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-sm {
            padding: 5px 10px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1 style="margin-bottom: 30px;">Products Management</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <!-- Add/Edit Product Form -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title"><?php echo isset($_GET['edit']) ? 'Edit Product' : 'Add New Product'; ?></h2>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?php
                    $edit_product = null;
                    if (isset($_GET['edit'])) {
                        $product_code = sanitizeInput($_GET['edit']);
                        $sql = "SELECT * FROM product WHERE product_code = ?";
                        $stmt = executeQuery($conn, $sql, [$product_code], 's');
                        $result = mysqli_stmt_get_result($stmt);
                        $edit_product = mysqli_fetch_assoc($result);
                        
                        if (!$edit_product) {
                            echo '<div class="alert alert-error">Product not found!</div>';
                        }
                    }
                    ?>
                    
                    <div class="form-group">
                        <label class="form-label" for="product_code">Product Code *</label>
                        <input type="text" class="form-control" id="product_code" name="product_code" 
                               value="<?php echo htmlspecialchars($edit_product['product_code'] ?? ''); ?>" 
                               <?php echo isset($edit_product) ? 'readonly' : 'required'; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="product_name">Product Name *</label>
                        <input type="text" class="form-control" id="product_name" name="product_name" 
                               value="<?php echo htmlspecialchars($edit_product['product_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="category">Category</label>
                        <select class="form-control" id="category" name="category">
                            <option value="">Select Category</option>
                            <option value="Shoes" <?php echo (isset($edit_product) && $edit_product['category'] == 'Shoes') ? 'selected' : ''; ?>>Shoes</option>
                            <option value="Clothes" <?php echo (isset($edit_product) && $edit_product['category'] == 'Clothes') ? 'selected' : ''; ?>>Clothes</option>
                            <option value="Accessories" <?php echo (isset($edit_product) && $edit_product['category'] == 'Accessories') ? 'selected' : ''; ?>>Accessories</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($edit_product['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <?php if (isset($edit_product)): ?>
                            <button type="submit" name="update_product" class="btn btn-warning">Update Product</button>
                            <a href="products.php" class="btn btn-primary">Cancel</a>
                        <?php else: ?>
                            <button type="submit" name="add_product" class="btn btn-primary">Add Product</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Products List -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Products List</h2>
            </div>
            <div class="card-body">
                <?php if (isset($products) && mysqli_num_rows($products) > 0): ?>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product Code</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Created Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($product = mysqli_fetch_assoc($products)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['product_code']); ?></td>
                                <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($product['category']); ?></td>
                                <td><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 50)) . (strlen($product['description'] ?? '') > 50 ? '...' : ''); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($product['created_at'])); ?></td>
                                <td>
                                    <a href="products.php?edit=<?php echo urlencode($product['product_code']); ?>" class="btn btn-sm btn-warning">Edit</a>
                                    <a href="products.php?delete=<?php echo urlencode($product['product_code']); ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete this product?\n\nNote: Products with existing stock transactions cannot be deleted.')">Delete</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <p>No products found. Add your first product using the form above.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // JavaScript for confirmation
        function confirmDelete(productName) {
            return confirm('Are you sure you want to delete "' + productName + '"?\n\nNote: Products with existing stock transactions cannot be deleted.');
        }
        
        // Add event listeners to delete buttons
        document.addEventListener('DOMContentLoaded', function() {
            var deleteButtons = document.querySelectorAll('.btn-danger');
            deleteButtons.forEach(function(button) {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to delete this product?\n\nNote: Products with existing stock transactions cannot be deleted.')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>