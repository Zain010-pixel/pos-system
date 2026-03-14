<?php
require_once '../includes/auth.php';
require_once '../models/Invoice.php';
require_once '../models/Product.php';

$auth = new Auth();
$auth->requireLogin();

$type = $_GET['type'] ?? 'today';

$invoice = new Invoice();
$product = new Product();

switch ($type) {
    case 'today':
        $stats = $invoice->getStats('today');
        break;
    case 'month':
        $stats = $invoice->getStats('month');
        break;
    case 'year':
        $stats = $invoice->getStats('year');
        break;
    default:
        $stats = $invoice->getStats('today');
        break;
}

jsonResponse(['success' => true, 'stats' => $stats]);
?>
