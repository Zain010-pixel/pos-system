<?php
// Simple QR Code Test
require_once 'includes/qrcode.php';

echo "Testing QR Code Generation...\n";

try {
    $qr = new QRCode();
    $testData = "Test Product Data";
    
    echo "Creating QR code for: " . $testData . "\n";
    
    // Test matrix creation
    $result = $qr->createMatrix($testData);
    
    if ($result) {
        echo "✅ Matrix created successfully\n";
        
        // Test image creation
        $image = $qr->createImage($qr->matrix, 8, 2);
        
        if ($image) {
            echo "✅ Image created successfully\n";
            
            // Test saving
            $saveResult = $qr->saveImage($image, 'simple_test.png');
            
            if ($saveResult) {
                echo "✅ QR code saved to assets/images/qrcodes/simple_test.png\n";
                echo "File exists: " . (file_exists('assets/images/qrcodes/simple_test.png') ? 'Yes' : 'No') . "\n";
                echo "File size: " . filesize('assets/images/qrcodes/simple_test.png') . " bytes\n";
            } else {
                echo "❌ Failed to save QR code\n";
            }
        } else {
            echo "❌ Failed to create image\n";
        }
    } else {
        echo "❌ Failed to create matrix\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\nQR Code test complete.\n";
?>
