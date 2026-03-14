<?php
// Simple connection test
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔧 DEBUGGING CONNECTION ISSUES</h2>";

try {
    // Test database connection
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    if ($conn) {
        echo "<div style='color: green; font-weight: bold;'>✅ Database Connection: SUCCESS</div>";
        
        // Test if products table exists and has data
        $stmt = $conn->query("SELECT COUNT(*) as total FROM products");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<div style='color: blue; font-weight: bold;'>📦 Products Count: " . $result['total'] . "</div>";
        
        if ($result['total'] > 0) {
            // Show sample products
            $stmt = $conn->query("SELECT id, name, product_code, barcode, sale_price, stock FROM products LIMIT 3");
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h3>Sample Products:</h3>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Name</th><th>Code</th><th>Barcode</th><th>Price</th><th>Stock</th></tr>";
            
            foreach ($products as $product) {
                echo "<tr>";
                echo "<td>" . $product['id'] . "</td>";
                echo "<td>" . htmlspecialchars($product['name']) . "</td>";
                echo "<td>" . htmlspecialchars($product['product_code']) . "</td>";
                echo "<td>" . htmlspecialchars($product['barcode'] ?? 'N/A') . "</td>";
                echo "<td>$" . number_format($product['sale_price'], 2) . "</td>";
                echo "<td>" . $product['stock'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            echo "<div style='color: green; font-weight: bold; margin: 10px 0;'>✅ Products exist in database!</div>";
        } else {
            echo "<div style='color: orange; font-weight: bold;'>⚠️ No products in database</div>";
            echo "<div style='color: blue; margin: 10px 0;'>";
            echo "<a href='add_sample_products.php' style='background: #22c55e; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>📦 Add Sample Products</a>";
            echo "</div>";
        }
    } else {
        echo "<div style='color: red; font-weight: bold;'>❌ Database Connection: FAILED</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; font-weight: bold;'>❌ Exception: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<div style='background: #f8fafc; padding: 10px; margin: 10px 0; border: 1px solid #e2e8f0;'>";
    echo "File: " . htmlspecialchars($e->getFile()) . "<br>";
    echo "Line: " . htmlspecialchars($e->getLine()) . "<br>";
    echo "Trace: " . htmlspecialchars($e->getTraceAsString()) . "</div>";
}

// Test session
echo "<h3>🔍 Session Test:</h3>";
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "<div style='color: green; font-weight: bold;'>✅ Session: ACTIVE</div>";
    echo "<div>Session ID: " . session_id() . "</div>";
} else {
    echo "<div style='color: red; font-weight: bold;'>❌ Session: INACTIVE</div>";
}

// Test if required files exist
echo "<h3>📁 File Check:</h3>";
$requiredFiles = [
    'config/database.php',
    'models/Product.php', 
    'controllers/BillingController.php',
    'views/billing/index.php'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "<div style='color: green;'>✅ $file</div>";
    } else {
        echo "<div style='color: red;'>❌ $file - MISSING</div>";
    }
}

echo "<hr>";
echo "<h3>🧪 Testing URLs:</h3>";
echo "<div style='background: #f8fafc; padding: 15px; border-radius: 5px;'>";
echo "<a href='billing.php' target='_blank' style='background: #3b82f6; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;'>🛒 Test Billing Page</a>";
echo "<a href='test_product_search.php' target='_blank' style='background: #22c55e; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;'>🔍 Test Search</a>";
echo "<a href='add_sample_products.php' target='_blank' style='background: #f59e0b; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;'>📦 Add Products</a>";
echo "</div>";
?>
