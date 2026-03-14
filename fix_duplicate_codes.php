<?php
// Fix duplicate product codes
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "<h1>Fix Duplicate Product Codes</h1>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Find duplicate product codes
    $stmt = $conn->query("
        SELECT product_code, COUNT(*) as count 
        FROM products 
        GROUP BY product_code 
        HAVING COUNT(*) > 1
    ");
    
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($duplicates)) {
        echo "<p>✅ No duplicate product codes found.</p>";
    } else {
        echo "<p>Found " . count($duplicates) . " duplicate product codes. Fixing...</p>";
        
        foreach ($duplicates as $duplicate) {
            $productCode = $duplicate['product_code'];
            echo "<h3>Fixing duplicate: $productCode</h3>";
            
            // Get all products with this code
            $stmt = $conn->prepare("SELECT id, name, created_at FROM products WHERE product_code = ? ORDER BY created_at");
            $stmt->execute([$productCode]);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Keep the first one, update the rest
            $keepFirst = true;
            foreach ($products as $product) {
                if ($keepFirst) {
                    echo "<p>✅ Keeping product ID {$product['id']} - {$product['name']}</p>";
                    $keepFirst = false;
                } else {
                    // Generate new unique code
                    $newCode = $db->generateProductCode();
                    
                    // Update the product
                    $updateStmt = $conn->prepare("UPDATE products SET product_code = ? WHERE id = ?");
                    $result = $updateStmt->execute([$newCode, $product['id']]);
                    
                    if ($result) {
                        echo "<p>🔄 Updated product ID {$product['id']} - {$product['name']} to new code: $newCode</p>";
                    } else {
                        echo "<p>❌ Failed to update product ID {$product['id']}</p>";
                    }
                }
            }
        }
    }
    
    // Check for duplicate barcodes too
    echo "<h2>Checking Duplicate Barcodes</h2>";
    
    $stmt = $conn->query("
        SELECT barcode, COUNT(*) as count 
        FROM products 
        WHERE barcode IS NOT NULL AND barcode != ''
        GROUP BY barcode 
        HAVING COUNT(*) > 1
    ");
    
    $duplicateBarcodes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($duplicateBarcodes)) {
        echo "<p>✅ No duplicate barcodes found.</p>";
    } else {
        echo "<p>Found " . count($duplicateBarcodes) . " duplicate barcodes. Fixing...</p>";
        
        foreach ($duplicateBarcodes as $duplicate) {
            $barcode = $duplicate['barcode'];
            echo "<h3>Fixing duplicate barcode: $barcode</h3>";
            
            // Get all products with this barcode
            $stmt = $conn->prepare("SELECT id, name, created_at FROM products WHERE barcode = ? ORDER BY created_at");
            $stmt->execute([$barcode]);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Keep the first one, update the rest
            $keepFirst = true;
            foreach ($products as $product) {
                if ($keepFirst) {
                    echo "<p>✅ Keeping product ID {$product['id']} - {$product['name']}</p>";
                    $keepFirst = false;
                } else {
                    // Generate new unique barcode
                    require_once 'includes/barcode.php';
                    $barcodeGen = new BarcodeGenerator();
                    $newBarcode = $barcodeGen->generateUniqueBarcode();
                    
                    // Update the product
                    $updateStmt = $conn->prepare("UPDATE products SET barcode = ? WHERE id = ?");
                    $result = $updateStmt->execute([$newBarcode, $product['id']]);
                    
                    if ($result) {
                        echo "<p>🔄 Updated product ID {$product['id']} - {$product['name']} to new barcode: $newBarcode</p>";
                    } else {
                        echo "<p>❌ Failed to update product ID {$product['id']}</p>";
                    }
                }
            }
        }
    }
    
    echo "<h2>✅ Cleanup Complete!</h2>";
    echo "<p><a href='products.php?action=create'>Go to Product Creation Page</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>
