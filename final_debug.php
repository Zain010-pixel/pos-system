<?php
echo "<h2>Final Debug Test</h2>";

// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Clear any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

try {
    echo "<h3>Step 1: Include files</h3>";
    require_once 'config/database.php';
    echo "<p>✅ Database config included</p>";
    
    require_once 'models/Invoice.php';
    echo "<p>✅ Invoice model included</p>";
    
    echo "<h3>Step 2: Create objects</h3>";
    $db = new Database();
    echo "<p>✅ Database object created</p>";
    
    $conn = $db->getConnection();
    echo "<p>✅ Database connection established</p>";
    
    $invoiceModel = new Invoice();
    echo "<p>✅ Invoice model created</p>";
    
    echo "<h3>Step 3: Test getById with try-catch</h3>";
    
    try {
        echo "<p>Calling getById(150)...</p>";
        $result = $invoiceModel->getById(150);
        
        if ($result === null) {
            echo "<p style='color: orange;'>⚠️ getById returned null</p>";
        } elseif ($result === false) {
            echo "<p style='color: red;'>❌ getById returned false</p>";
        } else {
            echo "<p style='color: green;'>✅ getById returned data</p>";
            echo "<pre>" . print_r($result, true) . "</pre>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Exception in getById: " . $e->getMessage() . "</p>";
        echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
    
    echo "<h3>Step 4: Check if there are any syntax errors</h3>";
    
    // Check if the Invoice class can be instantiated properly
    $reflection = new ReflectionClass('Invoice');
    echo "<p>✅ Invoice class reflection successful</p>";
    echo "<p>Methods: " . implode(', ', array_map(function($m) { return $m->getName(); }, $reflection->getMethods())) . "</p>";
    
    // Check if getById method exists
    if ($reflection->hasMethod('getById')) {
        echo "<p>✅ getById method exists</p>";
    } else {
        echo "<p style='color: red;'>❌ getById method does not exist</p>";
    }
    
} catch (ParseError $e) {
    echo "<p style='color: red;'>❌ Parse Error: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
} catch (Error $e) {
    echo "<p style='color: red;'>❌ Fatal Error: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
    echo "<p>File: " . $e->getFile() . " Line: " . $e->getLine() . "</p>";
}

echo "<h3>Step 5: Check file syntax</h3>";

// Check syntax of Invoice.php
$output = [];
$return_var = 0;
exec('php -l "c:\xampp\htdocs\manzar-pos\models\Invoice.php" 2>&1', $output, $return_var);

if ($return_var === 0) {
    echo "<p style='color: green;'>✅ Invoice.php syntax is valid</p>";
} else {
    echo "<p style='color: red;'>❌ Invoice.php has syntax errors:</p>";
    echo "<pre>" . implode("\n", $output) . "</pre>";
}

echo "<h3>Step 6: Manual SQL test</h3>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Test the exact query from getById
    $sql = "
        SELECT s.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email,
               c.address as customer_address
        FROM sales s 
        LEFT JOIN customers c ON s.customer_id = c.id 
        WHERE s.id = ?
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([150]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($invoice) {
        echo "<p style='color: green;'>✅ Manual invoice query successful</p>";
        
        // Test items query
        $itemSql = "
            SELECT si.*, p.name as product_name, p.product_code as product_code, p.unit_price as product_price
            FROM sale_items si
            LEFT JOIN products p ON si.product_id = p.id
            WHERE si.sale_id = ?
            ORDER BY si.id
        ";
        
        $stmt = $conn->prepare($itemSql);
        $stmt->execute([150]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p style='color: green;'>✅ Manual items query successful - " . count($items) . " items</p>";
        
        // Combine results manually
        $manualResult = $invoice;
        $manualResult['items'] = $items;
        
        echo "<p style='color: green;'>✅ Manual query combination successful</p>";
        echo "<pre>" . print_r($manualResult, true) . "</pre>";
        
    } else {
        echo "<p style='color: red;'>❌ Manual invoice query failed</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Manual query error: " . $e->getMessage() . "</p>";
}
?>
