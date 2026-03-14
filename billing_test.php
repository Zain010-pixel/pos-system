<?php
// Direct PDO connection without Database class
try {
    $conn = new PDO("mysql:host=localhost", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        switch ($action) {
            case 'search_product':
                $search = trim($_POST['search'] ?? '');
                $products = [];
                
                if (!empty($search)) {
                    $stmt = $conn->prepare("
                        SELECT id, name, product_code, sale_price, stock 
                        FROM products 
                        WHERE (name LIKE ? OR product_code LIKE ?) 
                        AND stock > 0 
                        ORDER BY name 
                        LIMIT 10
                    ");
                    $searchParam = "%$search%";
                    $stmt->execute([$searchParam, $searchParam]);
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                echo json_encode(['success' => true, 'products' => $products]);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        exit;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Billing Test</title>
</head>
<body>
    <h1>Billing System Test</h1>
    <p>PHP is working! Database connection successful.</p>
</body>
</html>
