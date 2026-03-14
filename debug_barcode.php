<?php
// Debug barcode generation
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Barcode Generation Debug</h1>";

try {
    require_once 'includes/barcode.php';
    
    $barcodeGen = new BarcodeGenerator();
    
    // Test 1: Simple barcode generation
    echo "<h2>Test 1: Simple Barcode</h2>";
    $testText = 'TEST123';
    $filename = 'debug_barcode.png';
    
    echo "<p>Attempting to generate barcode for: $testText</p>";
    
    $result = $barcodeGen->generateBarcode($testText, $filename);
    
    if ($result) {
        echo "<p>✅ Barcode generated successfully!</p>";
        if (file_exists('assets/images/barcodes/' . $filename)) {
            echo "<p>✅ File exists: assets/images/barcodes/$filename</p>";
            echo "<img src='assets/images/barcodes/$filename' alt='Debug Barcode'>";
        } else {
            echo "<p>❌ File not found: assets/images/barcodes/$filename</p>";
        }
    } else {
        echo "<p>❌ Failed to generate barcode</p>";
    }
    
    // Test 2: Your specific barcode
    echo "<h2>Test 2: Your Barcode (98373892828)</h2>";
    $yourBarcode = '98373892828';
    $filename2 = 'your_barcode.png';
    
    echo "<p>Attempting to generate barcode for: $yourBarcode</p>";
    
    $result2 = $barcodeGen->generateBarcode($yourBarcode, $filename2);
    
    if ($result2) {
        echo "<p>✅ Your barcode generated successfully!</p>";
        if (file_exists('assets/images/barcodes/' . $filename2)) {
            echo "<p>✅ File exists: assets/images/barcodes/$filename2</p>";
            echo "<img src='assets/images/barcodes/$filename2' alt='Your Barcode'>";
        } else {
            echo "<p>❌ File not found: assets/images/barcodes/$filename2</p>";
        }
    } else {
        echo "<p>❌ Failed to generate your barcode</p>";
    }
    
    echo "<h2>GD Library Check</h2>";
    if (extension_loaded('gd')) {
        echo "<p>✅ GD extension is loaded</p>";
        $gd_info = gd_info();
        echo "<p>GD Version: " . $gd_info['GD Version'] . "</p>";
        echo "<p>PNG Support: " . (imagetypes() & IMG_PNG ? 'Yes' : 'No') . "</p>";
    } else {
        echo "<p>❌ GD extension is NOT loaded</p>";
    }
    
    echo "<h2>Directory Permissions</h2>";
    $barcodeDir = 'assets/images/barcodes/';
    if (is_dir($barcodeDir)) {
        echo "<p>✅ Directory exists: $barcodeDir</p>";
        if (is_writable($barcodeDir)) {
            echo "<p>✅ Directory is writable</p>";
        } else {
            echo "<p>❌ Directory is NOT writable</p>";
        }
    } else {
        echo "<p>❌ Directory does NOT exist: $barcodeDir</p>";
    }
    
    echo "<h2>✅ Debug Complete!</h2>";
    echo "<p><a href='products.php?action=create'>Go to Product Creation Page</a></p>";
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Stack trace: " . $e->getTraceAsString() . "</p>";
}
?>
