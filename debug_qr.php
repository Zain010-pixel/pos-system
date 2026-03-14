<?php
// Debug QR Code Generation
echo "=== QR Code Debug Test ===\n";

// Check GD functions
echo "GD Extension: " . (extension_loaded('gd') ? 'Loaded' : 'Not Loaded') . "\n";
echo "imagecreatetruecolor: " . (function_exists('imagecreatetruecolor') ? 'Available' : 'Not Available') . "\n";
echo "imagecolorallocate: " . (function_exists('imagecolorallocate') ? 'Available' : 'Not Available') . "\n";
echo "imagefilledrectangle: " . (function_exists('imagefilledrectangle') ? 'Available' : 'Not Available') . "\n";
echo "imagepng: " . (function_exists('imagepng') ? 'Available' : 'Not Available') . "\n";

// Test basic image creation
echo "\nTesting basic image creation...\n";
try {
    $image = imagecreatetruecolor(100, 100);
    if ($image) {
        echo "✅ Image created: " . get_resource_type($image) . "\n";
        
        $black = imagecolorallocate($image, 0, 0, 0);
        $white = imagecolorallocate($image, 255, 255, 255);
        
        echo "✅ Colors allocated\n";
        
        imagefill($image, 0, 0, $white);
        imagefilledrectangle($image, 10, 10, 50, 50, $black);
        
        echo "✅ Rectangle drawn\n";
        
        // Try to save
        $result = imagepng($image, 'debug_test.png');
        if ($result) {
            echo "✅ Image saved as debug_test.png\n";
        } else {
            echo "❌ Failed to save image\n";
        }
        
        imagedestroy($image);
        echo "✅ Image destroyed\n";
        
    } else {
        echo "❌ Failed to create image\n";
    }
} catch (Exception $e) {
    echo "❌ Exception: " . $e->getMessage() . "\n";
}

echo "\n=== Debug Test Complete ===\n";
?>
