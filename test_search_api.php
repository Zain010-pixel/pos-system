<?php
// Test the search API directly
header('Content-Type: application/json');

try {
    $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Simulate the search_product action
    $search = $_GET['search'] ?? '';
    
    if (empty($search)) {
        $query = "SELECT id, name, product_code, sale_price, stock FROM products ORDER BY id DESC LIMIT 10";
        $stmt = $conn->prepare($query);
    } else {
        $query = "SELECT id, name, product_code, sale_price, stock FROM products WHERE (name LIKE :search OR product_code LIKE :search) ORDER BY name ASC LIMIT 20";
        $stmt = $conn->prepare($query);
        $searchParam = "%$search%";
        $stmt->bindParam(':search', $searchParam);
    }
    
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true, 
        'products' => $products,
        'search_query' => $search,
        'total_results' => count($products)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
