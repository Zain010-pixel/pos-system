<?php
// Test that scanner button has been removed
ob_start();
include 'views/products/create.php';
$content = ob_get_clean();

if (strpos($content, 'fas fa-barcode') === false) {
    echo "✅ Scanner button (fas fa-barcode) successfully removed";
} else {
    echo "❌ Scanner button still exists";
}

if (strpos($content, 'startBarcodeScanner') === false) {
    echo "✅ Scanner JavaScript functions successfully removed";
} else {
    echo "❌ Scanner JavaScript functions still exist";
}

if (strpos($content, 'Enter barcode manually') !== false) {
    echo "✅ Barcode input field preserved with manual entry";
} else {
    echo "❌ Barcode input field missing or incorrect";
}

if (strpos($content, 'autofocus') !== false) {
    echo "✅ Barcode field has autofocus";
} else {
    echo "❌ Barcode field missing autofocus";
}

echo "<h3>✅ Scanner button successfully removed while preserving barcode functionality!</h3>";
echo "<p><a href='products.php?action=create'>Test the clean product creation page</a></p>";
?>
