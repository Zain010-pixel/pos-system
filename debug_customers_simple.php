<?php
// Simple debug version of customers.php to isolate issues
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'models/Customer.php';
require_once 'includes/functions.php';

$customer = new Customer();

// Handle GET actions
$action = $_GET['action'] ?? '';
$edit_id = $_GET['edit'] ?? 0;

if ($action === 'view') {
    $id = intval($_GET['id'] ?? 0);
    if ($id > 0) {
        $customer_data = $customer->getById($id);
        if ($customer_data) {
            echo "<h1>Customer View Test</h1>";
            echo "<p>✅ Found customer: " . htmlspecialchars($customer_data['name']) . "</p>";
            echo "<pre>" . print_r($customer_data, true) . "</pre>";
        } else {
            echo "<p>❌ Customer not found</p>";
        }
    }
    exit;
}

if ($edit_id > 0) {
    $customer_data = $customer->getById($edit_id);
    if ($customer_data) {
        echo "<h1>Edit Mode Test</h1>";
        echo "<p>✅ Edit mode activated for: " . htmlspecialchars($customer_data['name']) . "</p>";
        echo "<p>Session data stored. Modal should open automatically.</p>";
        $_SESSION['edit_customer'] = $customer_data;
    } else {
        echo "<p>❌ Customer not found for edit</p>";
    }
}

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    echo "<h1>POST Test</h1>";
    echo "<p>Action: " . htmlspecialchars($action) . "</p>";
    echo "<p>POST data: <pre>" . print_r($_POST, true) . "</pre></p>";
    
    if ($action === 'update') {
        $id = intval($_POST['id']);
        $data = [
            'name' => sanitizeInput($_POST['name']),
            'phone' => sanitizeInput($_POST['phone'] ?? ''),
            'email' => sanitizeInput($_POST['email'] ?? ''),
            'address' => sanitizeInput($_POST['address'] ?? '')
        ];
        
        echo "<p>Updating customer ID: $id</p>";
        echo "<p>Data: <pre>" . print_r($data, true) . "</pre></p>";
        
        $result = $customer->update($id, $data);
        if ($result['success']) {
            echo "<p>✅ Update successful!</p>";
            unset($_SESSION['edit_customer']);
            echo "<p>✅ Session cleared</p>";
        } else {
            echo "<p>❌ Update failed: " . htmlspecialchars($result['message']) . "</p>";
        }
    }
    exit;
}

// Show customer list
echo "<h1>Customer List Test</h1>";
$result = $customer->getAll(1, 10);
if (!empty($result['customers'])) {
    echo "<p>✅ Found " . count($result['customers']) . " customers</p>";
    echo "<ul>";
    foreach ($result['customers'] as $c) {
        echo "<li><strong>" . htmlspecialchars($c['name']) . "</strong> (ID: " . $c['id'] . ") 
        <a href='?edit=" . $c['id'] . "'>Edit</a> | 
        <a href='?action=view&id=" . $c['id'] . "'>View</a></li>";
    }
    echo "</ul>";
} else {
    echo "<p>❌ No customers found</p>";
}

echo "<hr>";
echo "<p><strong>Debug Info:</strong></p>";
echo "<p>Current URL: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "</p>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session data: <pre>" . print_r($_SESSION, true) . "</pre></p>";
?>
