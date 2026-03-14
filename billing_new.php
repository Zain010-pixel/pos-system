<?php
session_start();
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'controllers/BillingController_new.php';

$controller = new BillingController();

$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'index':
        $controller->index();
        break;
    case 'searchProducts':
        $controller->searchProducts();
        break;
    case 'addToCart':
        $controller->addToCart();
        break;
    case 'updateCart':
        $controller->updateCart();
        break;
    case 'removeFromCart':
        $controller->removeFromCart();
        break;
    case 'clearCart':
        $controller->clearCart();
        break;
    case 'applyDiscount':
        $controller->applyDiscount();
        break;
    case 'checkout':
        $controller->checkout();
        break;
    case 'getCart':
        $controller->getCart();
        break;
    default:
        $controller->index();
        break;
}
?>
