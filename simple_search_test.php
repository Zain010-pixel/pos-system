<?php
// Simple database test
try {
    // Try direct database connection first
    $host = 'localhost';
    $dbname = 'manzar_pos';
    $username = 'root';
    $password = '';
    
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<!DOCTYPE html>
<html>
<head>
    <title>Simple Product Search Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f8fafc; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .status { padding: 15px; border-radius: 6px; margin: 10px 0; font-weight: bold; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #22c55e; }
        .error { background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; }
        .warning { background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; }
        .info { background: #eff6ff; color: #1e40af; border: 1px solid #3b82f6; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-weight: bold; }
        h1 { color: #1f2937; text-align: center; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔍 Product Search Test</h1>";
    
    // Test 1: Database Connection
    echo "<div class='status success'>✅ Database Connection: SUCCESS</div>";
    
    // Test 2: Check if products table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'products'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        echo "<div class='status success'>✅ Products Table: EXISTS</div>";
    } else {
        echo "<div class='status error'>❌ Products Table: MISSING</div>";
        echo "<div class='info'>Creating sample products table...</div>";
        
        // Create products table
        $conn->exec("CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            product_code VARCHAR(100) NOT NULL,
            sale_price DECIMAL(10,2) NOT NULL,
            stock INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Insert sample products
        $sampleProducts = [
            ['Laptop Pro 15"', 'LP001', 45000.00, 10],
            ['Wireless Mouse', 'WM001', 750.00, 25],
            ['Mechanical Keyboard', 'KB001', 2500.00, 15],
            ['USB-C Hub', 'HB001', 1200.00, 20],
            ['Monitor 24"', 'MN001', 8500.00, 8]
        ];
        
        foreach ($sampleProducts as $product) {
            $stmt = $conn->prepare("INSERT INTO products (name, product_code, sale_price, stock) VALUES (?, ?, ?, ?)");
            $stmt->execute($product);
        }
        
        echo "<div class='status success'>✅ Sample products created</div>";
    }
    
    // Test 3: Count products
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products WHERE stock > 0");
    $productCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<div class='status " . ($productCount > 0 ? 'success' : 'warning') . "'>";
    echo $productCount > 0 ? "✅ Products with stock: $productCount items" : "⚠️ No products with stock";
    echo "</div>";
    
    // Test 4: Show sample products
    if ($productCount > 0) {
        $stmt = $conn->query("SELECT id, name, product_code, sale_price, stock FROM products WHERE stock > 0 ORDER BY id DESC LIMIT 5");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>📦 Recent Products:</h3>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>Code</th><th>Price</th><th>Stock</th></tr>";
        
        foreach ($products as $product) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($product['id']) . "</td>";
            echo "<td>" . htmlspecialchars($product['name']) . "</td>";
            echo "<td>" . htmlspecialchars($product['product_code']) . "</td>";
            echo "<td>₹" . number_format($product['sale_price'], 2) . "</td>";
            echo "<td>" . $product['stock'] . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
    echo "<div class='info'>";
    echo "<strong>🔧 Next Steps:</strong><br>";
    echo "1. If you see products above, the database is working<br>";
    echo "2. Now test the actual sale page: <a href='sale.php' target='_blank'>Open Sale Page</a><br>";
    echo "3. Click on the product search field and type to test<br>";
    echo "4. Check browser console (F12) for debug messages<br>";
    echo "</div>";
    
    echo "</div></body></html>";
    
} catch (Exception $e) {
    echo "<div class='status error'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<div class='info'><strong>Solution:</strong> Check if XAMPP is running and database 'manzar_pos' exists</div>";
}
?>
