<?php
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Test Data Verification</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f8fafc; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .status { padding: 15px; border-radius: 6px; margin: 15px 0; font-weight: bold; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #22c55e; }
        .error { background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; }
        .warning { background: #fffbeb; color: #92400e; border: 1px solid #f59e0b; }
        .info { background: #eff6ff; color: #1e40af; border: 1px solid #3b82f6; }
        .btn { background: #22c55e; color: white; padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; margin: 10px 5px; text-decoration: none; display: inline-block; }
        .btn:hover { background: #16a34a; }
        .btn.danger { background: #ef4444; }
        .btn.danger:hover { background: #dc2626; }
        .btn.warning { background: #f59e0b; }
        .btn.warning:hover { background: #d97706; }
        h1 { color: #1f2937; text-align: center; margin-bottom: 30px; }
        .section { margin: 20px 0; padding: 20px; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .section h3 { color: #1f2937; margin-top: 0; }
        .item-list { max-height: 200px; overflow-y: auto; border: 1px solid #e2e8f0; padding: 10px; background: white; }
        .item { padding: 8px; border-bottom: 1px solid #f1f5f9; font-size: 14px; }
        .item:last-child { border-bottom: none; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin: 20px 0; }
        .product-card { background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; }
        .product-name { font-weight: bold; color: #1f2937; margin-bottom: 5px; }
        .product-details { color: #6b7280; font-size: 14px; }
        .product-price { font-size: 18px; font-weight: bold; color: #059669; }
        .stock-status { padding: 4px 8px; border-radius: 4px; font-size: 12px; margin-top: 10px; }
        .in-stock { background: #dcfce7; color: #166534; }
        .low-stock { background: #fef3c7; color: #92400e; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🧪 Test Data Verification</h1>
        
        <?php
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            if (!$conn) {
                echo "<div class ='status error'>❌ Database Connection Failed</div>";
                exit;
            }
            
            // Check each table
            $tables = array(
                'users' => array('name' => 'Users', 'icon' => '👤'),
                'suppliers' => array('name' => 'Suppliers', 'icon' => '🏢'),
                'products' => array('name' => 'Products', 'icon' => '📦'),
                'customers' => array('name' => 'Customers', 'icon' => '👥'),
                'customer_loyalty' => array('name' => 'Customer Loyalty', 'icon' => '⭐'),
                'loyalty_transactions' => array('name' => 'Loyalty Transactions', 'icon' => '💳'),
                'invoices' => array('name' => 'Invoices', 'icon' => '🧾'),
                'invoice_items' => array('name' => 'Invoice Items', 'icon' => '�'),
                'stock_logs' => array('name' => 'Stock Logs', 'icon' => '�'),
                'expenses' => array('name' => 'Expenses', 'icon' => '💰')
            );
            
            foreach ($tables as $table => $info) {
                $stmt = $conn->query("SELECT COUNT(*) as total FROM $table");
                $count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                
                $statusClass = $count > 0 ? 'success' : 'warning';
                $statusText = $count > 0 ? "✅ $count records found" : "⚠️ No records found";
                
                echo "<div class='section'>";
                echo "<h3>{$info['icon']} {$info['name']}</h3>";
                echo "<div class='status $statusClass'>$statusText</div>";
                
                if ($count > 0 && $table === 'products') {
                    // Show sample products
                    $stmt = $conn->query("SELECT id, name, product_code, barcode, sale_price, stock FROM products ORDER BY id LIMIT 6");
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    echo "<div class='product-grid'>";
                    foreach ($products as $product) {
                        $stockStatus = $product['stock'] > 5 ? 'in-stock' : 'low-stock';
                        $stockText = $product['stock'] > 5 ? 'In Stock' : 'Low Stock';
                        
                        echo "<div class='product-card'>";
                        echo "<div class='product-name'>" . htmlspecialchars($product['name']) . "</div>";
                        echo "<div class='product-details'>";
                        echo "<div>Code: " . htmlspecialchars($product['product_code']) . "</div>";
                        echo "<div>Barcode: " . htmlspecialchars($product['barcode'] ?? 'N/A') . "</div>";
                        echo "<div>Price: <span class='product-price'>$" . number_format($product['sale_price'], 2) . "</span></div>";
                        echo "<div class='stock-status $stockStatus'>$stockText: " . $product['stock'] . "</div>";
                        echo "</div>";
                        echo "</div>";
                    }
                    echo "</div>";
                }
                
                echo "</div>";
            }
            
            echo "<div class='section success'>";
            echo "<h3>🚀 Testing Instructions</h3>";
            echo "<p><strong>Now you can test the billing page with real data!</strong></p>";
            echo "<ol>";
            echo "<li><strong>1. Open Billing Page:</strong> <a href='billing.php' class='btn'>🛒 Go to Billing</a></li>";
            echo "<li><strong>2. Test Product Search:</strong> Type 'laptop' or 'mouse' in search box</li>";
            echo "<li><strong>3. Test Barcode:</strong> Use barcodes like 'LP150001', 'WM001', 'KB001'</li>";
            echo "<li><strong>4. Add to Cart:</strong> Click on any product to add it to cart</li>";
            echo "<li><strong>5. Test Complete Sale:</strong> Complete the checkout process</li>";
            echo "<li><strong>6. Test WhatsApp:</strong> Send bill to customer WhatsApp</li>";
            echo "</ol>";
            echo "</div>";
            
            echo "<div class='section info'>";
            echo "<h3>📱 Sample Customer Data for WhatsApp Testing</h3>";
            echo "<div class='item-list'>";
            
            $stmt = $conn->query("SELECT id, name, phone FROM customers LIMIT 4");
            $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($customers as $customer) {
                echo "<div class='item'>";
                echo "<strong>Name:</strong> " . htmlspecialchars($customer['name']) . "<br>";
                echo "<strong>Phone:</strong> " . htmlspecialchars($customer['phone']) . "<br>";
                echo "<strong>Test:</strong> Select this customer and try WhatsApp billing";
                echo "</div>";
            }
            
            echo "</div></div>";
            
        } catch (Exception $e) {
            echo "<div class='status error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
        ?>
    </div>
</body>
</html>
