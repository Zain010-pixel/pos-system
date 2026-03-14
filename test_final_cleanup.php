<?php
// Final test to confirm all scanner buttons are removed
ob_start();
include 'views/products/create.php';
$content = ob_get_clean();

$tests = [
    'Scanner button class' => strpos($content, 'px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition') === false,
    'Barcode icon' => strpos($content, 'fas fa-barcode') === false,
    'Scanner functions' => strpos($content, 'startBarcodeScanner') === false,
    'Product name field clean' => strpos($content, 'class="w-full px-3 py-2 border border-gray-300"') !== false,
    'Barcode field preserved' => strpos($content, 'name="barcode"') !== false,
];

echo "<h2>Final Cleanup Test Results:</h2>";
foreach ($tests as $test => $result) {
    $status = $result ? '✅' : '❌';
    echo "<p>$status $test</p>";
}

$allPassed = array_sum($tests) === count($tests);
if ($allPassed) {
    echo "<h3>✅ All scanner buttons successfully removed!</h3>";
    echo "<p>The product creation page is now completely clean.</p>";
} else {
    echo "<h3>❌ Some scanner elements still remain.</h3>";
}

echo "<p><a href='products.php?action=create'>Test the clean product creation page</a></p>";
?>
