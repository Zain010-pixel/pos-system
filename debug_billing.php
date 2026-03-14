<?php
// Debug Billing Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing billing page...\n";

try {
    // Test includes
    require_once 'includes/auth.php';
    echo "✅ Auth included\n";
    
    require_once 'includes/functions.php';
    echo "✅ Functions included\n";
    
    require_once 'models/Product.php';
    echo "✅ Product model included\n";
    
    require_once 'models/Customer.php';
    echo "✅ Customer model included\n";
    
    require_once 'models/Invoice.php';
    echo "✅ Invoice model included\n";
    
    // Test controllers
    require_once 'controllers/BillingController.php';
    echo "✅ BillingController included\n";
    
    echo "✅ All includes successful\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}

echo "Billing page test complete.\n";
?>
