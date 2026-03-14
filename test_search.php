<?php
require_once 'config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "Database connection successful!\n";
    
    // Check if products table exists and has data
    $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total products: " . $result['count'] . "\n";
    
    if ($result['count'] > 0) {
        // Show sample products
        $stmt = $conn->query("SELECT id, name, product_code, stock FROM products LIMIT 5");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "\nSample products:\n";
        foreach ($products as $product) {
            echo "ID: {$product['id']}, Name: {$product['name']}, Code: {$product['product_code']}, Stock: {$product['stock']}\n";
        }
        
        // Test search functionality
        echo "\nTesting search for 'keyboard':\n";
        $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock 
                               FROM products 
                               WHERE (name LIKE :search OR product_code LIKE :search) 
                               AND stock > 0 
                               ORDER BY name LIMIT 10");
        $searchParam = "%keyboard%";
        $stmt->bindParam(':search', $searchParam);
        $stmt->execute();
        $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Found " . count($searchResults) . " products matching 'keyboard':\n";
        foreach ($searchResults as $product) {
            echo "- {$product['name']} ({$product['product_code']}) - Stock: {$product['stock']}\n";
        }
    } else {
        echo "No products found in database. You need to add some products first.\n";
    }
    
    // Check customers table
    $stmt = $conn->query("SELECT COUNT(*) as count FROM customers");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "\nTotal customers: " . $result['count'] . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
