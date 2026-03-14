<?php
require_once 'models/Product.php';
require_once 'includes/functions.php';

class StockController {
    private $product;
    
    public function __construct() {
        $this->product = new Product();
    }
    
    public function index() {
        $page = intval($_GET['page'] ?? 1);
        $search = $_GET['search'] ?? '';
        $threshold = $_GET['threshold'] ?? '';
        
        if (!empty($threshold)) {
            $products = $this->product->getLowStockProducts(intval($threshold));
            $total = count($products);
            $result = [
                'products' => $products,
                'total' => $total,
                'page' => $page,
                'limit' => $total,
                'total_pages' => 1
            ];
        } else {
            $result = $this->product->getAll($page, 10, $search);
        }
        
        $stats = $this->product->getStats();
        
        // Pass all variables to the view
        $products = $result['products'];
        $total = $result['total'];
        $total_pages = $result['total_pages'];
        $page = $result['page'];
        
        require_once 'views/stock/index.php';
    }
    
    public function restock() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $productId = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity']);
        
        if ($quantity <= 0) {
            jsonResponse(['success' => false, 'message' => 'Quantity must be greater than 0'], 400);
        }
        
        $result = $this->product->updateStock($productId, $quantity, 'restock');
        
        if ($result['success']) {
            $product = $this->product->getById($productId);
            logActivity('Stock Restocked', "Product: {$product['name']} | Quantity: $quantity");
            jsonResponse([
                'success' => true,
                'message' => 'Stock updated successfully',
                'new_stock' => $result['new_stock']
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => $result['message']], 400);
        }
    }
    
    public function adjustStock() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $productId = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity']);
        $type = $_POST['type']; // 'add' or 'subtract'
        
        if ($quantity <= 0) {
            jsonResponse(['success' => false, 'message' => 'Quantity must be greater than 0'], 400);
        }
        
        if (!in_array($type, ['add', 'subtract'])) {
            jsonResponse(['success' => false, 'message' => 'Invalid adjustment type'], 400);
        }
        
        $stockType = $type === 'add' ? 'restock' : 'sale';
        $result = $this->product->updateStock($productId, $quantity, $stockType);
        
        if ($result['success']) {
            $product = $this->product->getById($productId);
            logActivity('Stock Adjusted', "Product: {$product['name']} | Type: $type | Quantity: $quantity");
            jsonResponse([
                'success' => true,
                'message' => 'Stock adjusted successfully',
                'new_stock' => $result['new_stock']
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => $result['message']], 400);
        }
    }
    
    public function stockHistory() {
        $productId = intval($_GET['product_id'] ?? 0);
        
        if ($productId <= 0) {
            jsonResponse(['success' => false, 'message' => 'Product ID is required'], 400);
        }
        
        $product = $this->product->getById($productId);
        if (!$product) {
            jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
        }
        
        $logs = $this->product->getStockLogs($productId);
        
        jsonResponse([
            'success' => true,
            'product' => $product,
            'logs' => $logs
        ]);
    }
    
    public function lowStockReport() {
        $threshold = intval($_GET['threshold'] ?? 5);
        $products = $this->product->getLowStockProducts($threshold);
        
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $headers = ['Product Code', 'Name', 'Category', 'Current Stock', 'Low Stock Threshold', 'Cost Price (Rs.)', 'Sale Price (Rs.)', 'Total Cost Value (Rs.)', 'Total Sale Value (Rs.)', 'Potential Profit (Rs.)', 'Supplier'];
            $data = array_map(function($product) {
                $totalCostValue = $product['stock'] * $product['cost_price'];
                $totalSaleValue = $product['stock'] * $product['sale_price'];
                $potentialProfit = $totalSaleValue - $totalCostValue;
                return [
                    $product['product_code'],
                    $product['name'],
                    $product['category'] ?? 'N/A',
                    $product['stock'],
                    $product['low_stock_threshold'],
                    number_format($product['cost_price'], 2),
                    number_format($product['sale_price'], 2),
                    number_format($totalCostValue, 2),
                    number_format($totalSaleValue, 2),
                    number_format($potentialProfit, 2),
                    $product['supplier_name'] ?? 'N/A'
                ];
            }, $products);
            
            $filename = 'low_stock_report_' . date('Y-m-d') . '.csv';
            exportToCSV($data, $filename, $headers);
        }
        
        require_once 'views/stock/low_stock_report.php';
    }
    
    public function stockValue() {
        $stats = $this->product->getStats();
        
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $products = $this->product->getAll(1, 1000)['products'];
            
            $headers = ['Product Code', 'Name', 'Stock', 'Cost Price', 'Sale Price', 'Total Cost Value', 'Total Sale Value', 'Potential Profit'];
            $data = array_map(function($product) {
                $costValue = $product['stock'] * $product['cost_price'];
                $saleValue = $product['stock'] * $product['sale_price'];
                $profit = $saleValue - $costValue;
                
                return [
                    $product['product_code'],
                    $product['name'],
                    $product['stock'],
                    $product['cost_price'],
                    $product['sale_price'],
                    $costValue,
                    $saleValue,
                    $profit
                ];
            }, $products);
            
            $filename = 'stock_value_report_' . date('Y-m-d') . '.csv';
            exportToCSV($data, $filename, $headers);
        }
        
        require_once 'views/stock/stock_value.php';
    }
    
    public function bulkRestock() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $restockItems = $_POST['restock_items'] ?? [];
        
        if (empty($restockItems)) {
            jsonResponse(['success' => false, 'message' => 'No items selected for restock'], 400);
        }
        
        $successCount = 0;
        $errors = [];
        
        foreach ($restockItems as $item) {
            $productId = intval($item['product_id']);
            $quantity = intval($item['quantity']);
            
            if ($quantity <= 0) {
                $errors[] = "Invalid quantity for product ID $productId";
                continue;
            }
            
            $result = $this->product->updateStock($productId, $quantity, 'restock');
            
            if ($result['success']) {
                $successCount++;
            } else {
                $errors[] = "Failed to restock product ID $productId: " . $result['message'];
            }
        }
        
        if ($successCount > 0) {
            logActivity('Bulk Restock', "Restocked $successCount products");
        }
        
        jsonResponse([
            'success' => $successCount > 0,
            'message' => "Successfully restocked $successCount products",
            'success_count' => $successCount,
            'errors' => $errors
        ]);
    }
}

if (isset($_GET['action'])) {
    $controller = new StockController();
    $action = $_GET['action'];
    
    switch ($action) {
        case 'restock':
            $controller->restock();
            break;
        case 'adjust':
            $controller->adjustStock();
            break;
        case 'history':
            $controller->stockHistory();
            break;
        case 'low_stock_report':
            $controller->lowStockReport();
            break;
        case 'stock_value':
            $controller->stockValue();
            break;
        case 'bulk_restock':
            $controller->bulkRestock();
            break;
        default:
            $controller->index();
            break;
    }
} else {
    $controller = new StockController();
    $controller->index();
}
?>
