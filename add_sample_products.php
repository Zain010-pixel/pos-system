<?php
session_start();
require_once 'config/database.php';
require_once 'models/Product.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    $product = new Product();
    
    echo "<!DOCTYPE html>
<html>
<head>
    <title>Add Sample Products</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f8fafc; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .status { padding: 15px; border-radius: 6px; margin: 15px 0; font-weight: bold; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #22c55e; }
        .error { background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; }
        .warning { background: #fffbeb; color: #92400e; border: 1px solid #f59e0b; }
        .btn { background: #22c55e; color: white; padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; margin: 10px 5px; text-decoration: none; display: inline-block; }
        .btn:hover { background: #16a34a; }
        .btn.danger { background: #ef4444; }
        .btn.danger:hover { background: #dc2626; }
        h1 { color: #1f2937; text-align: center; }
        .product-list { margin: 20px 0; }
        .product-item { background: #f8fafc; padding: 15px; border-radius: 6px; margin: 10px 0; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>📦 Add Sample Products for Testing</h1>";
    
    // Check current product count
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products");
    $currentCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<div class='status " . ($currentCount > 0 ? 'success' : 'warning') . "'>";
    echo "Current Products in Database: $currentCount";
    echo "</div>";
    
    if ($currentCount > 0) {
        echo "<div class='status success'>✅ Products already exist! Ready for testing.</div>";
        echo "<div class='product-list'>";
        echo "<h3>📋 Current Products:</h3>";
        
        $stmt = $conn->query("SELECT id, name, product_code, barcode, sale_price, stock FROM products LIMIT 5");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($products as $product) {
            echo "<div class='product-item'>";
            echo "<strong>ID:</strong> " . $product['id'] . "<br>";
            echo "<strong>Name:</strong> " . htmlspecialchars($product['name']) . "<br>";
            echo "<strong>Code:</strong> " . htmlspecialchars($product['product_code']) . "<br>";
            echo "<strong>Barcode:</strong> " . htmlspecialchars($product['barcode'] ?? 'N/A') . "<br>";
            echo "<strong>Price:</strong> $" . number_format($product['sale_price'], 2) . "<br>";
            echo "<strong>Stock:</strong> " . $product['stock'];
            echo "</div>";
        }
        
        echo "</div>";
        echo "<div style='text-align: center; margin-top: 20px;'>";
        echo "<a href='billing.php' class='btn'>🛒 Go to Billing Page</a>";
        echo "</div>";
    } else {
        echo "<div class='status warning'>⚠️ No products found. Adding sample products...</div>";
        
        // Add sample products
        $sampleProducts = [
            [
                'name' => 'Laptop Computer',
                'category' => 'Computers',
                'cost_price' => 400.00,
                'sale_price' => 500.00,
                'stock' => 10,
                'low_stock_threshold' => 2,
                'supplier_id' => null,
                'barcode' => '1234567890123'
            ],
            [
                'name' => 'Wireless Mouse',
                'category' => 'Accessories',
                'cost_price' => 10.00,
                'sale_price' => 15.00,
                'stock' => 25,
                'low_stock_threshold' => 5,
                'supplier_id' => null,
                'barcode' => '9876543210987'
            ],
            [
                'name' => 'USB Keyboard',
                'category' => 'Accessories',
                'cost_price' => 20.00,
                'sale_price' => 30.00,
                'stock' => 15,
                'low_stock_threshold' => 3,
                'supplier_id' => null,
                'barcode' => '5555555555555'
            ],
            [
                'name' => 'Monitor 24 inch',
                'category' => 'Displays',
                'cost_price' => 150.00,
                'sale_price' => 200.00,
                'stock' => 8,
                'low_stock_threshold' => 2,
                'supplier_id' => null,
                'barcode' => '1112223334444'
            ],
            [
                'name' => 'Webcam HD',
                'category' => 'Accessories',
                'cost_price' => 25.00,
                'sale_price' => 35.00,
                'stock' => 12,
                'low_stock_threshold' => 3,
                'supplier_id' => null,
                'barcode' => '9998887776666'
            ]
        ];
        
        $addedCount = 0;
        foreach ($sampleProducts as $productData) {
            $result = $product->create($productData);
            if ($result['success']) {
                $addedCount++;
                echo "<div class='status success'>✅ Added: " . htmlspecialchars($productData['name']) . "</div>";
            } else {
                echo "<div class='status error'>❌ Failed to add: " . htmlspecialchars($productData['name']) . " - " . htmlspecialchars($result['message']) . "</div>";
            }
        }
        
        echo "<div class='status " . ($addedCount > 0 ? 'success' : 'error') . "'>";
        echo "Results: $addedCount/" . count($sampleProducts) . " products added successfully";
        echo "</div>";
        
        if ($addedCount > 0) {
            echo "<div class='product-list'>";
            echo "<h3>🎉 Sample Products Added Successfully!</h3>";
            echo "<p><strong>Now you can test the billing page:</strong></p>";
            echo "<ul>";
            echo "<li>✅ Product search should work</li>";
            echo "<li>✅ Barcode scanning should work</li>";
            echo "<li>✅ Add to cart should work</li>";
            echo "<li>✅ Complete sale should work</li>";
            echo "</ul>";
            echo "</div>";
            
            echo "<div style='text-align: center; margin-top: 20px;'>";
            echo "<a href='billing.php' class='btn'>🛒 Test Billing Page Now</a>";
            echo "<a href='products.php' class='btn'>📦 Manage Products</a>";
            echo "</div>";
        }
    }
    
    echo "</div></body></html>";

} catch (Exception $e) {
    echo "<div class='status error'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<div style='background: #f8fafc; padding: 15px; border-radius: 6px; margin: 10px 0; font-family: monospace;'>";
    echo "Error in file: " . htmlspecialchars($e->getFile()) . " on line: " . htmlspecialchars($e->getLine()) . "</div>";
}
?>
