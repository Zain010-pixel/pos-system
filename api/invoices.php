<?php
require_once '../includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

header('Content-Type: application/json');

require_once 'models/Invoice.php';

$invoice = new Invoice();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = intval($_GET['id'] ?? 0);
    
    if ($id > 0) {
        $result = $invoice->getById($id);
        if ($result) {
            jsonResponse(['success' => true, 'invoice' => $result]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Invoice not found'], 404);
        }
    } else {
        jsonResponse(['success' => false, 'message' => 'Invoice ID is required'], 400);
    }
} else {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}
?>
