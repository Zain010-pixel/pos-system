<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

// Database connection
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Check Products</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="p-8">
    <h1 class="text-2xl font-bold mb-6">📦 Database Products Check</h1>
    
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Products in Database</h2>
        
        <?php
        try {
            // Check total products
            $stmt = $conn->query("SELECT COUNT(*) as total FROM products");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<p class='mb-4'><strong>Total Products:</strong> " . $result['total'] . "</p>";
            
            // Check products with stock
            $stmt = $conn->query("SELECT COUNT(*) as in_stock FROM products WHERE stock > 0");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<p class='mb-4'><strong>Products with Stock:</strong> " . $result['in_stock'] . "</p>";
            
            // Show first 5 products
            $stmt = $conn->query("SELECT id, name, product_code, sale_price, stock FROM products ORDER BY id DESC LIMIT 5");
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($products) > 0) {
                echo "<h3 class='text-lg font-semibold mb-3'>Sample Products:</h3>";
                echo "<table class='w-full border'>";
                echo "<tr><th class='border p-2'>ID</th><th class='border p-2'>Name</th><th class='border p-2'>Code</th><th class='border p-2'>Price</th><th class='border p-2'>Stock</th></tr>";
                
                foreach ($products as $product) {
                    echo "<tr>";
                    echo "<td class='border p-2'>" . $product['id'] . "</td>";
                    echo "<td class='border p-2'>" . htmlspecialchars($product['name']) . "</td>";
                    echo "<td class='border p-2'>" . $product['product_code'] . "</td>";
                    echo "<td class='border p-2'>₹" . $product['sale_price'] . "</td>";
                    echo "<td class='border p-2'>" . $product['stock'] . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } else {
                echo "<p class='text-red-600'>No products found in database!</p>";
            }
            
        } catch (Exception $e) {
            echo "<p class='text-red-600'>Database error: " . $e->getMessage() . "</p>";
        }
        ?>
        
        <div class="mt-6">
            <a href="add_sample_products.php" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Add Sample Products</a>
            <a href="sale.php" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600 ml-4">Go to Sale Page</a>
        </div>
    </div>
</body>
</html>
