<?php
session_start();
require_once 'config/database.php';

// Test database connection and products
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<!DOCTYPE html>
<html>
<head>
    <title>Product Search Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f8fafc; }
        .test-container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .status { padding: 15px; border-radius: 6px; margin: 10px 0; font-weight: bold; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #22c55e; }
        .error { background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; }
        .warning { background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; }
        .info { background: #eff6ff; color: #1e40af; border: 1px solid #3b82f6; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-weight: bold; }
        .btn { background: #3b82f6; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; margin: 10px 5px; }
        .btn:hover { background: #2563eb; }
        h1 { color: #1f2937; text-align: center; }
        .code { background: #f8fafc; padding: 10px; border-radius: 4px; font-family: monospace; margin: 10px 0; }
    </style>
</head>
<body>
    <div class='test-container'>
        <h1>🔍 Product Search & Database Test</h1>
        
        <div class='status info'>
            🔧 Testing database connection and product availability...
        </div>";

    // Test 1: Database Connection
    if ($conn) {
        echo "<div class='status success'>✅ Database Connection: SUCCESS</div>";
    } else {
        echo "<div class='status error'>❌ Database Connection: FAILED</div>";
        exit;
    }

    // Test 2: Check if products table exists
    $stmt = $conn->query("SHOW TABLES LIKE 'products'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        echo "<div class='status success'>✅ Products Table: EXISTS</div>";
    } else {
        echo "<div class='status error'>❌ Products Table: MISSING</div>";
        exit;
    }

    // Test 3: Count products
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products");
    $productCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<div class='status " . ($productCount > 0 ? 'success' : 'warning') . "'>";
    echo $productCount > 0 ? "✅ Products Found: $productCount items" : "⚠️ No Products in Database";
    echo "</div>";

    // Test 4: Show sample products
    if ($productCount > 0) {
        $stmt = $conn->query("SELECT id, name, product_code, barcode, sale_price, stock FROM products LIMIT 5");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>📦 Sample Products:</h3>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Name</th><th>Code</th><th>Barcode</th><th>Price</th><th>Stock</th></tr>";
        
        foreach ($products as $product) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($product['id']) . "</td>";
            echo "<td>" . htmlspecialchars($product['name']) . "</td>";
            echo "<td>" . htmlspecialchars($product['product_code']) . "</td>";
            echo "<td>" . htmlspecialchars($product['barcode'] ?? 'N/A') . "</td>";
            echo "<td>$" . number_format($product['sale_price'], 2) . "</td>";
            echo "<td>" . $product['stock'] . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }

    // Test 5: Test search functionality
    echo "<h3>🔍 Testing Search Function:</h3>";
    
    require_once 'models/Product.php';
    $productModel = new Product();
    
    // Test search with common terms
    $testQueries = ['laptop', 'computer', 'mouse', 'keyboard'];
    
    foreach ($testQueries as $query) {
        $results = $productModel->search($query);
        echo "<div class='status " . (count($results) > 0 ? 'success' : 'warning') . "'>";
        echo "Search '$query': " . count($results) . " results found";
        echo "</div>";
        
        if (count($results) > 0) {
            echo "<div class='code'>";
            echo "First result: " . htmlspecialchars($results[0]['name']) . " (ID: " . $results[0]['id'] . ")";
            echo "</div>";
        }
    }

    // Test 6: Test barcode functionality
    echo "<h3>📱 Testing Barcode Function:</h3>";
    
    // Test with sample barcode
    $testBarcode = 'TEST001';
    $barcodeResult = $productModel->getByBarcode($testBarcode);
    
    if ($barcodeResult) {
        echo "<div class='status success'>✅ Barcode Search: WORKING</div>";
    } else {
        echo "<div class='status warning'>⚠️ Barcode Search: No product found for test barcode (this is normal)</div>";
    }

    // Test 7: Check required fields
    echo "<h3>🔧 Database Schema Check:</h3>";
    
    $stmt = $conn->query("DESCRIBE products");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $requiredFields = ['id', 'name', 'product_code', 'sale_price', 'stock'];
    $missingFields = [];
    
    foreach ($requiredFields as $field) {
        $found = false;
        foreach ($columns as $column) {
            if ($column['Field'] === $field) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            $missingFields[] = $field;
        }
    }
    
    if (empty($missingFields)) {
        echo "<div class='status success'>✅ Required Fields: ALL PRESENT</div>";
    } else {
        echo "<div class='status error'>❌ Missing Fields: " . implode(', ', $missingFields) . "</div>";
    }

    echo "<div class='status info'>";
    echo "<strong>🔧 Debugging Information:</strong><br>";
    echo "• If products exist but search doesn't work, check the search query<br>";
    echo "• If barcode doesn't work, check barcode field in database<br>";
    echo "• Make sure products have stock > 0 for search to work<br>";
    echo "• Check browser console for JavaScript errors<br>";
    echo "</div>";

    echo "<div style='text-align: center; margin-top: 30px;'>";
    echo "<button class='btn' onclick='window.open(\"billing.php\", \"_blank\")'>🛒 Open Billing Page</button>";
    echo "<button class='btn' onclick='window.open(\"products.php\", \"_blank\")'>📦 Manage Products</button>";
    echo "</div>";

    echo "</div></body></html>";

} catch (Exception $e) {
    echo "<div class='status error'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<div class='code'>Error in file: " . htmlspecialchars($e->getFile()) . " on line: " . htmlspecialchars($e->getLine()) . "</div>";
}
?>
