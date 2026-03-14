<?php
require_once '../includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

header('Content-Type: application/json');

require_once 'models/Supplier.php';

$supplier = new Supplier();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = intval($_GET['id'] ?? 0);
    
    if ($id > 0) {
        $result = $supplier->getById($id);
        if ($result) {
            jsonResponse(['success' => true, 'supplier' => $result]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Supplier not found'], 404);
        }
    } else {
        $search = $_GET['search'] ?? '';
        $results = $supplier->search($search);
        jsonResponse(['success' => true, 'suppliers' => $results]);
    }
} else {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}
?>
