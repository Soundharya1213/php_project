<?php
// seller_dashboard.php
require_once 'config.php';

// For demo, simulate seller login
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 4; // Demo seller
}

require_user_type('seller');
$user = get_curren_user();

// Handle product upload
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $product_name = clean_input($_POST['product_name']);
    $description = clean_input($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock_quantity']);
    $category = clean_input($_POST['category']);
    
    // Handle image upload
    $image_url = '';
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
        $upload_dir = 'uploads/products/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
        $new_filename = uniqid() . '.' . $file_extension;
        $target_file = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_file)) {
            $image_url = $target_file;
        }
    }
    
    $sql = "INSERT INTO products (seller_id, product_name, description, price, stock_quantity, category, image_url) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issdiis", $_SESSION['user_id'], $product_name, $description, $price, $stock, $category, $image_url);
    
    if ($stmt->execute()) {
        $message = '<div class="alert success">✅ Product added successfully!</div>';
    } else {
        $message = '<div class="alert error">❌ Error adding product</div>';
    }
}

// Handle product deletion
if (isset($_GET['delete'])) {
    $product_id = intval($_GET['delete']);
    $sql = "DELETE FROM products WHERE product_id = ? AND seller_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $product_id, $_SESSION['user_id']);
    $stmt->execute();
    header('Location: seller_dashboard.php');
    exit;
}

// Get seller's products
$sql = "SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$products = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seller Dashboard - Auto Parts Tracker</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 15px; margin-bottom: 20px; }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .header p { opacity: 0.9; font-size: 14px; }
        .nav { background: white; padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .nav a { margin-right: 20px; color: #667eea; text-decoration: none; font-weight: 600; }
        .nav a:hover { text-decoration: underline; }
        .content { display: grid; grid-template-columns: 1fr 2fr; gap: 20px; }
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .card h2 { margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #555; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
        .form-group textarea { min-height: 80px; resize: vertical; }
        .btn { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn:hover { transform: translateY(-2px); transition: 0.2s; }
        .btn-danger { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .btn-small { padding: 8px 16px; font-size: 12px; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 15px; }
        .alert.success { background: #d4edda; color: #155724; }
        .alert.error { background: #f8d7da; color: #721c24; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; }
        .product-card { border: 1px solid #e0e0e0; border-radius: 10px; padding: 15px; background: white; }
        .product-card img { width: 100%; height: 150px; object-fit: cover; border-radius: 8px; margin-bottom: 10px; background: #f0f0f0; }
        .product-card h3 { font-size: 16px; margin-bottom: 8px; color: #333; }
        .product-card .price { font-size: 20px; font-weight: bold; color: #667eea; margin: 10px 0; }
        .product-card .stock { font-size: 12px; color: #666; margin-bottom: 10px; }
        .product-card .actions { display: flex; gap: 10px; }
        .stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #667eea; }
        .stat-card .label { font-size: 14px; color: #666; margin-top: 5px; }
        @media (max-width: 768px) { .content { grid-template-columns: 1fr; } .stats { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🛒 Seller Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($user['username']); ?>! Manage your products and inventory</p>
        </div>

        <div class="nav">
            <a href="index.php">🏠 Home</a>
            <a href="seller_dashboard.php">📦 My Products</a>
            <a href="logout.php">🚪 Logout</a>
        </div>

        <?php
        $total_products = $products->num_rows;
        $products->data_seek(0);
        $total_stock = 0;
        $total_value = 0;
        while ($p = $products->fetch_assoc()) {
            $total_stock += $p['stock_quantity'];
            $total_value += $p['price'] * $p['stock_quantity'];
        }
        $products->data_seek(0);
        ?>

        <div class="stats">
            <div class="stat-card">
                <div class="number"><?php echo $total_products; ?></div>
                <div class="label">Total Products</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $total_stock; ?></div>
                <div class="label">Total Stock Items</div>
            </div>
            <div class="stat-card">
                <div class="number">₹<?php echo number_format($total_value, 0); ?></div>
                <div class="label">Inventory Value</div>
            </div>
        </div>

        <div class="content">
            <div class="card">
                <h2>➕ Add New Product</h2>
                <?php echo $message; ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Product Name *</label>
                        <input type="text" name="product_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category" required>
                            <option value="">Select Category</option>
                            <option value="Engine Parts">Engine Parts</option>
                            <option value="Brakes">Brakes</option>
                            <option value="Suspension">Suspension</option>
                            <option value="Electrical">Electrical</option>
                            <option value="Oils">Oils & Fluids</option>
                            <option value="Filters">Filters</option>
                            <option value="Body Parts">Body Parts</option>
                            <option value="Tires">Tires & Wheels</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Price (₹) *</label>
                        <input type="number" name="price" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Stock Quantity *</label>
                        <input type="number" name="stock_quantity" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Product Image</label>
                        <input type="file" name="product_image" accept="image/*">
                    </div>
                    
                    <button type="submit" name="add_product" class="btn">Add Product</button>
                </form>
            </div>

            <div>
                <div class="card">
                    <h2>📦 Your Products</h2>
                    <?php if ($products->num_rows > 0): ?>
                        <div class="product-grid">
                            <?php while ($product = $products->fetch_assoc()): ?>
                                <div class="product-card">
                                    <?php if ($product['image_url']): ?>
                                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                                    <?php else: ?>
                                        <img src="https://via.placeholder.com/250x150?text=No+Image" alt="No image">
                                    <?php endif; ?>
                                    
                                    <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                    <div style="font-size: 12px; color: #666; margin-bottom: 5px;">
                                        <?php echo htmlspecialchars($product['category']); ?>
                                    </div>
                                    <div class="price">₹<?php echo number_format($product['price'], 2); ?></div>
                                    <div class="stock">
                                        Stock: <strong><?php echo $product['stock_quantity']; ?></strong> units
                                    </div>
                                    <div style="font-size: 12px; color: #999; margin-bottom: 10px;">
                                        Added: <?php echo date('d M Y', strtotime($product['created_at'])); ?>
                                    </div>
                                    <div class="actions">
                                        <a href="?delete=<?php echo $product['product_id']; ?>" 
                                           class="btn btn-danger btn-small" 
                                           onclick="return confirm('Delete this product?')">Delete</a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: #999; padding: 40px 0;">
                            No products yet. Add your first product using the form!
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
