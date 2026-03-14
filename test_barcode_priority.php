<?php
// Test barcode priority system
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';
require_once 'models/Product.php';

echo "<h1>Barcode Priority Test</h1>";

try {
    $product = new Product();
    
    // Test 1: Create product with manual barcode
    echo "<h2>Test 1: Manual Barcode Input</h2>";
    $testData1 = [
        'barcode' => '98373892828', // Your test barcode
        'name' => 'Test Product with Manual Barcode',
        'category' => 'Test Category',
        'cost_price' => 10.00,
        'sale_price' => 15.00,
        'stock' => 5
    ];
    
    $result1 = $product->create($testData1);
    if ($result1['success']) {
        echo "<p>✅ Product created with manual barcode: {$result1['barcode']}</p>";
        echo "<p>Product Code: {$result1['product_code']}</p>";
        
        // Clean up
        $product->delete($result1['id']);
        echo "<p>🧹 Test product cleaned up</p>";
    } else {
        echo "<p>❌ Failed: {$result1['message']}</p>";
    }
    
    // Test 2: Create product without barcode (auto-generate)
    echo "<h2>Test 2: Auto-Generated Barcode</h2>";
    $testData2 = [
        'barcode' => '', // Empty barcode
        'name' => 'Test Product with Auto Barcode',
        'category' => 'Test Category',
        'cost_price' => 20.00,
        'sale_price' => 25.00,
        'stock' => 3
    ];
    
    $result2 = $product->create($testData2);
    if ($result2['success']) {
        echo "<p>✅ Product created with auto barcode: {$result2['barcode']}</p>";
        echo "<p>Product Code: {$result2['product_code']}</p>";
        
        // Clean up
        $product->delete($result2['id']);
        echo "<p>🧹 Test product cleaned up</p>";
    } else {
        echo "<p>❌ Failed: {$result2['message']}</p>";
    }
    
    // Test 3: Duplicate barcode test
    echo "<h2>Test 3: Duplicate Barcode Prevention</h2>";
    $testData3 = [
        'barcode' => '98373892828', // Same as Test 1
        'name' => 'Test Duplicate Barcode',
        'category' => 'Test Category',
        'cost_price' => 30.00,
        'sale_price' => 35.00,
        'stock' => 2
    ];
    
    // First create a product with this barcode
    $result3a = $product->create($testData3);
    if ($result3a['success']) {
        echo "<p>✅ First product created with barcode: {$result3a['barcode']}</p>";
        
        // Try to create another with same barcode
        $result3b = $product->create($testData3);
        if (!$result3b['success']) {
            echo "<p>✅ Duplicate correctly prevented: {$result3b['message']}</p>";
        } else {
            echo "<p>❌ Duplicate not prevented - this is a problem!</p>";
        }
        
        // Clean up
        $product->delete($result3a['id']);
        echo "<p>🧹 Test products cleaned up</p>";
    } else {
        echo "<p>❌ Failed to create first test product: {$result3a['message']}</p>";
    }
    
    echo "<h2>✅ All Tests Completed!</h2>";
    echo "<p><a href='products.php?action=create'>Go to Product Creation Page</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>
