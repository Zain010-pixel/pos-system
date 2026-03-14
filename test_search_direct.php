<?php
// Direct test of search functionality without authentication
require_once 'config/database.php';

header('Content-Type: application/json');

try {
    // Direct database connection
    $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    if ($action === 'search_product') {
        $search = $_POST['search'] ?? $_GET['search'] ?? '';
        
        echo json_encode([
            'debug' => [
                'action' => $action,
                'search' => $search,
                'database_connected' => true
            ]
        ]);
        
        if (empty($search)) {
            // If search is empty, return recent products
            $query = "SELECT id, name, product_code, sale_price, stock 
                     FROM products 
                     WHERE stock > 0 
                     ORDER BY id DESC LIMIT 10";
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Search products by name or product code
            $query = "SELECT id, name, product_code, sale_price, stock 
                     FROM products 
                     WHERE (name LIKE :search OR product_code LIKE :search) 
                     AND stock > 0 
                     ORDER BY name LIMIT 10";
            $stmt = $conn->prepare($query);
            $searchParam = "%$search%";
            $stmt->bindParam(':search', $searchParam);
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        echo json_encode([
            'success' => true, 
            'products' => $products,
            'debug' => [
                'action' => $action,
                'search' => $search,
                'database_connected' => true,
                'products_count' => count($products)
            ]
        ]);
        
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Invalid action',
            'debug' => ['action' => $action]
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'debug' => [
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]
    ]);
}
?>
