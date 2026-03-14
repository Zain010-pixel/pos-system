<?php
require_once 'config/database.php';

echo "<h2>Database Debug Information</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<h3>1. Checking Sales Table</h3>";
    
    // Check if sales table exists
    $stmt = $conn->prepare("SHOW TABLES LIKE 'sales'");
    $stmt->execute();
    $tableExists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($tableExists) {
        echo "<p><strong>✓ Sales table exists</strong></p>";
        
        // Get table structure
        $stmt = $conn->prepare("DESCRIBE sales");
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Table Structure:</h4>";
        echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
        foreach ($columns as $col) {
            echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Null']}</td><td>{$col['Key']}</td></tr>";
        }
        echo "</table>";
        
        // Check data count
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales");
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p><strong>Total records:</strong> " . $count['count'] . "</p>";
        
        if ($count['count'] > 0) {
            // Get sample records
            $stmt = $conn->prepare("SELECT * FROM sales LIMIT 3");
            $stmt->execute();
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h4>Sample Records:</h4>";
            echo "<table border='1'><tr><th>ID</th><th>Customer ID</th><th>Total Amount</th><th>Paid Amount</th><th>Created At</th></tr>";
            foreach ($records as $record) {
                echo "<tr>";
                echo "<td>" . $record['id'] . "</td>";
                echo "<td>" . ($record['customer_id'] ?? 'NULL') . "</td>";
                echo "<td>" . ($record['total_amount'] ?? 'NULL') . "</td>";
                echo "<td>" . ($record['paid_amount'] ?? 'NULL') . "</td>";
                echo "<td>" . $record['created_at'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } else {
        echo "<p><strong>✗ Sales table does not exist</strong></p>";
    }
    
    echo "<h3>2. Checking Sale_Items Table</h3>";
    
    // Check if sale_items table exists
    $stmt = $conn->prepare("SHOW TABLES LIKE 'sale_items'");
    $stmt->execute();
    $itemsTableExists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($itemsTableExists) {
        echo "<p><strong>✓ Sale_items table exists</strong></p>";
        
        // Get table structure
        $stmt = $conn->prepare("DESCRIBE sale_items");
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Table Structure:</h4>";
        echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
        foreach ($columns as $col) {
            echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Null']}</td><td>{$col['Key']}</td></tr>";
        }
        echo "</table>";
        
        // Check data count
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sale_items");
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p><strong>Total records:</strong> " . $count['count'] . "</p>";
        
        if ($count['count'] > 0) {
            // Get sample records
            $stmt = $conn->prepare("SELECT * FROM sale_items LIMIT 3");
            $stmt->execute();
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h4>Sample Records:</h4>";
            echo "<table border='1'><tr><th>ID</th><th>Sale ID</th><th>Product ID</th><th>Quantity</th><th>Unit Price</th><th>Total</th></tr>";
            foreach ($records as $record) {
                echo "<tr>";
                echo "<td>" . $record['id'] . "</td>";
                echo "<td>" . $record['sale_id'] . "</td>";
                echo "<td>" . ($record['product_id'] ?? 'NULL') . "</td>";
                echo "<td>" . $record['quantity'] . "</td>";
                echo "<td>" . ($record['unit_price'] ?? 'NULL') . "</td>";
                echo "<td>" . ($record['total'] ?? 'NULL') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } else {
        echo "<p><strong>✗ Sale_items table does not exist</strong></p>";
    }
    
    echo "<h3>3. Testing getById Method</h3>";
    
    // Try to get a specific invoice
    $stmt = $conn->prepare("SELECT id FROM sales ORDER BY id DESC LIMIT 1");
    $stmt->execute();
    $lastInvoice = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($lastInvoice) {
        $invoiceId = $lastInvoice['id'];
        echo "<p><strong>Testing with Invoice ID:</strong> " . $invoiceId . "</p>";
        
        require_once 'models/Invoice.php';
        $invoiceModel = new Invoice();
        $invoiceData = $invoiceModel->getById($invoiceId);
        
        if ($invoiceData) {
            echo "<p><strong>✓ Invoice found!</strong></p>";
            echo "<pre>" . print_r($invoiceData, true) . "</pre>";
        } else {
            echo "<p><strong>✗ Invoice not found</strong></p>";
        }
    } else {
        echo "<p><strong>No invoices found in database</strong></p>";
    }
    
} catch (Exception $e) {
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
