<?php
require_once 'config/database.php';

echo "<h2>Checking Products Table Structure</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if products table exists
    $stmt = $conn->prepare("SHOW TABLES LIKE 'products'");
    $stmt->execute();
    $tableExists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($tableExists) {
        echo "<p style='color: green;'>✅ Products table exists</p>";
        
        // Get table structure
        $stmt = $conn->prepare("DESCRIBE products");
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Products Table Columns:</h3>";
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
        $stmt = $conn->prepare("SELECT * FROM products LIMIT 3");
        $stmt->execute();
        $samples = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Sample Products Data:</h3>";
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
            echo "<p>No data in products table</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Products table does not exist</p>";
    }
    
    // Also check sale_items table structure
    echo "<h3>Sale_Items Table Structure:</h3>";
    $stmt = $conn->prepare("DESCRIBE sale_items");
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    foreach ($columns as $col) {
        echo "<tr><td>" . $col['Field'] . "</td><td>" . $col['Type'] . "</td><td>" . $col['Null'] . "</td><td>" . $col['Key'] . "</td></tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
