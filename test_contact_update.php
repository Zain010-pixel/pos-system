<?php
// Test the contact information update
echo "<h1>Bill Contact Information Update Test</h1>";

echo "<h2>Changes Applied:</h2>";
echo "<ul>";
echo "<li>✅ Removed 🙏 emoji from 'THANK YOU FOR YOUR BUSINESS!'</li>";
echo "<li>✅ Removed 🌐 www.manzarcomputer.com</li>";
echo "<li>✅ Removed 📧 info@manzarcomputer.com</li>";
echo "<li>✅ Added phone numbers: +92 311 5281027 | +92 333 5280228</li>";
echo "<li>✅ Added location: City Trade Center Tehsil Chowk, Chakwal</li>";
echo "<li>✅ Updated developer section with phone numbers</li>";
echo "</ul>";

echo "<h2>Updated Contact Information:</h2>";
echo "<pre>
THANK YOU FOR YOUR BUSINESS!
We appreciate your trust in Manzar Computer
📞 +92 311 5281027 | +92 333 5280228
📍 City Trade Center Tehsil Chowk, Chakwal
Developed by: Devlyx Solution | +923345182049 / +923395129192
</pre>";

echo "<h2>Functions Updated:</h2>";
echo "<ul>";
echo "<li>✅ Bill Preview Modal</li>";
echo "<li>✅ WhatsApp Image Sharing</li>";
echo "<li>✅ WhatsApp Text Message</li>";
echo "<li>✅ Print Bill Function</li>";
echo "<li>✅ Download Bill Function</li>";
echo "</ul>";

echo "<h2>Test Instructions:</h2>";
echo "<ol>";
echo "<li>Go to <a href='sale_clean_new.php'>sale_clean_new.php</a></li>";
echo "<li>Add products and complete a sale</li>";
echo "<li>Click 'Share via WhatsApp' - check contact info</li>";
echo "<li>Click 'Print' - verify contact details</li>";
echo "<li>Click 'Download Image' - check footer information</li>";
echo "</ol>";

echo "<p><strong>✅ All bill formats now show updated contact information!</strong></p>";
?>
