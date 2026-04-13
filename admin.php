<?php
// Start session and check if admin
session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "emarket";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function findColumn(array $columns, array $candidates) {
    foreach ($candidates as $candidate) {
        if (in_array($candidate, $columns, true)) {
            return $candidate;
        }
    }
    return null;
}

// Detect products columns
$productColumns = [];
$productColsResult = $conn->query("SHOW COLUMNS FROM products");
if ($productColsResult) {
    $productCols = [];
    while ($row = $productColsResult->fetch_assoc()) {
        $productCols[] = $row['Field'];
    }
    $productColumns['name'] = findColumn($productCols, ['name', 'product_name', 'title', 'product', 'product_title']);
    $productColumns['price'] = findColumn($productCols, ['price', 'product_price', 'amount', 'product_amount']);
    $productColumns['stock'] = findColumn($productCols, ['stock_quantity', 'stock', 'product_stock', 'quantity']);
    $productColumns['image'] = findColumn($productCols, ['image_url', 'image', 'product_image', 'image_path']);
    $productColumns['created'] = findColumn($productCols, ['created_at', 'created', 'date_added', 'added_at', 'timestamp']);
} else {
    $productColumns = ['name' => 'name', 'price' => 'price', 'stock' => 'stock_quantity', 'image' => 'image_url', 'created' => 'created_at'];
}

$productOrderBy = $productColumns['created'] ? "ORDER BY {$productColumns['created']} DESC" : "ORDER BY id DESC";

// Detect orders columns
$orderColumns = [];
$orderColsResult = $conn->query("SHOW COLUMNS FROM orders");
if ($orderColsResult) {
    $orderCols = [];
    while ($row = $orderColsResult->fetch_assoc()) {
        $orderCols[] = $row['Field'];
    }
    $orderColumns['created'] = findColumn($orderCols, ['created_at', 'order_date', 'created', 'date_created']);
    $orderColumns['summary'] = findColumn($orderCols, ['products_summary', 'product_summary', 'items', 'order_items', 'products', 'product_list']);
} else {
    $orderColumns = ['created' => 'created_at', 'summary' => 'products_summary'];
}

$productDisplayName = $productColumns['name'] ?? 'name';
$productDisplayPrice = $productColumns['price'] ?? 'price';
$productDisplayStock = $productColumns['stock'] ?? 'stock_quantity';
$productDisplayImage = $productColumns['image'] ?? 'image_url';
$productDisplayCreated = $productColumns['created'] ?? 'created_at';
$orderDisplaySummary = $orderColumns['summary'] ?? 'products_summary';
$orderDisplayCreated = $orderColumns['created'] ?? 'created_at';

// Handle product addition
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_product'])) {
    $name = $conn->real_escape_string($_POST['product_name']);
    $price = $_POST['product_price'];
    $stock = $_POST['product_stock'];
    $image = $conn->real_escape_string($_POST['product_image']);

    if ($productColumns['name'] && $productColumns['price'] && $productColumns['stock'] && $productColumns['image']) {
        $sql = "INSERT INTO products ({$productColumns['name']}, {$productColumns['price']}, {$productColumns['stock']}, {$productColumns['image']}) 
                VALUES ('$name', $price, $stock, '$image')";
        
        if ($conn->query($sql) === TRUE) {
            $success_msg = "Product added successfully!";
        } else {
            $error_msg = "Error adding product: " . $conn->error;
        }
    } else {
        $error_msg = "Product table columns are not configured correctly. Please update the products table to include name, price, stock and image columns.";
    }
}

// Get all products
$products = $conn->query("SELECT * FROM products $productOrderBy");

// Get all orders
$orderBy = $orderColumns['created'] ? "ORDER BY o.{$orderColumns['created']} DESC" : "ORDER BY o.id DESC";
$orders = $conn->query("SELECT o.*, u.first_name, u.last_name, u.email 
                        FROM orders o 
                        JOIN users u ON o.user_id = u.id 
                        $orderBy");

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - E-Market</title>
    <link rel="stylesheet" href="file.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: #eef5ff;
        }
        .admin-header {
            background: #1e6fff;
            color: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 22px;
            box-shadow: 0 15px 30px rgba(30, 111, 255, 0.18);
        }
        .section {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 12px 25px rgba(15, 64, 135, 0.08);
            margin-bottom: 22px;
        }
        .section h3 {
            color: #1e6fff;
            margin-bottom: 15px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #1a3f85;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #cddbf0;
            border-radius: 8px;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #3b73ff;
            box-shadow: 0 0 10px rgba(59, 115, 255, 0.18);
        }
        .btn {
            background: #1e6fff;
            color: white;
            padding: 10px 22px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #154eb9;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e3eaf7;
        }
        th {
            background: #f3f7ff;
            font-weight: 600;
            color: #1a3f85;
        }
        .success {
            background: #e7f0ff;
            color: #0f4a9c;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 10px;
            border: 1px solid #b9d2ff;
        }
        .error {
            background: #fff0f2;
            color: #9b1e38;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 10px;
            border: 1px solid #f5c2cc;
        }
    </style>
</head>
<body>
    <section id="header">
        <a href="index.php"><img src="icons/234183792-removebg-preview.png" class="logo" alt="" style="width: 90px; height: auto;"></a>
        <div>
            <ul id="navbar">
                <li><a href="index.php">Home</a></li>
                <li><a href="admin.php">Admin</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </section>

    <div class="admin-container">
        <div class="admin-header">
            <h2>Admin Dashboard</h2>
            <p>Welcome, <?php echo $_SESSION['first_name'] . ' ' . $_SESSION['last_name']; ?>!</p>
        </div>

        <?php if (isset($success_msg)): ?>
            <div class="success"><?php echo $success_msg; ?></div>
        <?php endif; ?>

        <?php if (isset($error_msg)): ?>
            <div class="error"><?php echo $error_msg; ?></div>
        <?php endif; ?>

        <div class="section">
            <h3>Add New Product</h3>
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 10px;">
                    <div class="form-group">
                        <label>Product Name:</label>
                        <input type="text" name="product_name" required>
                    </div>
                    <div class="form-group">
                        <label>Price (Ksh):</label>
                        <input type="number" name="product_price" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label>Stock Quantity:</label>
                        <input type="number" name="product_stock" required>
                    </div>
                    <div class="form-group">
                        <label>Image URL:</label>
                        <input type="text" name="product_image" required>
                    </div>
                </div>
                <button type="submit" name="add_product" class="btn">Add Product</button>
            </form>
        </div>

        <div class="section">
            <h3>Current Products</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Image</th>
                        <th>Added</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($products): ?>
                        <?php while ($product = $products->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $product['id']; ?></td>
                            <td><?php echo htmlspecialchars($product[$productDisplayName] ?? ''); ?></td>
                            <td>Ksh <?php echo number_format($product[$productDisplayPrice] ?? 0, 2); ?></td>
                            <td><?php echo htmlspecialchars($product[$productDisplayStock] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($product[$productDisplayImage] ?? ''); ?></td>
                            <td><?php echo date('M j, Y', strtotime($product[$productDisplayCreated] ?? 'now')); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h3>Recent Orders</h3>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Products</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders): ?>
                        <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($order['email']); ?></td>
                            <td><?php echo htmlspecialchars($order[$orderDisplaySummary] ?? 'N/A'); ?></td>
                            <td>Ksh <?php echo number_format($order['total_amount'] ?? 0, 2); ?></td>
                            <td><?php echo htmlspecialchars($order['status'] ?? ''); ?></td>
                            <td><?php echo date('M j, Y', strtotime($order[$orderDisplayCreated] ?? 'now')); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
