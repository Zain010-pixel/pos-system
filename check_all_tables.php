<?php
require_once 'config/database.php';

echo "<h2>Checking All Database Tables</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get all tables
    $stmt = $conn->prepare("SHOW TABLES");
    $stmt->execute();
    $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>All Tables in Database:</h3>";
    echo "<table border='1'><tr><th>Table Name</th></tr>";
    foreach ($tables as $table) {
        $tableName = array_values($table)[0];
        echo "<tr><td><strong>" . $tableName . "</strong></td></tr>";
    }
    echo "</table>";
    
    // Check specifically for activity_logs or similar tables
    echo "<h3>Looking for Activity/Log Tables:</h3>";
    $logTables = ['activity_logs', 'activity_log', 'logs', 'log', 'audit_logs', 'audit_log'];
    
    foreach ($logTables as $logTable) {
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$logTable]);
        $exists = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($exists) {
            echo "<p style='color: green;'>✅ Found: " . $logTable . "</p>";
            
            // Show structure
            $stmt = $conn->prepare("DESCRIBE " . $logTable);
            $stmt->execute();
            $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<table border='1'><tr><th>Field</th><th>Type</th></tr>";
            foreach ($columns as $col) {
                echo "<tr><td>" . $col['Field'] . "</td><td>" . $col['Type'] . "</td></tr>";
            }
            echo "</table>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
