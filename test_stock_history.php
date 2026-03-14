<?php
require_once 'config/database.php';
require_once 'models/Product.php';

echo "Testing Stock History Functionality\n";
echo "===================================\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "✓ Database connection successful\n";
    
    // Check if stock_logs table exists
    $stmt = $conn->prepare("SHOW TABLES LIKE 'stock_logs'");
    $stmt->execute();
    $tableExists = $stmt->fetch();
    
    if ($tableExists) {
        echo "✓ stock_logs table exists\n";
        
        // Check table structure
        $stmt = $conn->prepare("DESCRIBE stock_logs");
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Table structure:\n";
        foreach ($columns as $col) {
            echo "  - {$col['Field']} ({$col['Type']})\n";
        }
        
        // Check if there's any data
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM stock_logs");
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "✓ Stock logs count: $count\n";
        
        // Test Product model
        $product = new Product();
        echo "✓ Product model instantiated\n";
        
        // Get a sample product
        $stmt = $conn->prepare("SELECT id, name FROM products LIMIT 1");
        $stmt->execute();
        $sampleProduct = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($sampleProduct) {
            echo "✓ Sample product found: {$sampleProduct['name']} (ID: {$sampleProduct['id']})\n";
            
            // Test getStockLogs method
            $logs = $product->getStockLogs($sampleProduct['id']);
            echo "✓ getStockLogs method executed\n";
            echo "  - Logs found: " . count($logs) . "\n";
            
            if (!empty($logs)) {
                echo "  - Sample log:\n";
                print_r($logs[0]);
            }
        } else {
            echo "⚠ No products found in database\n";
        }
        
    } else {
        echo "✗ stock_logs table does not exist\n";
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

echo "\nTest completed.\n";
?>
