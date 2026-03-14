<?php
echo "<h2>Test After Fixing Column Names</h2>";

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once 'config/database.php';
    require_once 'models/Invoice.php';
    
    echo "<h3>Testing getById method with fixed column names...</h3>";
    
    $invoiceModel = new Invoice();
    $result = $invoiceModel->getById(150);
    
    if ($result) {
        echo "<p style='color: green;'>✅ getById SUCCESS!</p>";
        echo "<h4>Invoice Data:</h4>";
        echo "<pre>" . print_r($result, true) . "</pre>";
        
        echo "<h4>Items Data:</h4>";
        if (!empty($result['items'])) {
            echo "<table border='1'>";
            echo "<tr><th>Product Name</th><th>Product Code</th><th>Quantity</th><th>Unit Price</th></tr>";
            foreach ($result['items'] as $item) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($item['product_name'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($item['product_code'] ?? 'N/A') . "</td>";
                echo "<td>" . $item['quantity'] . "</td>";
                echo "<td>" . $item['unit_price'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No items found</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ getById FAILED</p>";
    }
    
    echo "<h3>Testing get_invoice_data endpoint simulation...</h3>";
    
    // Simulate the endpoint
    $invoiceData = $invoiceModel->getById(150);
    if ($invoiceData) {
        $response = [
            'success' => true,
            'invoice' => $invoiceData,
            'items' => $invoiceData['items'] ?? []
        ];
        echo "<p style='color: green;'>✅ Endpoint would return SUCCESS</p>";
        echo "<h4>JSON Response:</h4>";
        echo "<pre>" . json_encode($response, JSON_PRETTY_PRINT) . "</pre>";
    } else {
        $response = ['success' => false, 'message' => 'Invoice not found'];
        echo "<p style='color: red;'>❌ Endpoint would return FAILURE</p>";
        echo "<pre>" . json_encode($response, JSON_PRETTY_PRINT) . "</pre>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<h3>🎉 READY TO TEST!</h3>";
echo "<p>If the test above shows SUCCESS, then:</p>";
echo "<ol>";
echo "<li>Go to <a href='invoices.php' target='_blank'>invoices.php</a></li>";
echo "<li>Click the yellow edit button on any invoice</li>";
echo "<li>The edit modal should now open successfully! 🚀</li>";
echo "</ol>";
?>
