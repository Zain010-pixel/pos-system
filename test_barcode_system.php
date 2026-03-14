<?php
// Test script for barcode system
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/barcode.php';

echo "<h1>Barcode System Test</h1>";

// Test 1: Barcode Generator Class
echo "<h2>Test 1: Barcode Generator Class</h2>";
$barcodeGen = new BarcodeGenerator();

// Test unique barcode generation
$uniqueBarcode = $barcodeGen->generateUniqueBarcode();
echo "<p>Generated unique barcode: <strong>$uniqueBarcode</strong></p>";

// Test barcode validation
$testBarcodes = ['BR123456', 'BC789012', 'INVALID@BARCODE', 'TOOLONGBARCODE12345678901234567890'];
foreach ($testBarcodes as $testBarcode) {
    $isValid = $barcodeGen->validateBarcode($testBarcode);
    $status = $isValid ? '✅ Valid' : '❌ Invalid';
    echo "<p>Barcode '$testBarcode': $status</p>";
}

// Test 2: Barcode Image Generation
echo "<h2>Test 2: Barcode Image Generation</h2>";
$testText = 'TEST123';
$filename = 'test_barcode.png';

$imageResult = $barcodeGen->generateBarcode($testText, $filename);
if ($imageResult) {
    echo "<p>✅ Barcode image generated successfully: $filename</p>";
    if (file_exists("assets/images/barcodes/$filename")) {
        echo "<p>✅ Image file exists at assets/images/barcodes/$filename</p>";
        echo "<img src='assets/images/barcodes/$filename' alt='Test Barcode'>";
    } else {
        echo "<p>❌ Image file not found</p>";
    }
} else {
    echo "<p>❌ Failed to generate barcode image</p>";
}

// Test 3: Data URL Generation
echo "<h2>Test 3: Data URL Generation</h2>";
$dataUrl = $barcodeGen->getBarcodeDataURL($testText);
if ($dataUrl) {
    echo "<p>✅ Data URL generated successfully</p>";
    echo "<img src='$dataUrl' alt='Data URL Barcode'>";
} else {
    echo "<p>❌ Failed to generate data URL</p>";
}

// Test 4: Database Integration
echo "<h2>Test 4: Database Integration</h2>";
require_once 'config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if barcode column exists
    $stmt = $conn->query("DESCRIBE products");
    $hasBarcodeColumn = false;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['Field'] === 'barcode') {
            $hasBarcodeColumn = true;
            break;
        }
    }
    
    if ($hasBarcodeColumn) {
        echo "<p>✅ Barcode column exists in products table</p>";
    } else {
        echo "<p>❌ Barcode column missing in products table</p>";
    }
    
    // Test product creation with barcode
    require_once 'models/Product.php';
    $product = new Product();
    
    $testProductData = [
        'barcode' => 'TEST' . time(),
        'name' => 'Test Barcode Product',
        'category' => 'Test Category',
        'cost_price' => 10.00,
        'sale_price' => 15.00,
        'stock' => 5,
        'low_stock_threshold' => 2
    ];
    
    $createResult = $product->create($testProductData);
    if ($createResult['success']) {
        echo "<p>✅ Product created with barcode: {$createResult['barcode']}</p>";
        
        // Clean up - delete test product
        $deleteResult = $product->delete($createResult['id']);
        if ($deleteResult['success']) {
            echo "<p>✅ Test product cleaned up</p>";
        }
    } else {
        echo "<p>❌ Failed to create test product: {$createResult['message']}</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Database test failed: " . $e->getMessage() . "</p>";
}

echo "<h2>Test Summary</h2>";
echo "<p>All barcode system tests completed. Check the results above.</p>";
echo "<p><a href='products.php?action=create'>Go to Product Creation Page</a></p>";
?>
