<?php
require_once 'config/database.php';
require_once 'models/Invoice.php';

echo "<h2>Checking Invoice IDs Issue</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get the actual invoices from getAll method (same as the page)
    $invoiceModel = new Invoice();
    $result = $invoiceModel->getAll(1, 10, '', '', '', 'all', 'date_desc');
    
    echo "<h3>Invoices from getAll method:</h3>";
    if (!empty($result['invoices'])) {
        echo "<table border='1'><tr><th>ID</th><th>Customer</th><th>Total Amount</th><th>Paid Amount</th><th>Created At</th></tr>";
        foreach ($result['invoices'] as $invoice) {
            echo "<tr>";
            echo "<td><strong>" . $invoice['id'] . "</strong></td>";
            echo "<td>" . ($invoice['customer_name'] ?? 'Walk-in') . "</td>";
            echo "<td>" . $invoice['total_amount'] . "</td>";
            echo "<td>" . $invoice['paid_amount'] . "</td>";
            echo "<td>" . $invoice['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Test getById for each displayed invoice
        echo "<h3>Testing getById for displayed invoices:</h3>";
        foreach ($result['invoices'] as $invoice) {
            $id = $invoice['id'];
            echo "<h4>Testing ID $id:</h4>";
            
            $invoiceData = $invoiceModel->getById($id);
            if ($invoiceData) {
                echo "<p style='color: green;'>✓ getById successful for ID $id</p>";
                echo "<p>Items found: " . count($invoiceData['items']) . "</p>";
            } else {
                echo "<p style='color: red;'>✗ getById failed for ID $id</p>";
            }
        }
    } else {
        echo "<p>No invoices found from getAll method</p>";
    }
    
    // Also check raw SQL query
    echo "<h3>Raw SQL check:</h3>";
    $stmt = $conn->prepare("SELECT id, customer_id, total_amount, paid_amount, created_at FROM sales ORDER BY id DESC LIMIT 10");
    $stmt->execute();
    $rawInvoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1'><tr><th>ID</th><th>Customer ID</th><th>Total Amount</th><th>Paid Amount</th><th>Created At</th></tr>";
    foreach ($rawInvoices as $invoice) {
        echo "<tr>";
        echo "<td><strong>" . $invoice['id'] . "</strong></td>";
        echo "<td>" . $invoice['customer_id'] . "</td>";
        echo "<td>" . $invoice['total_amount'] . "</td>";
        echo "<td>" . $invoice['paid_amount'] . "</td>";
        echo "<td>" . $invoice['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
