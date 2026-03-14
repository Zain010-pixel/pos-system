<!DOCTYPE html>
<html>
<head>
    <title>Database Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f8fafc; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .status { padding: 15px; border-radius: 6px; margin: 15px 0; font-weight: bold; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #22c55e; }
        .error { background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; }
        .btn { background: #22c55e; color: white; padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; margin: 10px 5px; text-decoration: none; display: inline-block; }
        .btn:hover { background: #16a34a; }
        h1 { color: #1f2937; text-align: center; margin-bottom: 30px; }
        .section { margin: 20px 0; padding: 20px; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .section h3 { color: #1f2937; margin-top: 0; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🗄️ Database Test</h1>
        
        <?php
        try {
            require_once 'config/database.php';
            $db = new Database();
            $conn = $db->getConnection();
            
            if ($conn) {
                echo "<div class='status success'>✅ Database Connection: SUCCESS</div>";
                
                // Check if products table exists and has data
                $stmt = $conn->query("SELECT COUNT(*) as total FROM products");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo "<div class='section'>";
                echo "<h3>📦 Products Status</h3>";
                echo "<div class='status " . ($result['total'] > 0 ? 'success' : 'warning') . "'>";
                echo "Products Count: " . $result['total'];
                echo "</div>";
                
                if ($result['total'] > 0) {
                    // Show sample products
                    $stmt = $conn->query("SELECT id, name, product_code, barcode, sale_price, stock FROM products ORDER BY id LIMIT 5");
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    echo "<h4>Sample Products:</h4>";
                    foreach ($products as $product) {
                        $stockClass = $product['stock'] > 5 ? 'in-stock' : 'low-stock';
                        $stockText = $product['stock'] > 5 ? 'In Stock' : 'Low Stock';
                        
                        echo "<div style='background: #f8fafc; padding: 10px; margin: 5px 0; border: 1px solid #e2e8f0; border-radius: 4px;'>";
                        echo "<strong>ID:</strong> " . $product['id'] . "<br>";
                        echo "<strong>Name:</strong> " . htmlspecialchars($product['name']) . "<br>";
                        echo "<strong>Code:</strong> " . htmlspecialchars($product['product_code']) . "<br>";
                        echo "<strong>Barcode:</strong> " . htmlspecialchars($product['barcode'] ?? 'N/A') . "<br>";
                        echo "<strong>Price:</strong> $" . number_format($product['sale_price'], 2) . "<br>";
                        echo "<strong>Stock:</strong> " . $product['stock'];
                        echo "</div>";
                    }
                } else {
                    echo "<div class='status error'>⚠️ No products in database</div>";
                    echo "<h4>Please add sample products first</h4>";
                }
                
                echo "</div>";
            } else {
                echo "<div class='status error'>❌ Database Connection: FAILED</div>";
            }
            
        } catch (Exception $e) {
            echo "<div class='status error'>❌ Exception: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        ?>
        
        <div class='section'>
            <h3>🚀 Test Links</h3>
            <a href='populate_sample_data.php' class='btn'>📦 Add Sample Data</a>
            <a href='billing.php' class='btn'>🛒 Test Billing Page</a>
            <a href='products.php' class='btn'>📦 Manage Products</a>
        </div>
    </div>
</body>
</html>
