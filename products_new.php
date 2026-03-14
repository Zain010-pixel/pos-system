<?php
session_start();
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'controllers/ProductController_new.php';

$controller = new ProductController();

$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'index':
        $controller->index();
        break;
    case 'create':
        $controller->create();
        break;
    case 'edit':
        $controller->edit();
        break;
    case 'view':
        $controller->view();
        break;
    case 'delete':
        $controller->delete();
        break;
    case 'restock':
        $controller->restock();
        break;
    case 'low_stock':
        $controller->lowStock();
        break;
    case 'search':
        $controller->search();
        break;
    default:
        $controller->index();
        break;
}
?>
