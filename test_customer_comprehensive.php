<?php
// Comprehensive test for customer functionality
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Customer Edit Functionality Test</h1>";

// Test 1: Database Connection
echo "<h2>Test 1: Database Connection</h2>";
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    if ($conn) {
        echo "✅ Database connection successful<br>";
    } else {
        echo "❌ Database connection failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 2: Customer Model
echo "<h2>Test 2: Customer Model</h2>";
try {
    require_once 'models/Customer.php';
    $customer = new Customer();
    echo "✅ Customer model loaded<br>";
    
    // Get a sample customer
    $result = $customer->getAll(1, 5);
    if (!empty($result['customers'])) {
        $sample_customer = $result['customers'][0];
        echo "✅ Found customer: " . htmlspecialchars($sample_customer['name']) . " (ID: " . $sample_customer['id'] . ")<br>";
        
        // Test getById
        $customer_data = $customer->getById($sample_customer['id']);
        if ($customer_data) {
            echo "✅ getById() works for customer ID " . $sample_customer['id'] . "<br>";
            echo "<pre>" . print_r($customer_data, true) . "</pre>";
        } else {
            echo "❌ getById() failed for customer ID " . $sample_customer['id'] . "<br>";
        }
    } else {
        echo "❌ No customers found in database<br>";
    }
} catch (Exception $e) {
    echo "❌ Customer model error: " . $e->getMessage() . "<br>";
}

// Test 3: Session
echo "<h2>Test 3: Session</h2>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
echo "Session status: " . session_status() . "<br>";
echo "Session ID: " . session_id() . "<br>";

// Test 4: API Endpoint
echo "<h2>Test 4: API Endpoint</h2>";
$api_url = 'http://localhost/manzar-pos/api/customers.php?id=1';
echo "Testing API: $api_url<br>";

$context = stream_context_create([
    'http' => [
        'header' => "X-Requested-With: XMLHttpRequest\r\n",
        'method' => 'GET'
    ]
]);

$response = file_get_contents($api_url, false, $context);
if ($response) {
    echo "✅ API Response received:<br>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
    
    $data = json_decode($response, true);
    if ($data && isset($data['success'])) {
        echo "✅ API returns valid JSON<br>";
    } else {
        echo "❌ API returns invalid JSON<br>";
    }
} else {
    echo "❌ No response from API<br>";
    echo "Check if:<br>";
    echo "- Apache is running<br>";
    echo "- URL is correct<br>";
    echo "- No .htaccess blocking<br>";
}

// Test 5: File Paths
echo "<h2>Test 5: File Paths</h2>";
$files_to_check = [
    'customers.php',
    'api/customers.php',
    'models/Customer.php',
    'includes/functions.php',
    'includes/auth.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists<br>";
    } else {
        echo "❌ $file missing<br>";
    }
}

echo "<h2>Test 6: Current Request Info</h2>";
echo "Current URL: " . ($_SERVER['REQUEST_URI'] ?? 'Not available') . "<br>";
echo "HTTP Host: " . ($_SERVER['HTTP_HOST'] ?? 'Not available') . "<br>";
echo "Request Method: " . ($_SERVER['REQUEST_METHOD'] ?? 'Not available') . "<br>";
echo "Script Name: " . ($_SERVER['SCRIPT_NAME'] ?? 'Not available') . "<br>";
?>
