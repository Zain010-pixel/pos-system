<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in output

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/auth.php';

// Check authentication more gracefully
try {
    $auth = new Auth();
    if (!$auth->isLoggedIn()) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit;
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Auth error: ' . $e->getMessage()]);
    exit;
}

header('Content-Type: application/json');

require_once '../includes/functions.php';
require_once '../models/Customer.php';

try {
    $customer = new Customer();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $id = intval($_GET['id'] ?? 0);
        
        if ($id > 0) {
            $result = $customer->getById($id);
            if ($result) {
                jsonResponse(['success' => true, 'customer' => $result]);
            } else {
                jsonResponse(['success' => false, 'message' => 'Customer not found'], 404);
            }
        } else {
            $search = $_GET['search'] ?? '';
            $results = $customer->search($search);
            jsonResponse(['success' => true, 'customers' => $results]);
        }
    } else {
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
