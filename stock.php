<?php
session_start();
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'controllers/StockController.php';

$controller = new StockController();

$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'index':
        $controller->index();
        break;
    case 'restock':
        $controller->restock();
        break;
    case 'adjustStock':
        $controller->adjustStock();
        break;
    case 'stockHistory':
        $controller->stockHistory();
        break;
    case 'lowStockReport':
        $controller->lowStockReport();
        break;
    case 'stockValue':
        $controller->stockValue();
        break;
    case 'bulkRestock':
        $controller->bulkRestock();
        break;
    default:
        $controller->index();
        break;
}
?>
