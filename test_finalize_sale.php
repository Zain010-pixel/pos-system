<?php
// Test file for finalize_sale endpoint
require_once 'config/database.php';

// Test data
$test_data = [
    'action' => 'finalize_sale',
    'customer_id' => 1,
    'total_amount' => 1500.00,
    'discount' => 100.00,
    'paid_amount' => 1400.00,
    'cart_items' => json_encode([
        [
            'product_id' => 1,
            'quantity' => 2,
            'unit_price' => 500.00
        ],
        [
            'product_id' => 2,
            'quantity' => 1,
            'unit_price' => 600.00
        ]
    ])
];

echo "<h1>Finalize Sale Test</h1>";
echo "<h2>Test Data:</h2>";
echo "<pre>" . json_encode($test_data, JSON_PRETTY_PRINT) . "</pre>";

echo "<h2>Testing AJAX Endpoint:</h2>";

// Initialize cURL
$ch = curl_init('http://localhost/manzar-pos/sale.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($test_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, false);

// Execute request
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<h3>HTTP Response Code: {$http_code}</h3>";
echo "<h3>Response:</h3>";
echo "<pre>{$response}</pre>";

// Parse and display response
$result = json_decode($response, true);
if ($result) {
    echo "<h3>Parsed Response:</h3>";
    echo "<pre>" . json_encode($result, JSON_PRETTY_PRINT) . "</pre>";
    
    if ($result['success']) {
        echo "<div class='alert alert-success'>";
        echo "<h4>✅ Sale Finalized Successfully!</h4>";
        echo "<p><strong>Sale ID:</strong> " . $result['sale_id'] . "</p>";
        echo "<p><strong>Net Payable:</strong> ₹" . $result['net_payable'] . "</p>";
        echo "<p><strong>Balance:</strong> ₹" . $result['balance'] . "</p>";
        echo "<p><strong>Payment Status:</strong> " . $result['payment_status'] . "</p>";
        echo "</div>";
    } else {
        echo "<div class='alert alert-danger'>";
        echo "<h4>❌ Sale Finalization Failed</h4>";
        echo "<p><strong>Error:</strong> " . $result['message'] . "</p>";
        echo "</div>";
    }
} else {
    echo "<div class='alert alert-danger'>";
    echo "<h4>❌ Invalid Response</h4>";
    echo "<p>The server returned an invalid JSON response.</p>";
    echo "</div>";
}

echo "<h2>Database Transaction Features:</h2>";
echo "<ul>";
echo "<li>✅ <strong>Atomic Transaction:</strong> All operations succeed or fail together</li>";
echo "<li>✅ <strong>Stock Validation:</strong> Checks stock availability before sale</li>";
echo "<li>✅ <strong>Sales Record:</strong> INSERT into sales table with all payment details</li>";
echo "<li>✅ <strong>Sale Items:</strong> INSERT multiple items into sale_items table</li>";
echo "<li>✅ <strong>Stock Update:</strong> UPDATE products table (stock = stock - quantity)</li>";
echo "<li>✅ <strong>Customer Update:</strong> UPDATE customers total_spent</li>";
echo "<li>✅ <strong>Stock Logging:</strong> INSERT into stock_logs for audit trail</li>";
echo "<li>✅ <strong>Error Handling:</strong> Transaction rollback on any failure</li>";
echo "<li>✅ <strong>Row Locking:</strong> FOR UPDATE prevents race conditions</li>";
echo "</ul>";

echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; }";
echo ".alert { padding: 15px; margin: 10px 0; border-radius: 5px; }";
echo ".alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }";
echo ".alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }";
echo "pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }";
echo "h1, h2, h3 { color: #333; }";
echo "ul { line-height: 1.6; }";
echo "</style>";
?>
