<?php
// Simulate the stock history API call
$_GET['action'] = 'history';
$_GET['product_id'] = 1; // Test with product ID 1

require_once 'controllers/StockController.php';

// This will trigger the stockHistory method
$controller = new StockController();
$controller->stockHistory();
?>
