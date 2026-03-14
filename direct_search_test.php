<?php
// Direct test of the search endpoint
header('Content-Type: application/json');

$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Simulate the exact search request from sale_clean.php
$action = $_POST['action'] ?? 'search_product';
$search = $_POST['search'] ?? '';

echo json_encode([
    'debug_info' => [
        'action_received' => $action,
        'search_received' => $search,
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'post_data' => $_POST
    ]
]);

try {
    // Check products count
    $checkQuery = "SELECT COUNT(*) as product_count FROM products LIMIT 1";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->execute();
    $productCount = $checkStmt->fetchColumn();
    
    if ($productCount == 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'No products found in database. Please add products first.',
            'debug_count' => $productCount
        ]);
        exit;
    }
    
    if (empty($search)) {
        // Get recent products
        $query = "SELECT id, name, product_code, sale_price, stock 
                 FROM products 
                 ORDER BY id DESC LIMIT 10";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Search products by name or code
        $query = "SELECT id, name, product_code, sale_price, stock 
                 FROM products 
                 WHERE (name LIKE :search OR product_code LIKE :search) 
                 ORDER BY name ASC LIMIT 20";
        $stmt = $conn->prepare($query);
        $searchParam = "%$search%";
        $stmt->bindParam(':search', $searchParam);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode([
        'success' => true, 
        'products' => $products,
        'debug_count' => count($products),
        'debug_query' => $query ?? 'empty_search',
        'debug_search_param' => $searchParam ?? 'empty'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage(),
        'debug_error' => $e->getTraceAsString()
    ]);
}
?>
