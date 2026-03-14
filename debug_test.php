<?php
// Debug script to test database connection and products
try {
    $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Database connection successful\n";
    
    // Check products table
    $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "📦 Products in database: " . $result['count'] . "\n";
    
    // Show sample products
    $stmt = $conn->query("SELECT id, name, product_code, sale_price, stock FROM products LIMIT 5");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($products)) {
        echo "❌ No products found. Adding sample products...\n";
        
        // Add sample products
        $sample_products = [
            ['Laptop Dell Core i5', 'LP001', 45000.00, 10],
            ['Mouse Wireless', 'MO001', 500.00, 50],
            ['Keyboard Mechanical', 'KB001', 2500.00, 25],
            ['Monitor 24 inch', 'MN001', 12000.00, 15],
            ['USB Flash Drive 32GB', 'USB001', 300.00, 100]
        ];
        
        foreach ($sample_products as $product) {
            $stmt = $conn->prepare("INSERT INTO products (name, product_code, sale_price, stock) VALUES (?, ?, ?, ?)");
            $stmt->execute($product);
            echo "✅ Added: " . $product[0] . "\n";
        }
    } else {
        echo "\n📋 Sample products:\n";
        foreach ($products as $product) {
            echo "ID: {$product['id']}, Name: {$product['name']}, Code: {$product['product_code']}, Price: {$product['sale_price']}, Stock: {$product['stock']}\n";
        }
    }
    
    // Test search functionality
    echo "\n🔍 Testing search functionality...\n";
    $search = 'laptop';
    $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock FROM products WHERE (name LIKE ? OR product_code LIKE ?) ORDER BY name ASC LIMIT 20");
    $searchParam = "%$search%";
    $stmt->bindParam(1, $searchParam);
    $stmt->bindParam(2, $searchParam);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Search results for '$search': " . count($results) . " items\n";
    foreach ($results as $product) {
        echo "- {$product['name']} ({$product['product_code']})\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
