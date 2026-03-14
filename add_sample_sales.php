<?php
require_once 'config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<!DOCTYPE html>
<html>
<head>
    <title>Add Sample Sales Data</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f8fafc; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .status { padding: 15px; border-radius: 6px; margin: 15px 0; font-weight: bold; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #22c55e; }
        .error { background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; }
        .warning { background: #fffbeb; color: #92400e; border: 1px solid #f59e0b; }
        .btn { background: #22c55e; color: white; padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; margin: 10px 5px; text-decoration: none; display: inline-block; }
        .btn:hover { background: #16a34a; }
        h1 { color: #1f2937; text-align: center; }
        .summary { background: #f8fafc; padding: 20px; border-radius: 6px; margin: 20px 0; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>📊 Add Sample Sales Data for Testing Reports</h1>";
    
    // Check current sales count
    $stmt = $conn->query("SELECT COUNT(*) as total FROM sales");
    $currentSalesCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM sale_items");
    $currentItemsCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<div class='status " . ($currentSalesCount > 0 ? 'success' : 'warning') . "'>";
    echo "Current Sales in Database: $currentSalesCount<br>";
    echo "Current Sale Items in Database: $currentItemsCount";
    echo "</div>";
    
    if ($currentSalesCount > 0) {
        echo "<div class='status success'>✅ Sales data already exists! Reports should show data.</div>";
        
        // Show recent sales summary
        $stmt = $conn->query("
            SELECT DATE(created_at) as date, COUNT(*) as sales_count, SUM(total_amount) as total_sales
            FROM sales 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY DATE(created_at)
            ORDER BY date DESC
            LIMIT 5
        ");
        $recentSales = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($recentSales)) {
            echo "<div class='summary'>";
            echo "<h3>📈 Recent Sales Summary (Last 7 Days):</h3>";
            foreach ($recentSales as $sale) {
                echo "<div style='margin: 10px 0; padding: 10px; background: white; border-radius: 4px;'>";
                echo "<strong>Date:</strong> " . $sale['date'] . " | ";
                echo "<strong>Sales:</strong> " . $sale['sales_count'] . " | ";
                echo "<strong>Total:</strong> $" . number_format($sale['total_sales'], 2);
                echo "</div>";
            }
            echo "</div>";
        }
        
        echo "<a href='reports.php' class='btn'>📊 View Reports</a>";
        echo "<a href='index.php' class='btn'>🏠 Back to Dashboard</a>";
        
    } else {
        echo "<div class='status warning'>⚠️ No sales data found. Adding sample data...</div>";
        
        // Get existing products and customers
        $stmt = $conn->query("SELECT id, name, sale_price FROM products LIMIT 10");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $conn->query("SELECT id, name FROM customers LIMIT 5");
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($products)) {
            echo "<div class='error'>❌ No products found. Please add products first.</div>";
            echo "<a href='add_sample_products.php' class='btn'>📦 Add Sample Products</a>";
        } elseif (empty($customers)) {
            echo "<div class='error'>❌ No customers found. Please add customers first.</div>";
            echo "<a href='add_sample_customers.php' class='btn'>👥 Add Sample Customers</a>";
        } else {
            // Generate sample sales for the last 30 days
            $salesAdded = 0;
            $itemsAdded = 0;
            
            for ($day = 29; $day >= 0; $day--) {
                $date = date('Y-m-d H:i:s', strtotime("-$day days"));
                
                // Generate 1-8 sales per day
                $salesCount = rand(1, 8);
                
                for ($i = 0; $i < $salesCount; $i++) {
                    // Random customer (sometimes null for walk-in)
                    $customerId = (rand(1, 10) > 3) ? $customers[array_rand($customers)]['id'] : null;
                    
                    // Random payment method
                    $paymentMethods = ['cash', 'card', 'mobile_payment', 'bank_transfer'];
                    $paymentMethod = $paymentMethods[array_rand($paymentMethods)];
                    
                    // Generate sale items
                    $itemCount = rand(1, 5);
                    $totalAmount = 0;
                    $paidAmount = 0;
                    
                    // Create sale record
                    $stmt = $conn->prepare("
                        INSERT INTO sales (customer_id, total_amount, paid_amount, payment_method, payment_status, created_at)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$customerId, 0, 0, $paymentMethod, 'paid', $date]);
                    $saleId = $conn->lastInsertId();
                    
                    // Add sale items
                    for ($j = 0; $j < $itemCount; $j++) {
                        $product = $products[array_rand($products)];
                        $quantity = rand(1, 5);
                        $unitPrice = $product['sale_price'];
                        
                        $stmt = $conn->prepare("
                            INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, created_at)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$saleId, $product['id'], $quantity, $unitPrice, $date]);
                        
                        $totalAmount += $unitPrice * $quantity;
                        $itemsAdded++;
                    }
                    
                    // Update sale with total amount
                    $paidAmount = $totalAmount; // Fully paid
                    $stmt = $conn->prepare("
                        UPDATE sales SET total_amount = ?, paid_amount = ? WHERE id = ?
                    ");
                    $stmt->execute([$totalAmount, $paidAmount, $saleId]);
                    
                    $salesAdded++;
                }
            }
            
            echo "<div class='status success'>";
            echo "✅ Successfully added $salesAdded sample sales and $itemsAdded sale items!";
            echo "</div>";
            
            echo "<div class='summary'>";
            echo "<h3>📊 Sample Data Summary:</h3>";
            echo "<ul>";
            echo "<li>Sales generated for the last 30 days</li>";
            echo "<li>1-8 sales per day randomly</li>";
            echo "<li>1-5 items per sale</li>";
            echo "<li>Various payment methods: Cash, Card, Mobile Payment, Bank Transfer</li>";
            echo "<li>Mix of regular customers and walk-in customers</li>";
            echo "</ul>";
            echo "</div>";
            
            echo "<a href='reports.php' class='btn'>📊 View Reports</a>";
            echo "<a href='index.php' class='btn'>🏠 Back to Dashboard</a>";
        }
    }
    
    echo "</div></body></html>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Error: " . $e->getMessage() . "</div>";
}
?>
