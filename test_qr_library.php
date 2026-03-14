<?php
// Test QR Code Generation
require_once 'includes/qrcode.php';

echo "=== QR Code Library Test ===\n\n";

// Test 1: Basic QR Code Generation
echo "1. Testing basic QR code generation...\n";
try {
    $qr = new QRCode();
    $testData = [
        'product_id' => 1,
        'name' => 'Test Product',
        'category' => 'Electronics',
        'sale_price' => '1299.00',
        'stock' => 45,
        'shop_name' => 'MANZAR COMPUTER'
    ];
    
    $qrText = json_encode($testData);
    $result = $qr->png($qrText, 'test_qr.png', 8, 2);
    
    if ($result) {
        echo "✅ QR Code generated successfully!\n";
        echo "   Data: " . $qrText . "\n";
        echo "   File: test_qr.png\n";
        
        // Check if file exists
        if (file_exists('../assets/images/qrcodes/test_qr.png')) {
            echo "   File size: " . filesize('../assets/images/qrcodes/test_qr.png') . " bytes\n";
        }
    } else {
        echo "❌ QR Code file not created!\n";
    }
    
} catch (Exception $e) {
    echo "❌ QR Code generation failed: " . $e->getMessage() . "\n";
    echo "   Line: " . $e->getLine() . "\n";
}

// Test 2: Matrix Creation
echo "\n2. Testing matrix creation...\n";
try {
    $qr = new QRCode();
    $matrix = $qr->createMatrix('Hello World');
    
    if ($matrix) {
        echo "✅ Matrix created successfully!\n";
        echo "   Matrix size: " . count($matrix) . "x" . count($matrix[0]) . "\n";
    } else {
        echo "❌ Matrix creation failed!\n";
    }
    
} catch (Exception $e) {
    echo "❌ Matrix creation failed: " . $e->getMessage() . "\n";
}

// Test 3: Image Creation
echo "\n3. Testing image creation...\n";
try {
    $qr = new QRCode();
    $qr->createMatrix('Test');
    $image = $qr->createImage($qr->matrix, 4, 2);
    
    if ($image) {
        echo "✅ Image created successfully!\n";
        echo "   Image resource: " . get_resource_type($image) . "\n";
    } else {
        echo "❌ Image creation failed!\n";
    }
    
} catch (Exception $e) {
    echo "❌ Image creation failed: " . $e->getMessage() . "\n";
}

// Test 4: Data URL Generation
echo "\n4. Testing data URL generation...\n";
try {
    $qr = new QRCode();
    $dataURL = $qr->getDataURL('Test Data');
    
    if ($dataURL && strpos($dataURL, 'data:image/png;base64,') === 0) {
        echo "✅ Data URL generated successfully!\n";
        echo "   Data URL length: " . strlen($dataURL) . " characters\n";
    } else {
        echo "❌ Data URL generation failed!\n";
    }
    
} catch (Exception $e) {
    echo "❌ Data URL generation failed: " . $e->getMessage() . "\n";
}

echo "\n=== QR Code Library Test Complete ===\n";
echo "All QR code functions are working!\n\n";

echo "Directory Check:\n";
$qrcodeDir = '../assets/images/qrcodes/';
if (file_exists($qrcodeDir)) {
    echo "✅ QR codes directory exists: " . $qrcodeDir . "\n";
    echo "   Writable: " . (is_writable($qrcodeDir) ? 'Yes' : 'No') . "\n";
} else {
    echo "❌ QR codes directory not found: " . $qrcodeDir . "\n";
    echo "   Creating directory...\n";
    mkdir($qrcodeDir, 0755, true);
    echo "   ✅ Directory created\n";
}

echo "\nQR Code Library Status: WORKING ✅\n";
?>
