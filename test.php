<?php
// Simple test page to check if the system is working
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Manzar POS System Test</h1>";

// Test 1: Database Connection
echo "<h2>1. Testing Database Connection...</h2>";
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    echo "<span style='color: green;'>✓ Database connection successful</span><br>";
} catch (Exception $e) {
    echo "<span style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</span><br>";
}

// Test 2: Auth Class
echo "<h2>2. Testing Auth Class...</h2>";
try {
    require_once 'includes/auth.php';
    $auth = new Auth();
    echo "<span style='color: green;'>✓ Auth class loaded successfully</span><br>";
} catch (Exception $e) {
    echo "<span style='color: red;'>✗ Auth class failed: " . $e->getMessage() . "</span><br>";
}

// Test 3: Functions
echo "<h2>3. Testing Functions...</h2>";
try {
    require_once 'includes/functions.php';
    $test = formatCurrency(100.50);
    echo "<span style='color: green;'>✓ Functions loaded successfully. Test: $test</span><br>";
} catch (Exception $e) {
    echo "<span style='color: red;'>✗ Functions failed: " . $e->getMessage() . "</span><br>";
}

// Test 4: Models
echo "<h2>4. Testing Models...</h2>";
try {
    require_once 'models/Product.php';
    $product = new Product();
    echo "<span style='color: green;'>✓ Product model loaded successfully</span><br>";
} catch (Exception $e) {
    echo "<span style='color: red;'>✗ Product model failed: " . $e->getMessage() . "</span><br>";
}

try {
    require_once 'models/Customer.php';
    $customer = new Customer();
    echo "<span style='color: green;'>✓ Customer model loaded successfully</span><br>";
} catch (Exception $e) {
    echo "<span style='color: red;'>✗ Customer model failed: " . $e->getMessage() . "</span><br>";
}

try {
    require_once 'models/Invoice.php';
    $invoice = new Invoice();
    echo "<span style='color: green;'>✓ Invoice model loaded successfully</span><br>";
} catch (Exception $e) {
    echo "<span style='color: red;'>✗ Invoice model failed: " . $e->getMessage() . "</span><br>";
}

// Test 5: Controllers
echo "<h2>5. Testing Controllers...</h2>";
try {
    require_once 'controllers/BillingController.php';
    $billing = new BillingController();
    echo "<span style='color: green;'>✓ BillingController loaded successfully</span><br>";
} catch (Exception $e) {
    echo "<span style='color: red;'>✗ BillingController failed: " . $e->getMessage() . "</span><br>";
}

try {
    require_once 'controllers/ProductController.php';
    $products = new ProductController();
    echo "<span style='color: green;'>✓ ProductController loaded successfully</span><br>";
} catch (Exception $e) {
    echo "<span style='color: red;'>✗ ProductController failed: " . $e->getMessage() . "</span><br>";
}

// Test 6: Layout
echo "<h2>6. Testing Layout...</h2>";
$layoutPath = __DIR__ . '/views/layouts/main.php';
if (file_exists($layoutPath)) {
    echo "<span style='color: green;'>✓ Layout file exists at: $layoutPath</span><br>";
} else {
    echo "<span style='color: red;'>✗ Layout file missing at: $layoutPath</span><br>";
}

// Test 7: View Layout Paths
echo "<h2>7. Testing View Layout Paths...</h2>";
$billingLayoutPath = __DIR__ . '/views/billing/../layouts/main.php';
if (file_exists($billingLayoutPath)) {
    echo "<span style='color: green;'>✓ Billing layout path works: $billingLayoutPath</span><br>";
} else {
    echo "<span style='color: red;'>✗ Billing layout path fails: $billingLayoutPath</span><br>";
}

echo "<h2>Test Complete!</h2>";
echo "<p><a href='billing.php'>Go to Billing</a> | <a href='products.php'>Go to Products</a> | <a href='login.php'>Go to Login</a></p>";

// Test 8: Test Products Page Variables
echo "<h2>8. Testing Products Page Variables...</h2>";
try {
    require_once 'controllers/ProductController.php';
    $controller = new ProductController();
    
    // Test the index method to see if variables are set correctly
    ob_start();
    $controller->index();
    $output = ob_get_clean();
    
    if (strpos($output, 'Undefined variable') === false) {
        echo "<span style='color: green;'>✓ Products page variables are properly defined</span><br>";
    } else {
        echo "<span style='color: red;'>✗ Products page has undefined variables</span><br>";
    }
} catch (Exception $e) {
    echo "<span style='color: red;'>✗ Products page test failed: " . $e->getMessage() . "</span><br>";
}

// Test 9: Test Stock Page Variables
echo "<h2>9. Testing Stock Page Variables...</h2>";
try {
    require_once 'controllers/StockController.php';
    $controller = new StockController();
    
    // Test the index method to see if variables are set correctly
    ob_start();
    $controller->index();
    $output = ob_get_clean();
    
    if (strpos($output, 'Undefined variable') === false) {
        echo "<span style='color: green;'>✓ Stock page variables are properly defined</span><br>";
    } else {
        echo "<span style='color: red;'>✗ Stock page has undefined variables</span><br>";
    }
} catch (Exception $e) {
    echo "<span style='color: red;'>✗ Stock page test failed: " . $e->getMessage() . "</span><br>";
}

echo "<h2>Test Complete!</h2>";
echo "<p><a href='billing.php'>Go to Billing</a> | <a href='products.php'>Go to Products</a> | <a href='stock.php'>Go to Stock</a> | <a href='login.php'>Go to Login</a></p>";
?>
