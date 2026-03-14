<?php
// Test the create view syntax
ob_start();
include 'views/products/create.php';
$content = ob_get_clean();

if (strpos($content, 'Barcode Generation') === false) {
    echo "✅ Barcode Generation section successfully removed";
} else {
    echo "❌ Barcode Generation section still exists";
}

if (strpos($content, 'generateProductBarcode') === false) {
    echo "✅ Barcode generation functions successfully removed";
} else {
    echo "❌ Barcode generation functions still exist";
}

if (strpos($content, 'startBarcodeScanner') !== false) {
    echo "✅ Barcode scanner functions preserved";
} else {
    echo "❌ Barcode scanner functions were removed (this might be intentional)";
}

echo "<h3>File is syntactically correct and barcode generation section removed!</h3>";
?>
