<?php
// Simple test file for billing functionality
require_once 'includes/functions.php';

// Test helper functions
echo "Testing billing system...\n";

// Test database connection
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

if ($conn) {
    echo "✅ Database connection successful\n";
} else {
    echo "❌ Database connection failed\n";
}

// Test Product model
require_once 'models/Product.php';
$product = new Product();

// Test getting all products
$products = $product->getAll(1, 5);
if ($products && !empty($products['products'])) {
    echo "✅ Product retrieval working - Found " . count($products['products']) . " products\n";
    foreach ($products['products'] as $p) {
        echo "  - {$p['name']} ({$p['product_code']}) - Stock: {$p['stock']}\n";
    }
} else {
    echo "❌ Product retrieval failed\n";
}

// Test Product search
$searchResults = $product->search('test');
if ($searchResults) {
    echo "✅ Product search working\n";
} else {
    echo "⚠️ Product search returned no results (may be normal)\n";
}

// Test barcode lookup
$barcodeTest = $product->getByBarcode('TEST001');
if ($barcodeTest) {
    echo "✅ Barcode lookup working\n";
} else {
    echo "⚠️ Barcode lookup returned no result (may be normal)\n";
}

echo "\nBilling system test completed.\n";
?>
