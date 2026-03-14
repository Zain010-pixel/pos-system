<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Handle AJAX requests FIRST - before authentication
if (isset($_GET['action']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'];
    
    // Only handle AJAX actions that don't require authentication
    switch ($action) {
        case 'quick_view':
            // Direct implementation without authentication issues
            header('Content-Type: application/json');
            try {
                $id = intval($_GET['id'] ?? 0);
                
                if ($id <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
                    exit();
                }
                
                // Direct database call
                require_once 'config/database.php';
                $db = new Database();
                $conn = $db->getConnection();
                
                $stmt = $conn->prepare("
                    SELECT p.*, s.company_name as supplier_name 
                    FROM products p 
                    LEFT JOIN suppliers s ON p.supplier_id = s.id 
                    WHERE p.id = ?
                ");
                $stmt->execute([$id]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($product) {
                    echo json_encode(['success' => true, 'product' => $product]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Product not found']);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
            exit();
            break;
    }
}

// Now handle authentication for non-AJAX requests
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'controllers/ProductController.php';

$controller = new ProductController();

// Handle other AJAX requests for category management
if (isset($_GET['action']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'];
    
    // Handle AJAX requests with proper JSON response
    switch ($action) {
        case 'debug_test':
            // Simple test without authentication
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Debug test successful',
                'session_id' => session_id(),
                'user_logged_in' => isset($_SESSION['user_id']),
                'get_params' => $_GET
            ]);
            exit();
            break;
        case 'test_db':
            // Test database connection
            header('Content-Type: application/json');
            try {
                $db = new Database();
                $conn = $db->getConnection();
                $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                echo json_encode([
                    'success' => true,
                    'message' => 'Database connection successful',
                    'product_count' => $result['count']
                ]);
            } catch (Exception $e) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Database error: ' . $e->getMessage()
                ]);
            }
            exit();
            break;
        case 'export':
            $controller->exportSelected();
            break;
        case 'export_all':
            $controller->exportAll();
            break;
        case 'get_categories':
            header('Content-Type: application/json');
            $controller->getCategories();
            exit();
            break;
        case 'generate_barcode':
            header('Content-Type: application/json');
            $controller->generateBarcode();
            exit();
            break;
        case 'search_by_barcode':
            header('Content-Type: application/json');
            $controller->searchByBarcode();
            exit();
            break;
        default:
            $controller->$action();
            break;
    }
} elseif (isset($_GET['action']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'];
    
    switch ($action) {
        case 'bulk_restock':
            $controller->bulkRestock();
            break;
        case 'bulk_delete':
            $controller->bulkDelete();
            break;
        case 'quick_restock':
            $controller->quickRestock();
            break;
        case 'add_category':
            $controller->addCategory();
            break;
        case 'update_category':
            $controller->updateCategory();
            break;
        case 'delete_category':
            $controller->deleteCategory();
            break;
        default:
            $controller->$action();
            break;
    }
} else {
    // Handle regular page requests
    $action = $_GET['action'] ?? 'index';
    switch ($action) {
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
}
?>
