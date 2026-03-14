<?php
// Test that view page is clean and uses PKR
ob_start();
include 'views/products/view.php';
$content = ob_get_clean();

$tests = [
    'QR Code button removed' => strpos($content, 'Generate QR Code') === false,
    'QR Code modal removed' => strpos($content, 'qrModal') === false,
    'QR Code functions removed' => strpos($content, 'generateProductQR') === false,
    'QR Code library removed' => strpos($content, 'qrcodejs') === false,
    'Dollar signs removed' => strpos($content, '$') === false,
    'PKR currency added' => strpos($content, 'Rs.') !== false,
    'Restock button preserved' => strpos($content, 'Restock') !== false,
    'Edit button preserved' => strpos($content, 'Edit Product') !== false,
    'Product details preserved' => strpos($content, 'Product Details') !== false,
];

echo "<h2>View Page Cleanup Test Results:</h2>";
foreach ($tests as $test => $result) {
    $status = $result ? '✅' : '❌';
    echo "<p>$status $test</p>";
}

$allPassed = array_sum($tests) === count($tests);
if ($allPassed) {
    echo "<h3>✅ View page successfully updated!</h3>";
    echo "<p>QR Code generation removed and currency changed to PKR.</p>";
} else {
    echo "<h3>❌ Some issues remain.</h>";
}

echo "<p><a href='products.php?action=view&id=1'>Test the updated view page</a></p>";
?>
