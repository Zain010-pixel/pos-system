<?php
require_once 'includes/config.php';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>Sales Table Debug</h1>";
    
    // Check if sales table exists
    echo "<h2>1. Sales Table Structure</h2>";
    $stmt = $conn->prepare("DESCRIBE sales");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    foreach ($columns as $col) {
        echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Null']}</td><td>{$col['Key']}</td></tr>";
    }
    echo "</table>";
    
    // Check total records
    echo "<h2>2. Total Records</h2>";
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM sales");
    $stmt->execute();
    $total = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total records: {$total['total']}</p>";
    
    // Show sample data
    echo "<h2>3. Sample Data (First 5 records)</h2>";
    $stmt = $conn->prepare("SELECT * FROM sales LIMIT 5");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($data) {
        echo "<table border='1'><tr>";
        foreach ($data[0] as $key => $value) {
            echo "<th>$key</th>";
        }
        echo "</tr>";
        foreach ($data as $row) {
            echo "<tr>";
            foreach ($row as $key => $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No data found in sales table</p>";
    }
    
    // Check today's sales
    echo "<h2>4. Today's Sales</h2>";
    $stmt = $conn->prepare("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM sales WHERE DATE(created_at) = CURDATE()");
    $stmt->execute();
    $today = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Today's count: {$today['count']}</p>";
    echo "<p>Today's total: {$today['total']}</p>";
    
    // Try different column names
    echo "<h2>5. Testing Different Column Names</h2>";
    $possibleColumns = ['total_amount', 'total', 'amount', 'grand_total', 'final_total'];
    foreach ($possibleColumns as $col) {
        try {
            $stmt = $conn->prepare("SELECT COALESCE(SUM($col), 0) as sum_val FROM sales");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            echo "<p>$col: {$result['sum_val']}</p>";
        } catch (Exception $e) {
            echo "<p>$col: ERROR - " . $e->getMessage() . "</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<h1>Error</h1>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>
