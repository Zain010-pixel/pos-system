<?php
require_once 'config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get a sample product
    $stmt = $conn->prepare("SELECT id FROM products LIMIT 1");
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        $productId = $product['id'];
        
        // Add some test stock logs
        $logs = [
            ['type' => 'restock', 'quantity' => 50],
            ['type' => 'sale', 'quantity' => 5],
            ['type' => 'restock', 'quantity' => 20],
            ['type' => 'sale', 'quantity' => 3],
            ['type' => 'restock', 'quantity' => 10]
        ];
        
        foreach ($logs as $log) {
            $stmt = $conn->prepare("INSERT INTO stock_logs (product_id, type, quantity) VALUES (?, ?, ?)");
            $stmt->execute([$productId, $log['type'], $log['quantity']]);
        }
        
        echo "Added " . count($logs) . " test stock logs for product ID: $productId\n";
        
        // Verify the logs were added
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM stock_logs WHERE product_id = ?");
        $stmt->execute([$productId]);
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "Total stock logs for this product: $count\n";
        
    } else {
        echo "No products found. Please create a product first.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
