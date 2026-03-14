<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Set JSON header
header('Content-Type: application/json');

// Simple test response
echo json_encode([
    'success' => true,
    'message' => 'Test endpoint working',
    'session_id' => session_id(),
    'session_data' => $_SESSION,
    'get_params' => $_GET,
    'server_data' => [
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'http_x_requested_with' => $_SERVER['HTTP_X_REQUESTED_WITH'] ?? 'not_set'
    ]
]);
?>
