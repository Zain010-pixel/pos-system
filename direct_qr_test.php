<?php
// Direct QR Code Test
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== Direct QR Code Test ===\n";

require_once 'includes/qrcode.php';

try {
    echo "Creating QRCode object...\n";
    $qr = new QRCode();
    
    echo "Calling png() method...\n";
    $result = $qr->png('Hello World', 'direct_test.png', 4, 2);
    
    echo "Result: " . ($result ? 'SUCCESS' : 'FAILED') . "\n";
    
    if (file_exists('direct_test.png')) {
        echo "File created: direct_test.png\n";
        echo "File size: " . filesize('direct_test.png') . " bytes\n";
    } else {
        echo "File NOT created\n";
    }
    
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
} catch (Error $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "=== Test Complete ===\n";
?>
