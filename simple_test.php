<?php
// Simple test to see what's happening
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 SIMPLE BILLING TEST</h1>";

// Test 1: Check if billing.php loads
echo "<h2>Test 1: Loading billing.php</h2>";
try {
    // Start session like billing.php does
    session_start();
    echo "<div style='color: green;'>✅ Session started</div>";
    
    // Include auth like billing.php does
    require_once 'includes/auth.php';
    echo "<div style='color: green;'>✅ Auth included</div>";
    
    // Test auth
    $auth = new Auth();
    echo "<div style='color: green;'>✅ Auth object created</div>";
    
    // Include controller like billing.php does
    require_once 'controllers/BillingController.php';
    echo "<div style='color: green;'>✅ BillingController included</div>";
    
    // Create controller like billing.php does
    $controller = new BillingController();
    echo "<div style='color: green;'>✅ BillingController created</div>";
    
    echo "<div style='color: blue; font-weight: bold;'>🎯 All includes successful!</div>";
    
} catch (Exception $e) {
    echo "<div style='color: red; font-weight: bold;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<div style='background: #f8fafc; padding: 10px; border: 1px solid #e2e8f0;'>";
    echo "File: " . htmlspecialchars($e->getFile()) . "<br>";
    echo "Line: " . htmlspecialchars($e->getLine()) . "<br>";
    echo "</div>";
}

// Test 2: Check if search action works
echo "<h2>Test 2: Testing search action</h2>";
try {
    // Simulate search request
    $_GET['action'] = 'searchProducts';
    $_GET['q'] = 'test';
    
    // This should trigger the search
    echo "<div style='color: blue;'>Simulating search for 'test'...</div>";
    
    // Call the controller method directly
    if (isset($controller)) {
        $controller->searchProducts();
        echo "<div style='color: green;'>✅ Search method called</div>";
    } else {
        echo "<div style='color: red;'>❌ Controller not available</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; font-weight: bold;'>❌ Search test error: " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "<hr>";
echo "<h3>🔗 Next Steps:</h3>";
echo "<div style='background: #f8fafc; padding: 15px; border-radius: 5px;'>";
echo "<p><strong>If all tests above show ✅ SUCCESS:</strong></p>";
echo "<ol>";
echo "<li>Open <a href='billing.php'>billing.php</a> in browser</li>";
echo "<li>Open browser console (F12)</li>";
echo "<li>Type in search box</li>";
echo "<li>Check for console messages</li>";
echo "<li>Test adding products to cart</li>";
echo "</ol>";
echo "</div>";
?>
