<?php
// Test search functionality
require_once 'config/database.php';

// Test product search
echo "<h2>Testing Product Search</h2>";
try {
    $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $search = "laptop"; // Test search term
    $query = "SELECT id, name, product_code, sale_price, stock 
              FROM products 
              WHERE (name LIKE :search OR product_code LIKE :search) 
              AND stock > 0 
              ORDER BY name LIMIT 10";
    $stmt = $conn->prepare($query);
    $searchParam = "%$search%";
    $stmt->bindParam(':search', $searchParam);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Found " . count($products) . " products:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Code</th><th>Price</th><th>Stock</th></tr>";
    
    foreach ($products as $product) {
        echo "<tr>";
        echo "<td>{$product['id']}</td>";
        echo "<td>{$product['name']}</td>";
        echo "<td>{$product['product_code']}</td>";
        echo "<td>₹{$product['sale_price']}</td>";
        echo "<td>{$product['stock']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Product search error: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// Test customer search
echo "<h2>Testing Customer Search</h2>";
try {
    $search = "john"; // Test search term
    $query = "SELECT id, name, phone FROM customers 
              WHERE name LIKE :search OR phone LIKE :search 
              ORDER BY name LIMIT 10";
    $stmt = $conn->prepare($query);
    $searchParam = "%$search%";
    $stmt->bindParam(':search', $searchParam);
    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Found " . count($customers) . " customers:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Phone</th></tr>";
    
    foreach ($customers as $customer) {
        echo "<tr>";
        echo "<td>{$customer['id']}</td>";
        echo "<td>{$customer['name']}</td>";
        echo "<td>{$customer['phone']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Customer search error: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// Test AJAX endpoints
echo "<h2>Testing AJAX Endpoints</h2>";

// Test search_product endpoint
echo "<h3>Product Search Endpoint:</h3>";
$post_data = http_build_query(['action' => 'search_product', 'search' => 'laptop']);
$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $post_data
    ]
]);

$response = file_get_contents('http://localhost/manzar-pos/sale.php', false, $context);
echo "<pre>" . htmlspecialchars($response) . "</pre>";

echo "<h3>Customer Search Endpoint:</h3>";
$post_data = http_build_query(['action' => 'get_customers', 'search' => 'john']);
$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $post_data
    ]
]);

$response = file_get_contents('http://localhost/manzar-pos/sale.php', false, $context);
echo "<pre>" . htmlspecialchars($response) . "</pre>";

echo "<hr>";
echo "<h2>Database Connection Status</h2>";
if ($conn) {
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Check if tables exist
    $tables = ['products', 'customers'];
    foreach ($tables as $table) {
        $stmt = $conn->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✅ Table '$table' exists</p>";
            
            // Count records
            $count = $conn->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            echo "<p style='color: blue;'>📊 Table '$table' has $count records</p>";
        } else {
            echo "<p style='color: red;'>❌ Table '$table' does not exist</p>";
        }
    }
} else {
    echo "<p style='color: red;'>❌ Database connection failed</p>";
}
?>
