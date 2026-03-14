<?php
require_once 'config/database.php';

try {
    echo "Attempting database connection...<br>";
    $database = new Database();
    $conn = $database->getConnection();
    echo "Database connection successful!<br>";
    echo "Connection object: " . print_r($conn, true);
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage();
}
?>
