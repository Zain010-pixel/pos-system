<?php
require_once 'config/database.php';
require_once 'models/Product.php';

echo "Testing Low Stock Report Calculations\n";
echo "====================================\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    $product = new Product();
    
    // Get low stock products
    $lowStockProducts = $product->getLowStockProducts(5);
    
    if (!empty($lowStockProducts)) {
        echo "Found " . count($lowStockProducts) . " low stock products\n\n";
        
        $totalLoss = 0;
        foreach ($lowStockProducts as $p) {
            $profitPerUnit = $p['sale_price'] - $p['cost_price'];
            $potentialLoss = $p['stock'] * $profitPerUnit;
            $totalLoss += $potentialLoss;
            
            echo "Product: {$p['name']}\n";
            echo "  Stock: {$p['stock']}\n";
            echo "  Cost Price: Rs. {$p['cost_price']}\n";
            echo "  Sale Price: Rs. {$p['sale_price']}\n";
            echo "  Profit per Unit: Rs. {$profitPerUnit}\n";
            echo "  Potential Loss: Rs. " . number_format($potentialLoss, 2) . "\n";
            echo "  --------------------------------\n";
        }
        
        echo "\nTotal Potential Loss: Rs. " . number_format($totalLoss, 2) . "\n";
        
    } else {
        echo "No low stock products found.\n";
        
        // Let's create some test data
        echo "\nCreating test data...\n";
        $stmt = $conn->prepare("UPDATE products SET low_stock_threshold = 10 WHERE stock <= 10");
        $stmt->execute();
        
        // Get updated low stock products
        $lowStockProducts = $product->getLowStockProducts(10);
        echo "Now found " . count($lowStockProducts) . " low stock products\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
