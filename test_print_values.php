<?php
// Test the print values fix
echo "<h1>Print Values Fix Test</h1>";

echo "<h2>Problem Fixed:</h2>";
echo "<p><strong>Issue:</strong> Print function was showing Rs.0.00 for all values</p>";
echo "<p><strong>Cause:</strong> Function was using empty cart array instead of stored bill data</p>";

echo "<h2>Fix Applied:</h2>";
echo "<pre>
// BEFORE (incorrect):
const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
const discount = parseFloat(document.getElementById('discount').value) || 0;
const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
const balance = paid - (total - discount);

// AFTER (correct):
const total = window.currentBillData.total;
const discount = window.currentBillData.discount;
const paid = window.currentBillData.paid;
const balance = window.currentBillData.balance;
</pre>";

echo "<h2>Expected Results:</h2>";
echo "<p>Now the print bill will show:</p>";
echo "<ul>";
echo "<li>✅ <strong>Subtotal Amount:</strong> Rs.150.00 (actual total)</li>";
echo "<li>✅ <strong>Discount Applied:</strong> Rs.0.00 (actual discount)</li>";
echo "<li>✅ <strong>Net Payable Amount:</strong> Rs.150.00 (actual amount)</li>";
echo "<li>✅ <strong>Amount Paid:</strong> Rs.150.00 (actual paid)</li>";
echo "<li>✅ <strong>Remaining Balance:</strong> Rs.0.00 (actual balance)</li>";
echo "</ul>";

echo "<h2>Test Instructions:</h2>";
echo "<ol>";
echo "<li>Go to <a href='sale_clean_new.php'>sale_clean_new.php</a></li>";
echo "<li>Add products to cart (e.g., sunblock - Rs.150)</li>";
echo "<li>Complete the sale with payment</li>";
echo "<li>Click 'Print' button</li>";
echo "<li>Verify all values show correctly (not Rs.0.00)</li>";
echo "</ol>";

echo "<p><strong>✅ The print bill should now show actual values instead of zeros!</strong></p>";
?>
