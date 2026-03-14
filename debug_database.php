<?php
// Debug database and search functionality
require_once 'config/database.php';

header('Content-Type: text/plain');

echo "=== DATABASE DEBUG ===\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "✅ Database connection successful\n\n";
    
    // Check products table
    $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Products in database: " . $result['count'] . "\n";
    
    if ($result['count'] > 0) {
        echo "\n=== SAMPLE PRODUCTS ===\n";
        $stmt = $conn->query("SELECT id, name, product_code, stock, sale_price FROM products LIMIT 5");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($products as $product) {
            echo sprintf("ID: %d | Name: %s | Code: %s | Stock: %d | Price: \$%.2f\n", 
                $product['id'], 
                $product['name'], 
                $product['product_code'], 
                $product['stock'],
                $product['sale_price']
            );
        }
    } else {
        echo "❌ No products found. You need to add sample products first.\n";
        echo "Visit: http://localhost/manzar-pos/add_sample_products.php\n";
    }
    
    echo "\n=== TESTING SEARCH QUERY ===\n";
    
    // Test search for 'keyboard'
    $searchTerm = 'keyboard';
    $stmt = $conn->prepare("SELECT id, name, product_code, stock, sale_price 
                           FROM products 
                           WHERE (name LIKE :search OR product_code LIKE :search) 
                           AND stock > 0 
                           ORDER BY name LIMIT 10");
    $searchParam = "%$searchTerm%";
    $stmt->bindParam(':search', $searchParam);
    $stmt->execute();
    $searchResults = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Search results for '$searchTerm': " . count($searchResults) . " found\n";
    foreach ($searchResults as $product) {
        echo "- " . $product['name'] . " (Code: " . $product['product_code'] . ")\n";
    }
    
    // Test empty search (should return recent products)
    echo "\n=== TESTING EMPTY SEARCH ===\n";
    $stmt = $conn->query("SELECT id, name, product_code, stock 
                         FROM products 
                         WHERE stock > 0 
                         ORDER BY id DESC LIMIT 10");
    $recentProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Recent products (empty search): " . count($recentProducts) . " found\n";
    foreach ($recentProducts as $product) {
        echo "- " . $product['name'] . " (Code: " . $product['product_code'] . ")\n";
    }
    
    echo "\n=== AJAX ENDPOINT TEST ===\n";
    
    // Simulate AJAX request
    $_POST['action'] = 'search_product';
    $_POST['search'] = 'keyboard';
    
    echo "Simulating AJAX request with action='search_product' and search='keyboard'\n";
    
    // This would be the same logic as in sale.php
    $search = $_POST['search'] ?? '';
    
    if (empty($search)) {
        $query = "SELECT id, name, product_code, sale_price, stock 
                 FROM products 
                 WHERE stock > 0 
                 ORDER BY id DESC LIMIT 10";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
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
    }
    
    echo "AJAX response would return " . count($products) . " products\n";
    echo "JSON response: " . json_encode(['success' => true, 'products' => $products]) . "\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
}
?>
