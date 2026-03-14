<?php
session_start();
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Populate Sample Data</title>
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
        .progress { width: 100%; height: 20px; background: #e5e7eb; border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .progress-bar { height: 100%; background: linear-gradient(90deg, #3b82f6, #06b6d4); transition: width 0.3s; }
        h1 { color: #1f2937; text-align: center; margin-bottom: 30px; }
        .section { margin: 20px 0; padding: 20px; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .section h3 { color: #1f2937; margin-top: 0; }
        .item-list { max-height: 300px; overflow-y: auto; border: 1px solid #e2e8f0; padding: 10px; background: white; }
        .item { padding: 5px; border-bottom: 1px solid #f1f5f9; }
        .item:last-child { border-bottom: none; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🎲 Populate Sample Data for Testing</h1>
        
        <div id='status' class='info'>
            🔄 Initializing database and preparing to add sample data...
        </div>";
        
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            if (!$conn) {
                throw new Exception("Database connection failed");
            }
            
            echo "<script>
                document.getElementById('status').className = 'status success';
                document.getElementById('status').innerHTML = '✅ Database connected successfully!';
            </script>";
            
            // Get current counts before adding
            $currentCounts = [];
            $tables = ['users', 'suppliers', 'products', 'customers', 'invoices', 'invoice_items', 'stock_logs', 'expenses'];
            
            foreach ($tables as $table) {
                $stmt = $conn->query("SELECT COUNT(*) as total FROM $table");
                $currentCounts[$table] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            }
            
            echo "<div class='section'>";
            echo "<h3>📊 Current Database Status</h3>";
            echo "<div class='item-list'>";
            foreach ($currentCounts as $table => $count) {
                echo "<div class='item'><strong>$table:</strong> $count records</div>";
            }
            echo "</div></div>";
            
            // Add sample data
            echo "<div class='section'>";
            echo "<h3>🎯 Adding Sample Data</h3>";
            
            $progress = 0;
            $totalSteps = 6;
            
            // Step 1: Add Suppliers
            echo "<script>
                document.getElementById('status').innerHTML = '📦 Adding suppliers... ($progress/$totalSteps)';
                document.querySelector('.progress-bar').style.width = '" . round(($progress / $totalSteps) * 100) . "%';
            </script>";
            
            $suppliers = [
                ['name' => 'Tech Suppliers Inc', 'phone' => '+92 300 1234567', 'email' => 'info@techsuppliers.com', 'address' => '123 Tech Street, Karachi'],
                ['name' => 'Computer World', 'phone' => '+92 300 9876543', 'email' => 'sales@computerworld.com', 'address' => '456 Computer Ave, Lahore'],
                ['name' => 'Gadget Zone', 'phone' => '+92 300 5555555', 'email' => 'contact@gadgetzone.com', 'address' => '789 Gadget Road, Islamabad']
            ];
            
            foreach ($suppliers as $supplier) {
                $stmt = $conn->prepare("INSERT INTO suppliers (name, phone, email, address) VALUES (?, ?, ?, ?)");
                $stmt->execute([$supplier['name'], $supplier['phone'], $supplier['email'], $supplier['address']]);
            }
            $progress++;
            
            // Step 2: Add Products
            echo "<script>
                document.getElementById('status').innerHTML = '📦 Adding products... ($progress/$totalSteps)';
                document.querySelector('.progress-bar').style.width = '" . round(($progress / $totalSteps) * 100) . "%';
            </script>";
            
            $products = [
                ['name' => 'Laptop Pro 15"', 'category' => 'Laptops', 'cost_price' => 800.00, 'sale_price' => 999.99, 'stock' => 15, 'low_stock_threshold' => 3, 'supplier_id' => 1, 'barcode' => 'LP150001', 'image' => 'laptop.jpg'],
                ['name' => 'Gaming Desktop PC', 'category' => 'Computers', 'cost_price' => 600.00, 'sale_price' => 799.99, 'stock' => 8, 'low_stock_threshold' => 2, 'supplier_id' => 1, 'barcode' => 'GD001', 'image' => 'desktop.jpg'],
                ['name' => 'Wireless Mouse', 'category' => 'Accessories', 'cost_price' => 15.00, 'sale_price' => 24.99, 'stock' => 25, 'low_stock_threshold' => 5, 'supplier_id' => 2, 'barcode' => 'WM001', 'image' => 'mouse.jpg'],
                ['name' => 'Mechanical Keyboard', 'category' => 'Accessories', 'cost_price' => 25.00, 'sale_price' => 39.99, 'stock' => 18, 'low_stock_threshold' => 4, 'supplier_id' => 2, 'barcode' => 'KB001', 'image' => 'keyboard.jpg'],
                ['name' => '24" Monitor', 'category' => 'Displays', 'cost_price' => 180.00, 'sale_price' => 249.99, 'stock' => 12, 'low_stock_threshold' => 2, 'supplier_id' => 3, 'barcode' => 'MN2401', 'image' => 'monitor.jpg'],
                ['name' => 'USB Webcam HD', 'category' => 'Accessories', 'cost_price' => 30.00, 'sale_price' => 49.99, 'stock' => 20, 'low_stock_threshold' => 5, 'supplier_id' => 3, 'barcode' => 'WC001', 'image' => 'webcam.jpg'],
                ['name' => 'Office Chair', 'category' => 'Furniture', 'cost_price' => 80.00, 'sale_price' => 119.99, 'stock' => 10, 'low_stock_threshold' => 2, 'supplier_id' => 1, 'barcode' => 'OC001', 'image' => 'chair.jpg'],
                ['name' => 'Printer Ink Set', 'category' => 'Office Supplies', 'cost_price' => 25.00, 'sale_price' => 39.99, 'stock' => 30, 'low_stock_threshold' => 8, 'supplier_id' => 2, 'barcode' => 'PR001', 'image' => 'printer.jpg']
            ];
            
            foreach ($products as $product) {
                $stmt = $conn->prepare("INSERT INTO products (product_code, name, category, cost_price, sale_price, stock, low_stock_threshold, supplier_id, barcode, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    'PROD' . str_pad($product['supplier_id'] . $product['name'], 4, '0', STR_PAD_LEFT),
                    $product['name'],
                    $product['category'],
                    $product['cost_price'],
                    $product['sale_price'],
                    $product['stock'],
                    $product['low_stock_threshold'],
                    $product['supplier_id'],
                    $product['barcode'],
                    $product['image']
                ]);
            }
            $progress++;
            
            // Step 3: Add Customers
            echo "<script>
                document.getElementById('status').innerHTML = '👥 Adding customers... ($progress/$totalSteps)';
                document.querySelector('.progress-bar').style.width = '" . round(($progress / $totalSteps) * 100) . "%';
            </script>";
            
            $customers = [
                ['name' => 'John Doe', 'email' => 'john.doe@email.com', 'phone' => '+92 300 1234567', 'address' => '123 Main Street, Karachi', 'gst_number' => 'GST123456789'],
                ['name' => 'Jane Smith', 'email' => 'jane.smith@email.com', 'phone' => '+92 300 9876543', 'address' => '456 Oak Avenue, Lahore', 'gst_number' => 'GST987654321'],
                ['name' => 'Ahmed Khan', 'email' => 'ahmed.khan@email.com', 'phone' => '+92 300 5555555', 'address' => '789 Business Center, Islamabad', 'gst_number' => 'GST456789123'],
                ['name' => 'Sara Ali', 'email' => 'sara.ali@email.com', 'phone' => '+92 300 7777777', 'address' => '321 Commerce Street, Karachi', 'gst_number' => 'GST789123456'],
                ['name' => 'Muhammad Raza', 'email' => 'muhammad.raza@email.com', 'phone' => '+92 300 9999999', 'address' => '654 Market Road, Lahore', 'gst_number' => 'GST321654987']
            ];
            
            foreach ($customers as $customer) {
                $stmt = $conn->prepare("INSERT INTO customers (name, email, phone, address, gst_number) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$customer['name'], $customer['email'], $customer['phone'], $customer['address'], $customer['gst_number']]);
            }
            $progress++;
            
            // Step 4: Add Sample Expenses
            echo "<script>
                document.getElementById('status').innerHTML = '💰 Adding expenses... ($progress/$totalSteps)';
                document.querySelector('.progress-bar').style.width = '" . round(($progress / $totalSteps) * 100) . "%';
            </script>";
            
            $expenses = [
                ['category' => 'Rent', 'amount' => 5000.00, 'description' => 'Monthly office rent', 'expense_date' => date('Y-m-d', strtotime('-30 days'))],
                ['category' => 'Utilities', 'amount' => 800.00, 'description' => 'Electricity and internet bill', 'expense_date' => date('Y-m-d', strtotime('-25 days'))],
                ['category' => 'Salaries', 'amount' => 3500.00, 'description' => 'Staff salaries', 'expense_date' => date('Y-m-d', strtotime('-1 days'))],
                ['category' => 'Marketing', 'amount' => 500.00, 'description' => 'Online advertising campaigns', 'expense_date' => date('Y-m-d', strtotime('-15 days'))],
                ['category' => 'Office Supplies', 'amount' => 200.00, 'description' => 'Stationery and supplies', 'expense_date' => date('Y-m-d', strtotime('-10 days'))],
                ['category' => 'Maintenance', 'amount' => 300.00, 'description' => 'Computer maintenance and repairs', 'expense_date' => date('Y-m-d', strtotime('-5 days'))]
            ];
            
            foreach ($expenses as $expense) {
                $stmt = $conn->prepare("INSERT INTO expenses (category, amount, description, expense_date) VALUES (?, ?, ?, ?)");
                $stmt->execute([$expense['category'], $expense['amount'], $expense['description'], $expense['expense_date']]);
            }
            $progress++;
            
            // Step 5: Add Stock Logs
            echo "<script>
                document.getElementById('status').innerHTML = '📋 Adding stock logs... ($progress/$totalSteps)';
                document.querySelector('.progress-bar').style.width = '" . round(($progress / $totalSteps) * 100) . "%';
            </script>";
            
            // Add some stock movement logs
            $stockLogs = [
                ['product_id' => 1, 'type' => 'initial', 'quantity' => 15, 'reference' => 'Initial stock', 'created_at' => date('Y-m-d H:i:s', strtotime('-60 days'))],
                ['product_id' => 2, 'type' => 'sale', 'quantity' => -2, 'reference' => 'Sold to customer', 'created_at' => date('Y-m-d H:i:s', strtotime('-45 days'))],
                ['product_id' => 3, 'type' => 'sale', 'quantity' => -1, 'reference' => 'Sold to customer', 'created_at' => date('Y-m-d H:i:s', strtotime('-30 days'))],
                ['product_id' => 4, 'type' => 'purchase', 'quantity' => 10, 'reference' => 'New stock purchase', 'created_at' => date('Y-m-d H:i:s', strtotime('-15 days'))],
                ['product_id' => 5, 'type' => 'adjustment', 'quantity' => 2, 'reference' => 'Stock adjustment', 'created_at' => date('Y-m-d H:i:s', strtotime('-7 days'))]
            ];
            
            foreach ($stockLogs as $log) {
                $stmt = $conn->prepare("INSERT INTO stock_logs (product_id, type, quantity, reference, created_at) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$log['product_id'], $log['type'], $log['quantity'], $log['reference'], $log['created_at']]);
            }
            $progress++;
            
            // Step 6: Add Sample Invoices
            echo "<script>
                document.getElementById('status').innerHTML = '🧾 Adding sample invoices... ($progress/$totalSteps)';
                document.querySelector('.progress-bar').style.width = '" . round(($progress / $totalSteps) * 100) . "%';
            </script>";
            
            // Create some sample invoices
            $invoices = [
                ['customer_id' => 1, 'subtotal' => 999.99, 'discount' => 50.00, 'tax' => 90.00, 'total' => 1039.99, 'profit' => 199.99, 'created_at' => date('Y-m-d H:i:s', strtotime('-20 days'))],
                ['customer_id' => 2, 'subtotal' => 1149.97, 'discount' => 100.00, 'tax' => 104.99, 'total' => 1154.96, 'profit' => 329.97, 'created_at' => date('Y-m-d H:i:s', strtotime('-10 days'))],
                ['customer_id' => 3, 'subtotal' => 749.97, 'discount' => 0.00, 'tax' => 67.49, 'total' => 817.46, 'profit' => 249.97, 'created_at' => date('Y-m-d H:i:s', strtotime('-5 days'))]
            ];
            
            foreach ($invoices as $index => $invoice) {
                // Generate invoice number
                $invoiceNumber = 'INV-' . date('Y') . '-' . str_pad(($index + 1), 4, '0', STR_PAD_LEFT);
                
                $stmt = $conn->prepare("INSERT INTO invoices (invoice_number, customer_id, subtotal, discount, tax, total, profit, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$invoiceNumber, $invoice['customer_id'], $invoice['subtotal'], $invoice['discount'], $invoice['tax'], $invoice['total'], $invoice['profit'], $invoice['created_at']]);
                
                $invoiceId = $conn->lastInsertId();
                
                // Add invoice items
                $items = [[1, 2], [3, 4], [5, 6], [7, 8, 9]];
                foreach ($items[$index] as $itemId) {
                    $stmt = $conn->prepare("INSERT INTO invoice_items (invoice_id, product_id, quantity, price, cost_price, total) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$invoiceId, $itemId, 1, 25.00, 15.00, 25.00]);
                }
            }
            
            echo "</div>";
            
            // Get final counts
            $finalCounts = [];
            foreach ($tables as $table) {
                $stmt = $conn->query("SELECT COUNT(*) as total FROM $table");
                $finalCounts[$table] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            }
            
            echo "<script>
                document.getElementById('status').innerHTML = '✅ Sample data population completed!';
                document.querySelector('.progress-bar').style.width = '100%';
            </script>";
            
            echo "<div class='section'>";
            echo "<h3>🎉 Data Population Results</h3>";
            echo "<div class='item-list'>";
            
            foreach ($tables as $table) {
                $before = $currentCounts[$table] ?? 0;
                $after = $finalCounts[$table] ?? 0;
                $added = $after - $before;
                
                $statusClass = $added > 0 ? 'success' : 'warning';
                echo "<div class='item'><strong>$table:</strong> $before → $after (Added: $added)</div>";
            }
            
            echo "</div></div>";
            
            echo "<div class='section success'>";
            echo "<h3>🚀 Ready for Testing!</h3>";
            echo "<p><strong>Database now populated with:</strong></p>";
            echo "<ul>";
            echo "<li>✅ <strong>Suppliers:</strong> " . count($suppliers) . " companies</li>";
            echo "<li>✅ <strong>Products:</strong> " . count($products) . " items with stock</li>";
            echo "<li>✅ <strong>Customers:</strong> " . count($customers) . " customers</li>";
            echo "<li>✅ <strong>Expenses:</strong> " . count($expenses) . " records</li>";
            echo "<li>✅ <strong>Stock Logs:</strong> " . count($stockLogs) . " movements</li>";
            echo "<li>✅ <strong>Invoices:</strong> " . count($invoices) . " transactions</li>";
            echo "</ul>";
            
            echo "<div style='text-align: center; margin-top: 30px;'>";
            echo "<a href='billing.php' class='btn'>🛒 Test Billing Page</a>";
            echo "<a href='products.php' class='btn'>📦 Manage Products</a>";
            echo "<a href='customers.php' class='btn'>👥 Manage Customers</a>";
            echo "<a href='expenses.php' class='btn'>💰 View Expenses</a>";
            echo "<a href='reports.php' class='btn'>📊 View Reports</a>";
            echo "</div>";
            
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='status error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
            echo "<div style='background: #f8fafc; padding: 15px; border-radius: 6px; margin: 10px 0; font-family: monospace;'>";
            echo "Error in file: " . htmlspecialchars($e->getFile()) . "<br>";
            echo "Line: " . htmlspecialchars($e->getLine()) . "<br>";
            echo "Trace: " . htmlspecialchars($e->getTraceAsString()) . "</div>";
        }
        
        echo "</div>";
        echo "<div class='progress'>
            <div class='progress-bar' style='width: 0%'></div>
        </div>";
    ?>
</body>
</html>
