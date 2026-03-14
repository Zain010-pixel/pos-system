<?php
// Simple MySQL connection test
header('Content-Type: text/plain');

try {
    // Try to connect to MySQL without specifying database
    $conn = new PDO("mysql:host=localhost", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "MySQL connection successful\n";
    
    // Check if manzar_pos database exists
    $stmt = $conn->query("SHOW DATABASES LIKE 'manzar_pos'");
    $dbExists = $stmt->rowCount() > 0;
    
    if ($dbExists) {
        echo "Database 'manzar_pos' exists\n";
    } else {
        echo "Database 'manzar_pos' does not exist\n";
    }
    
    // Show MySQL version
    $version = $conn->query("SELECT VERSION() as version")->fetch(PDO::FETCH_ASSOC);
    echo "MySQL version: " . $version['version'] . "\n";
    
} catch (Exception $e) {
    echo "MySQL connection failed: " . $e->getMessage() . "\n";
    echo "Error code: " . $e->getCode() . "\n";
}
?>
