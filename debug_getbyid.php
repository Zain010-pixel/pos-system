<?php
require_once 'config/database.php';

echo "<h2>Debugging getById Method Step by Step (FIXED VERSION)</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Test with a specific ID that we know exists
    $testId = 150; // From the check_ids.php output
    
    echo "<h3>Testing with ID: $testId</h3>";
    
    // Step 1: Check if ID exists in sales table
    echo "<h4>Step 1: Check if ID exists</h4>";
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales WHERE id = ?");
    $stmt->execute([$testId]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>ID $testId exists: " . ($result['count'] > 0 ? 'Yes' : 'No') . "</p>";
    
    if ($result['count'] == 0) {
        echo "<p style='color: red;'>ID $testId does not exist in sales table</p>";
        exit;
    }
    
    // Step 2: Try the simple query first
    echo "<h4>Step 2: Simple query</h4>";
    $stmt = $conn->prepare("SELECT * FROM sales WHERE id = ?");
    $stmt->execute([$testId]);
    $simpleResult = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Simple query result: " . ($simpleResult ? 'Success' : 'Failed') . "</p>";
    if ($simpleResult) {
        echo "<pre>" . print_r($simpleResult, true) . "</pre>";
    }
    
    // Step 3: Try the FIXED complex query (the one from getById - FIXED)
    echo "<h4>Step 3: FIXED Complex query (from getById)</h4>";
    $sql = "
        SELECT s.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email,
               c.address as customer_address
        FROM sales s 
        LEFT JOIN customers c ON s.customer_id = c.id 
        WHERE s.id = ?
    ";
    echo "<p>SQL: " . htmlspecialchars($sql) . "</p>";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$testId]);
    $complexResult = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Complex query result: " . ($complexResult ? 'Success' : 'Failed') . "</p>";
    if ($complexResult) {
        echo "<pre>" . print_r($complexResult, true) . "</pre>";
    } else {
        echo "<p style='color: red;'>Complex query failed</p>";
        
        // Check if there's an error
        $error = $stmt->errorInfo();
        if ($error[0] !== '00000') {
            echo "<p style='color: red;'>SQL Error: " . $error[2] . "</p>";
        }
    }
    
    // Step 4: Test the actual getById method
    echo "<h4>Step 4: Test actual getById method</h4>";
    require_once 'models/Invoice.php';
    $invoiceModel = new Invoice();
    $getByIdResult = $invoiceModel->getById($testId);
    echo "<p>getById method result: " . ($getByIdResult ? 'Success' : 'Failed') . "</p>";
    if ($getByIdResult) {
        echo "<pre>" . print_r($getByIdResult, true) . "</pre>";
    } else {
        echo "<p style='color: red;'>getById method failed</p>";
    }
    
    // Step 5: Test the get_invoice_data endpoint
    echo "<h4>Step 5: Test get_invoice_data endpoint</h4>";
    $_GET['action'] = 'get_invoice_data';
    $_GET['id'] = $testId;
    
    $action = $_GET['action'] ?? '';
    $id = intval($_GET['id'] ?? 0);
    
    if ($action === 'get_invoice_data') {
        header('Content-Type: application/json');
        $invoiceData = $invoiceModel->getById($id);
        if ($invoiceData) {
            $response = [
                'success' => true,
                'invoice' => $invoiceData,
                'items' => $invoiceData['items'] ?? []
            ];
            echo "<p style='color: green;'>✓ Endpoint would return SUCCESS</p>";
            echo "<pre>" . json_encode($response, JSON_PRETTY_PRINT) . "</pre>";
        } else {
            $response = ['success' => false, 'message' => 'Invoice not found'];
            echo "<p style='color: red;'>✗ Endpoint would return FAILURE</p>";
            echo "<pre>" . json_encode($response, JSON_PRETTY_PRINT) . "</pre>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Exception:</strong> " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>
