<?php
require_once 'config/database.php';

$db = new Database();
$conn = $db->getConnection();

try {
    $stmt = $conn->prepare('SELECT id, name FROM customers LIMIT 5');
    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($customers)) {
        echo "No customers found in database. You may need to add some customers first.\n";
    } else {
        echo "Found customers:\n";
        foreach ($customers as $customer) {
            echo "ID: " . $customer['id'] . ", Name: " . $customer['name'] . "\n";
        }
        echo "\nYou can test the view functionality by visiting:\n";
        echo "http://localhost/manzar-pos/customers.php?action=view&id=" . $customers[0]['id'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
