<?php
// Test AJAX search functionality
require_once 'config/database.php';

header('Content-Type: application/json');

try {
    $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    if ($action === 'search_product') {
        $search = $_POST['search'] ?? $_GET['search'] ?? '';
        
        if (empty($search)) {
            $query = "SELECT id, name, product_code, sale_price, stock 
                     FROM products 
                     WHERE stock > 0 
                     ORDER BY id DESC LIMIT 10";
            $stmt = $conn->prepare($query);
            $stmt->execute();
        } else {
            $query = "SELECT id, name, product_code, sale_price, stock 
                     FROM products 
                     WHERE (name LIKE :search OR product_code LIKE :search) 
                     AND stock > 0 
                     ORDER BY name LIMIT 10";
            $stmt = $conn->prepare($query);
            $searchParam = "%$search%";
            $stmt->bindParam(':search', $searchParam);
            $stmt->execute();
        }
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true, 
            'products' => $products,
            'debug' => [
                'search_term' => $search,
                'count' => count($products)
            ]
        ]);
        
    } elseif ($action === 'get_customers') {
        $search = $_POST['search'] ?? $_GET['search'] ?? '';
        
        if (empty($search)) {
            $query = "SELECT id, name, phone FROM customers 
                     ORDER BY id DESC LIMIT 10";
            $stmt = $conn->prepare($query);
            $stmt->execute();
        } else {
            $query = "SELECT id, name, phone FROM customers 
                     WHERE name LIKE :search OR phone LIKE :search 
                     ORDER BY name LIMIT 10";
            $stmt = $conn->prepare($query);
            $searchParam = "%$search%";
            $stmt->bindParam(':search', $searchParam);
            $stmt->execute();
        }
        
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true, 
            'customers' => $customers,
            'debug' => [
                'search_term' => $search,
                'count' => count($customers)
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
