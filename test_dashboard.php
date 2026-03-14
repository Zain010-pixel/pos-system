<?php
require_once 'includes/config.php';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>Direct Database Test</h1>";
    
    // Test 1: Check if there are any sales at all
    echo "<h2>1. Total Sales Count</h2>";
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total sales records: {$result['count']}</p>";
    
    if ($result['count'] == 0) {
        echo "<p><strong>NO SALES DATA FOUND!</strong> You need to create some sales first.</p>";
        echo "<p>Please create a test sale first, then check the dashboard.</p>";
        exit;
    }
    
    // Test 2: Show sample sales data
    echo "<h2>2. Sample Sales Data</h2>";
    $stmt = $conn->prepare("SELECT * FROM sales LIMIT 3");
    $stmt->execute();
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1'>";
    echo "<tr>";
    foreach ($sales[0] as $key => $value) {
        echo "<th>$key</th>";
    }
    echo "</tr>";
    foreach ($sales as $sale) {
        echo "<tr>";
        foreach ($sale as $key => $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    
    // Test 3: Check sale_items
    echo "<h2>3. Sale Items Data</h2>";
    $stmt = $conn->prepare("SELECT * FROM sale_items LIMIT 5");
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($items) {
        echo "<table border='1'>";
        echo "<tr>";
        foreach ($items[0] as $key => $value) {
            echo "<th>$key</th>";
        }
        echo "</tr>";
        foreach ($items as $item) {
            echo "<tr>";
            foreach ($item as $key => $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No sale items found</p>";
    }
    
    // Test 4: Calculate total from sale_items
    echo "<h2>4. Calculate Total from Sale Items</h2>";
    $stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT si.sale_id) as sale_count,
            SUM(si.quantity) as total_items,
            COALESCE(SUM(si.unit_price * si.quantity), 0) as total_amount
        FROM sale_items si
    ");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p>Sale Count: {$result['sale_count']}</p>";
    echo "<p>Total Items Sold: {$result['total_items']}</p>";
    echo "<p>Total Amount: {$result['total_amount']}</p>";
    
    // Test 5: Today's sales from sale_items
    echo "<h2>5. Today's Sales from Sale Items</h2>";
    $stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT si.sale_id) as today_count,
            COALESCE(SUM(si.unit_price * si.quantity), 0) as today_total
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.id
        WHERE DATE(s.created_at) = CURDATE()
    ");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p>Today's Count: {$result['today_count']}</p>";
    echo "<p>Today's Total: {$result['today_total']}</p>";
    
    // Test 6: Try different price columns
    echo "<h2>6. Test Different Price Columns</h2>";
    $priceColumns = ['unit_price', 'price', 'cost_price', 'selling_price'];
    foreach ($priceColumns as $col) {
        try {
            $stmt = $conn->prepare("SELECT COALESCE(SUM($col * quantity), 0) as total FROM sale_items WHERE $col IS NOT NULL");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<p>$col column total: {$result['total']}</p>";
        } catch (Exception $e) {
            echo "<p>$col column: ERROR</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<h1>Error</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
