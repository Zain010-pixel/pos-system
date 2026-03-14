<?php
echo "<h2>Detailed Debug of getById Method</h2>";

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once 'config/database.php';
    require_once 'models/Invoice.php';
    
    echo "<h3>Step 1: Test Database Connection</h3>";
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    echo "<h3>Step 2: Test Direct SQL Query</h3>";
    $testId = 150;
    
    // Test the exact same query as in getById
    $sql = "
        SELECT s.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email,
               c.address as customer_address
        FROM sales s 
        LEFT JOIN customers c ON s.customer_id = c.id 
        WHERE s.id = ?
    ";
    
    echo "<p>Testing SQL: " . htmlspecialchars($sql) . "</p>";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$testId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<p style='color: green;'>✅ Direct SQL query successful</p>";
        echo "<pre>" . print_r($result, true) . "</pre>";
    } else {
        echo "<p style='color: red;'>❌ Direct SQL query failed</p>";
        
        // Check for SQL errors
        $error = $stmt->errorInfo();
        if ($error[0] !== '00000') {
            echo "<p style='color: red;'>SQL Error: " . $error[2] . "</p>";
        }
    }
    
    echo "<h3>Step 3: Test Items Query</h3>";
    $itemSql = "
        SELECT si.*, p.name as product_name, p.code as product_code, p.unit_price as product_price
        FROM sale_items si
        LEFT JOIN products p ON si.product_id = p.id
        WHERE si.sale_id = ?
        ORDER BY si.id
    ";
    
    echo "<p>Testing Items SQL: " . htmlspecialchars($itemSql) . "</p>";
    
    $stmt = $conn->prepare($itemSql);
    $stmt->execute([$testId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p style='color: green;'>✅ Items query successful - Found " . count($items) . " items</p>";
    if (!empty($items)) {
        echo "<pre>" . print_r($items, true) . "</pre>";
    }
    
    echo "<h3>Step 4: Test getById Method with Exception Handling</h3>";
    
    try {
        $invoiceModel = new Invoice();
        echo "<p>Created Invoice model</p>";
        
        // Clear any previous error logs
        if (file_exists('C:\xampp\apache\logs\error.log')) {
            $logContent = file_get_contents('C:\xampp\apache\logs\error.log');
            echo "<p>Current error log size: " . strlen($logContent) . " characters</p>";
        }
        
        $result = $invoiceModel->getById($testId);
        
        if ($result) {
            echo "<p style='color: green;'>✅ getById method successful</p>";
            echo "<pre>" . print_r($result, true) . "</pre>";
        } else {
            echo "<p style='color: red;'>❌ getById method returned null</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Exception in getById: " . $e->getMessage() . "</p>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
    
    echo "<h3>Step 5: Check Latest Error Logs</h3>";
    
    // Check error logs for any new entries
    if (file_exists('C:\xampp\apache\logs\error.log')) {
        $logContent = file_get_contents('C:\xampp\apache\logs\error.log');
        $lines = explode("\n", $logContent);
        $recentLines = array_slice($lines, -20); // Last 20 lines
        
        echo "<h4>Last 20 lines of error log:</h4>";
        echo "<pre style='background: #f5f5f5; padding: 10px; max-height: 300px; overflow-y: scroll;'>";
        foreach ($recentLines as $line) {
            if (strpos($line, 'getById') !== false || strpos($line, '150') !== false) {
                echo "<span style='background: yellow; font-weight: bold;'>" . htmlspecialchars($line) . "</span>";
            } else {
                echo htmlspecialchars($line);
            }
            echo "\n";
        }
        echo "</pre>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Global Exception: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>
