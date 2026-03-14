<?php
require_once 'includes/auth.php';
require_once 'models/Customer.php';

$auth = new Auth();
$auth->requireLogin();

$customer = new Customer();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('HTTP/1.0 400 Bad Request');
    echo 'Invalid customer ID';
    exit;
}

$customerId = intval($_GET['id']);
$customerData = $customer->getById($customerId);

if (!$customerData) {
    header('HTTP/1.0 404 Not Found');
    echo 'Customer not found';
    exit;
}

// Generate vCard content
$vcardContent = $customer->generateVCard($customerData);

// URL encode the vCard content for Google Charts API
$encodedData = urlencode($vcardContent);

// Create QR code using Google Charts API
$qrUrl = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=" . $encodedData . "&choe=UTF-8";

// Redirect to Google Charts QR code
header('Location: ' . $qrUrl);
exit;
?>
