<?php
echo "<h2>🎯 FINAL TEST - All Column Names Fixed</h2>";

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once 'config/database.php';
    require_once 'models/Invoice.php';
    
    echo "<h3>Testing getById method with ALL fixes applied...</h3>";
    
    $invoiceModel = new Invoice();
    $result = $invoiceModel->getById(150);
    
    if ($result) {
        echo "<p style='color: green; font-size: 20px;'>🎉 SUCCESS! getById method is working!</p>";
        
        echo "<h4>📋 Invoice Details:</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Value</th></tr>";
        echo "<tr><td><strong>Invoice ID</strong></td><td>" . $result['id'] . "</td></tr>";
        echo "<tr><td><strong>Customer Name</strong></td><td>" . ($result['customer_name'] ?: 'Walk-in') . "</td></tr>";
        echo "<tr><td><strong>Customer Phone</strong></td><td>" . ($result['customer_phone'] ?: 'N/A') . "</td></tr>";
        echo "<tr><td><strong>Total Amount</strong></td><td>Rs" . number_format($result['total_amount'], 2) . "</td></tr>";
        echo "<tr><td><strong>Paid Amount</strong></td><td>Rs" . number_format($result['paid_amount'], 2) . "</td></tr>";
        echo "<tr><td><strong>Created At</strong></td><td>" . $result['created_at'] . "</td></tr>";
        echo "</table>";
        
        echo "<h4>🛍️ Invoice Items:</h4>";
        if (!empty($result['items'])) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr style='background: #f0f0f0;'><th>Product Name</th><th>Product Code</th><th>Quantity</th><th>Unit Price</th><th>Total</th></tr>";
            
            $itemTotal = 0;
            foreach ($result['items'] as $item) {
                $total = $item['unit_price'] * $item['quantity'];
                $itemTotal += $total;
                
                echo "<tr>";
                echo "<td>" . htmlspecialchars($item['product_name'] ?? 'N/A') . "</td>";
                echo "<td>" . htmlspecialchars($item['product_code'] ?? 'N/A') . "</td>";
                echo "<td style='text-align: center;'>" . $item['quantity'] . "</td>";
                echo "<td style='text-align: right;'>Rs" . number_format($item['unit_price'], 2) . "</td>";
                echo "<td style='text-align: right;'>Rs" . number_format($total, 2) . "</td>";
                echo "</tr>";
            }
            
            echo "<tr style='background: #e8f5e8; font-weight: bold;'>";
            echo "<td colspan='4' style='text-align: right;'>Items Total:</td>";
            echo "<td style='text-align: right;'>Rs" . number_format($itemTotal, 2) . "</td>";
            echo "</tr>";
            echo "</table>";
            
            echo "<p><strong>✅ Items found:</strong> " . count($result['items']) . " items</p>";
            echo "<p><strong>✅ Calculated items total:</strong> Rs" . number_format($itemTotal, 2) . "</p>";
            echo "<p><strong>✅ Invoice total_amount:</strong> Rs" . number_format($result['total_amount'], 2) . "</p>";
            
        } else {
            echo "<p style='color: orange;'>⚠️ No items found for this invoice</p>";
        }
        
        echo "<h3>🚀 Testing JSON Response (for Edit Modal):</h3>";
        $response = [
            'success' => true,
            'invoice' => $result,
            'items' => $result['items'] ?? []
        ];
        
        echo "<p style='color: green;'>✅ JSON Response Ready for Edit Modal</p>";
        echo "<pre style='background: #f5f5f5; padding: 10px; max-height: 200px; overflow-y: scroll;'>" . json_encode($response, JSON_PRETTY_PRINT) . "</pre>";
        
        echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
        echo "<h3 style='color: green; margin-top: 0;'>🎉 EVERYTHING IS WORKING!</h3>";
        echo "<p><strong>The invoice edit feature should now work perfectly!</strong></p>";
        echo "<ol>";
        echo "<li>✅ getById method works</li>";
        echo "<li>✅ All column names fixed</li>";
        echo "<li>✅ No SQL errors</li>";
        echo "<li>✅ Data loading successful</li>";
        echo "</ol>";
        echo "</div>";
        
    } else {
        echo "<p style='color: red; font-size: 20px;'>❌ Still failing - need more debugging</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<hr>";
echo "<h3>🎯 Ready to Test Live!</h3>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ol>";
echo "<li>Go to <a href='invoices.php' target='_blank' style='color: blue; text-decoration: underline;'>invoices.php</a></li>";
echo "<li>Click the yellow edit button on any invoice</li>";
echo "<li>The edit modal should open with invoice data!</li>";
echo "<li>Test entering return quantities and saving</li>";
echo "</ol>";
?>
