<?php
// Test the AJAX endpoint in sale.php
echo "Testing sale.php AJAX endpoint...\n";

// Test data to send
$postData = http_build_query([
    'action' => 'search_product',
    'search' => 'keyboard'
]);

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $postData
    ]
]);

// Make request to sale.php
$response = file_get_contents('http://localhost/manzar-pos/sale.php', false, $context);

echo "Response from sale.php:\n";
echo $response . "\n";

// Also test empty search
$postData2 = http_build_query([
    'action' => 'search_product',
    'search' => ''
]);

$context2 = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $postData2
    ]
]);

echo "\nTesting empty search...\n";
$response2 = file_get_contents('http://localhost/manzar-pos/sale.php', false, $context2);
echo $response2 . "\n";
?>
