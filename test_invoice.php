<?php
require_once 'config/database.php';
require_once 'models/Invoice.php';

echo "<h2>Testing Invoice getById Method</h2>";

try {
    // Test database connection
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p>✓ Database connection successful</p>";
    
    // Get invoice model
    $invoiceModel = new Invoice();
    echo "<p>✓ Invoice model created</p>";
    
    // Get all invoices to see what IDs exist
    $stmt = $conn->prepare("SELECT id FROM sales ORDER BY id DESC LIMIT 5");
    $stmt->execute();
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Available Invoice IDs:</h3>";
    if (empty($invoices)) {
        echo "<p><strong>No invoices found in sales table</strong></p>";
    } else {
        foreach ($invoices as $inv) {
            echo "<p>ID: " . $inv['id'] . "</p>";
            
            // Test getById for each ID
            echo "<h4>Testing getById for ID " . $inv['id'] . ":</h4>";
            $result = $invoiceModel->getById($inv['id']);
            
            if ($result) {
                echo "<p style='color: green;'>✓ Success - Invoice found</p>";
                echo "<pre>" . print_r($result, true) . "</pre>";
            } else {
                echo "<p style='color: red;'>✗ Failed - Invoice not found</p>";
            }
        }
    }
    
    // Also test the get_invoice_data endpoint directly
    if (!empty($invoices)) {
        $testId = $invoices[0]['id'];
        echo "<h3>Testing get_invoice_data endpoint for ID $testId:</h3>";
        
        // Simulate the GET request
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
                echo "<p style='color: green;'>✓ Endpoint would return:</p>";
                echo "<pre>" . json_encode($response, JSON_PRETTY_PRINT) . "</pre>";
            } else {
                $response = ['success' => false, 'message' => 'Invoice not found'];
                echo "<p style='color: red;'>✗ Endpoint would return:</p>";
                echo "<pre>" . json_encode($response, JSON_PRETTY_PRINT) . "</pre>";
            }
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>
