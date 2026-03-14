<?php
// Simple database test without config
$host = 'localhost';
$dbname = 'manzar_pos'; // Change this if your database name is different
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>Database Test - No Config Required</h1>";
    
    // Test 1: Check if there are any sales at all
    echo "<h2>1. Total Sales Count</h2>";
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total sales records: {$result['count']}</p>";
    
    if ($result['count'] == 0) {
        echo "<p><strong>NO SALES DATA FOUND!</strong></p>";
        echo "<p>You need to create some sales first using the sale page.</p>";
        echo "<p>Go to: <a href='sale_clean.php'>Create a Sale</a></p>";
        exit;
    }
    
    // Test 2: Calculate total from sale_items
    echo "<h2>2. Calculate Total from Sale Items</h2>";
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
    echo "<p><strong>Total Amount: {$result['total_amount']}</strong></p>";
    
    // Test 3: Today's sales
    echo "<h2>3. Today's Sales</h2>";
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
    echo "<p><strong>Today's Total: {$result['today_total']}</strong></p>";
    
    echo "<h2>4. Dashboard Should Show:</h2>";
    echo "<p><strong>Total Revenue: {$result['total_amount']}</strong></p>";
    echo "<p><strong>Total Profit: " . ($result['total_amount'] * 0.2) . "</strong></p>";
    echo "<p><strong>Today's Sales: {$result['today_total']}</strong></p>";
    
} catch (Exception $e) {
    echo "<h1>Database Connection Error</h1>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database connection details.</p>";
}
?>
