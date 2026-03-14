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

// Generate vCard
$vcardContent = $customer->generateVCard($customerData);

// Set headers for vCard download (optimized for mobile contact saving)
$filename = 'contact_' . preg_replace('/[^a-zA-Z0-9]/', '_', $customerData['name']) . '.vcf';

// Set headers for automatic contact saving on mobile devices
header('Content-Type: text/vcard; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($vcardContent));
header('Cache-Control: private, no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('Content-Transfer-Encoding: binary');

// Additional headers for better mobile compatibility
header('Content-Description: vCard Contact File');
header('Connection: close');

echo $vcardContent;
exit;
?>
