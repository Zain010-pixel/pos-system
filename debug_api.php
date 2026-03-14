<?php
// Debug API functionality
require_once 'config/database.php';
require_once 'models/Customer.php';
require_once 'includes/functions.php';

echo "<h2>API Debug Test</h2>";

try {
    $customer = new Customer();
    
    // Test 1: Check if we can get all customers
    echo "<h3>Test 1: Get All Customers</h3>";
    $all_customers = $customer->getAll(1, 10);
    if (!empty($all_customers['customers'])) {
        echo "<p>✅ Found " . count($all_customers['customers']) . " customers</p>";
        echo "<p>First customer ID: " . $all_customers['customers'][0]['id'] . "</p>";
        $test_id = $all_customers['customers'][0]['id'];
    } else {
        echo "<p>❌ No customers found</p>";
        exit;
    }
    
    // Test 2: Test getById method
    echo "<h3>Test 2: Get Customer by ID</h3>";
    $result = $customer->getById($test_id);
    if ($result) {
        echo "<p>✅ Customer found:</p>";
        echo "<pre>" . print_r($result, true) . "</pre>";
        
        // Test 3: Test JSON response format
        echo "<h3>Test 3: JSON Response Format</h3>";
        $json_response = ['success' => true, 'customer' => $result];
        echo "<p>JSON that should be returned:</p>";
        echo "<pre>" . json_encode($json_response, JSON_PRETTY_PRINT) . "</pre>";
    } else {
        echo "<p>❌ Customer not found with ID: $test_id</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>
