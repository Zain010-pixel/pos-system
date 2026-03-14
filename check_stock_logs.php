<?php
require_once 'config/database.php';

echo "<h2>Checking Stock Logs Table Structure</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if stock_logs table exists
    $stmt = $conn->prepare("SHOW TABLES LIKE 'stock_logs'");
    $stmt->execute();
    $tableExists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($tableExists) {
        echo "<p style='color: green;'>✅ Stock logs table exists</p>";
        
        // Get table structure
        $stmt = $conn->prepare("DESCRIBE stock_logs");
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Stock Logs Table Columns:</h3>";
        echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td><strong>" . $col['Field'] . "</strong></td>";
            echo "<td>" . $col['Type'] . "</td>";
            echo "<td>" . $col['Null'] . "</td>";
            echo "<td>" . $col['Key'] . "</td>";
            echo "<td>" . ($col['Default'] ?: 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check sample data
        $stmt = $conn->prepare("SELECT * FROM stock_logs LIMIT 3");
        $stmt->execute();
        $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Sample Stock Logs Data:</h3>";
        if (!empty($samples)) {
            echo "<table border='1'>";
            echo "<tr>";
            foreach (array_keys($samples[0]) as $key) {
                echo "<th>" . $key . "</th>";
            }
            echo "</tr>";
            foreach ($samples as $sample) {
                echo "<tr>";
                foreach ($sample as $value) {
                    echo "<td>" . ($value !== null ? htmlspecialchars($value) : 'NULL') . "</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No data in stock_logs table</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Stock logs table does not exist</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
