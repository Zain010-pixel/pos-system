<?php
require_once 'config/database.php';

// Test database tables for billing system
echo "<h2>Billing System Database Test</h2>";

// Check required tables
$requiredTables = [
    'products' => ['id', 'name', 'product_code', 'sale_price', 'stock_quantity'],
    'customers' => ['id', 'name', 'phone', 'email', 'address'],
    'sales' => ['id', 'customer_id', 'total_amount', 'paid_amount', 'payment_status', 'created_at'],
    'sale_items' => ['id', 'sale_id', 'product_id', 'quantity', 'price'],
    'stock_logs' => ['id', 'product_id', 'quantity', 'type', 'reference_id']
];

echo "<h3>Database Tables Check:</h3>";
foreach ($requiredTables as $table => $columns) {
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        $tableColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $missingColumns = array_diff($columns, $tableColumns);
        
        if (empty($missingColumns)) {
            echo "<p style='color: green;'>✅ Table '$table' exists with all required columns</p>";
        } else {
            echo "<p style='color: red;'>❌ Table '$table' missing columns: " . implode(', ', $missingColumns) . "</p>";
        }
    } catch (PDOException $e) {
        echo "<p style='color: red;'>❌ Table '$table' does not exist: " . $e->getMessage() . "</p>";
    }
}

// Test sample data
echo "<h3>Sample Data Test:</h3>";

try {
    // Check if we have products
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE stock_quantity > 0");
    $productCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>Products with stock: $productCount</p>";
    
    // Check if we have customers
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM customers");
    $customerCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>Total customers: $customerCount</p>";
    
    // Check recent sales
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM sales");
    $salesCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p>Total sales: $salesCount</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error checking sample data: " . $e->getMessage() . "</p>";
}

// Test API endpoints
echo "<h3>API Endpoints Test:</h3>";
$baseUrl = "http://localhost/manzar-pos/api/billing_new.php";

$endpoints = [
    'search_products' => $baseUrl . '?action=search_products&query=test',
    'search_customers' => $baseUrl . '?action=search_customers&query=test',
    'get_recent_sales' => $baseUrl . '?action=get_recent_sales'
];

foreach ($endpoints as $name => $url) {
    echo "<p>Testing $name: <a href='$url' target='_blank'>$url</a></p>";
}

echo "<h3>Frontend Access:</h3>";
echo "<p><a href='billing_advanced.php' target='_blank' style='font-size: 18px; color: blue;'>🚀 Open Advanced Billing System</a></p>";

echo "<h3>Features Implemented:</h3>";
echo "<ul>";
echo "<li>✅ Modern Dark Theme UI with Deep Blue/Purple accents</li>";
echo "<li>✅ QR Scanner Listener with JSON parsing</li>";
echo "<li>✅ AJAX Product Search with real-time results</li>";
echo "<li>✅ Customer CRM with search and inline add</li>";
echo "<li>✅ Real-time Payment Calculation with Green/Red status</li>";
echo "<li>✅ Complete Transaction Flow with stock updates</li>";
echo "<li>✅ Thermal Receipt Generation (80mm style)</li>";
echo "<li>✅ WhatsApp Sharing Integration</li>";
echo "<li>✅ Sales Management with filters and edit/delete</li>";
echo "<li>✅ Database rollback on errors</li>";
echo "<li>✅ Stock validation and low-stock alerts</li>";
echo "</ul>";

echo "<h3>Usage Instructions:</h3>";
echo "<ol>";
echo "<li>Open <a href='billing_advanced.php'>Advanced Billing System</a></li>";
echo "<li>Scan QR codes or search products to add to cart</li>";
echo "<li>Search existing customers or add new ones</li>";
echo "<li>Payment status automatically updates (Green=Paid, Red=Pending)</li>";
echo "<li>Complete sale to update stock and generate receipt</li>";
echo "<li>Use Recent Sales section to manage transactions</li>";
echo "</ol>";
?>
