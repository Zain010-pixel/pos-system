<?php
// Test barcode scanner functionality
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Barcode Scanner Test</h1>";

// Test the API endpoint
$testBarcode = 'TEST123456';

echo "<h2>Testing API Endpoint</h2>";
echo "<p>Testing barcode search with: $testBarcode</p>";

// Test the search_by_barcode endpoint
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://localhost/manzar-pos/products.php?action=search_by_barcode&barcode=" . urlencode($testBarcode));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p>HTTP Status: $httpCode</p>";
echo "<p>Response: " . htmlspecialchars($response) . "</p>";

if ($httpCode == 200) {
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        if ($data['success']) {
            echo "<p>✅ API endpoint working correctly</p>";
            echo "<p>✅ Product found: " . ($data['product']['name'] ?? 'N/A') . "</p>";
        } else {
            echo "<p>✅ API endpoint working correctly (product not found as expected)</p>";
        }
    } else {
        echo "<p>❌ Invalid JSON response</p>";
    }
} else {
    echo "<p>❌ HTTP error: $httpCode</p>";
}

echo "<h2>JavaScript Scanner Test</h2>";
echo "<p>To test the scanner functionality:</p>";
echo "<ol>";
echo "<li>Go to <a href='products.php?action=create'>Product Creation Page</a></li>";
echo "<li>Click on the barcode field (it should be auto-focused)</li>";
echo "<li>Type a barcode quickly (like typing with a scanner)</li>";
echo "<li>The system should detect the rapid input and check if the product exists</li>";
echo "</ol>";

echo "<h2>How Real Barcode Scanners Work:</h2>";
echo "<ul>";
echo "<li>USB scanners act like keyboard input</li>";
echo "<li>They type the barcode numbers very quickly</li>";
echo "<li>Usually followed by Enter key</li>";
echo "<li>Our JavaScript detects this rapid input pattern</li>";
echo "</ul>";

echo "<p><strong>Note:</strong> This implementation works with most USB barcode scanners that emulate keyboard input.</p>";
?>
