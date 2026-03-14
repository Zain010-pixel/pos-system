<?php
// Test that edit page is clean
ob_start();
include 'views/products/edit.php';
$content = ob_get_clean();

$tests = [
    'Barcode Generation section' => strpos($content, 'Barcode Generation') === false,
    'Scanner buttons' => strpos($content, 'px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition') === false,
    'Barcode icons' => strpos($content, 'fas fa-barcode') === false,
    'Barcode generation functions' => strpos($content, 'generateProductBarcode') === false,
    'Scanner functions' => strpos($content, 'startBarcodeScanner') === false,
    'Barcode modal' => strpos($content, 'barcodeModal') === false,
    'Barcode field preserved' => strpos($content, 'name="barcode"') !== false,
    'Essential functions preserved' => strpos($content, 'showToast') !== false,
];

echo "<h2>Edit Page Cleanup Test Results:</h2>";
foreach ($tests as $test => $result) {
    $status = $result ? '✅' : '❌';
    echo "<p>$status $test</p>";
}

$allPassed = array_sum($tests) === count($tests);
if ($allPassed) {
    echo "<h3>✅ Edit page successfully cleaned!</h3>";
    echo "<p>All barcode generation elements removed while preserving essential functionality.</p>";
} else {
    echo "<h3>❌ Some elements still remain.</h>";
}

echo "<p><a href='products.php?action=create'>Test clean create page</a> | <a href='products.php?action=edit&id=1'>Test clean edit page</a></p>";
?>
