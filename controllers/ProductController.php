<?php
require_once 'models/Product.php';
require_once 'models/Supplier.php';
require_once 'models/Invoice.php';
require_once 'includes/functions.php';

class ProductController {
    private $product;
    private $supplier;
    
    public function __construct() {
        $this->product = new Product();
        $this->supplier = new Supplier();
    }
    
    public function quickView() {
        try {
            $id = intval($_GET['id'] ?? 0);
            
            if ($id <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid product ID: ' . $id
                ]);
                return;
            }
            
            // Test database connection
            if (!$this->product) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Product model not initialized'
                ]);
                return;
            }
            
            $product = $this->product->getById($id);
            
            if ($product) {
                echo json_encode([
                    'success' => true,
                    'product' => $product
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Product not found with ID: ' . $id
                ]);
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Database error: ' . $e->getMessage()
            ]);
        }
    }
    
    public function bulkRestock() {
        $data = json_decode(file_get_contents('php://input'), true);
        $productIds = $data['product_ids'] ?? [];
        $quantity = intval($data['quantity'] ?? 0);
        $note = $data['note'] ?? '';
        
        $success = true;
        $message = '';
        
        foreach ($productIds as $productId) {
            $result = $this->product->updateStock($productId, $quantity, $note);
            if (!$result) {
                $success = false;
                $message = 'Failed to restock some products';
                break;
            }
        }
        
        if ($success) {
            $message = 'Products restocked successfully';
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'message' => $message
        ]);
    }
    
    public function bulkDelete() {
        $data = json_decode(file_get_contents('php://input'), true);
        $productIds = $data['product_ids'] ?? [];
        
        $success = true;
        $deleted = 0;
        
        foreach ($productIds as $productId) {
            $result = $this->product->delete($productId);
            if ($result) {
                $deleted++;
            } else {
                $success = false;
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'message' => $success ? "Deleted $deleted products successfully" : 'Failed to delete some products'
        ]);
    }
    
    public function quickRestock() {
        $data = json_decode(file_get_contents('php://input'), true);
        $productId = intval($data['product_id'] ?? 0);
        $quantity = intval($data['quantity'] ?? 0);
        $note = $data['note'] ?? '';
        
        $result = $this->product->updateStock($productId, $quantity, $note);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Product restocked successfully' : 'Failed to restock product'
        ]);
    }
    
    public function exportSelected() {
        $ids = explode(',', $_GET['ids'] ?? '');
        $products = [];
        
        foreach ($ids as $id) {
            $product = $this->product->getById(intval($id));
            if ($product) {
                $products[] = $product;
            }
        }
        
        $this->exportToCSV($products, 'selected_products');
    }
    
    public function exportAll() {
        $result = $this->product->getAll(1, 10000); // Get all products
        $this->exportToCSV($result['products'], 'all_products');
    }
    
    public function import() {
        if (!isset($_FILES['import_file'])) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'No file uploaded'
            ]);
            return;
        }
        
        $file = $_FILES['import_file'];
        $allowed = ['csv'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($fileExt, $allowed)) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Only CSV files are allowed'
            ]);
            return;
        }
        
        $csvData = array_map('str_getcsv', file($file['tmp_name']));
        $headers = array_shift($csvData);
        $imported = 0;
        $errors = 0;
        
        foreach ($csvData as $row) {
            if (count($row) >= 4) {
                $data = [
                    'name' => $row[0] ?? '',
                    'category' => $row[1] ?? '',
                    'cost_price' => floatval($row[2] ?? 0),
                    'sale_price' => floatval($row[3] ?? 0),
                    'stock' => intval($row[4] ?? 0),
                    'low_stock_threshold' => 5
                ];
                
                $result = $this->product->create($data);
                if ($result) {
                    $imported++;
                } else {
                    $errors++;
                }
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => "Imported $imported products successfully" . ($errors > 0 ? " ($errors errors)" : '')
        ]);
    }
    
    public function getCategories() {
        $categories = $this->product->getCategories();
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'categories' => $categories
        ]);
    }
    
    public function addCategory() {
        $data = json_decode(file_get_contents('php://input'), true);
        $name = trim($data['name'] ?? '');
        
        if (empty($name)) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Category name is required'
            ]);
            return;
        }
        
        $result = $this->product->addCategory($name);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Category added successfully' : 'Failed to add category'
        ]);
    }
    
    public function updateCategory() {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        $name = trim($data['name'] ?? '');
        
        if (empty($name) || $id <= 0) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Invalid category data'
            ]);
            return;
        }
        
        $result = $this->product->updateCategory($id, $name);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Category updated successfully' : 'Failed to update category'
        ]);
    }
    
    public function deleteCategory() {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($data['id'] ?? 0);
        
        if ($id <= 0) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Invalid category ID'
            ]);
            return;
        }
        
        $result = $this->product->deleteCategory($id);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $result,
            'message' => $result ? 'Category deleted successfully' : 'Failed to delete category'
        ]);
    }
    
    public function index() {
        $page = intval($_GET['page'] ?? 1);
        $search = $_GET['search'] ?? '';
        $sort = $_GET['sort'] ?? 'latest';
        $category = $_GET['category'] ?? '';
        $stock_status = $_GET['stock_status'] ?? '';
        $price_range = $_GET['price_range'] ?? '';
        
        $result = $this->product->getAll($page, 10, $search, $sort, $category, $stock_status, $price_range);
        $suppliers = $this->supplier->getAll(1, 100)['suppliers'];
        $categories = $this->product->getCategories();
        $stats = $this->product->getStats();
        
        // Pass all variables to view
        $products = $result['products'];
        $total = $result['total'];
        $total_pages = $result['total_pages'];
        
        require_once 'views/products/index.php';
    }
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Smart barcode logic: prioritize manual/scanned input, auto-generate if empty
            $barcode = sanitizeInput($_POST['barcode'] ?? '');
            if (empty($barcode)) {
                // Auto-generate barcode only if field is empty
                require_once __DIR__ . '/../includes/barcode.php';
                $barcodeGen = new BarcodeGenerator();
                $barcode = $barcodeGen->generateUniqueBarcode();
            }
            
            $data = [
                'barcode' => $barcode,
                'name' => sanitizeInput($_POST['name']),
                'category' => sanitizeInput($_POST['category']),
                'cost_price' => floatval($_POST['cost_price']),
                'sale_price' => floatval($_POST['sale_price']),
                'stock' => intval($_POST['stock'] ?? 0),
                'low_stock_threshold' => intval($_POST['low_stock_threshold'] ?? 5),
                'supplier_id' => !empty($_POST['supplier_id']) ? intval($_POST['supplier_id']) : null
            ];
            
            $errors = $this->validateProductData($data);
            
            if (empty($errors)) {
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $uploadResult = uploadFile($_FILES['image'], '../assets/images/products');
                    if ($uploadResult['success']) {
                        $data['image'] = $uploadResult['filename'];
                    } else {
                        $_SESSION['error'] = $uploadResult['message'];
                        redirect('products.php?action=create');
                        return;
                    }
                }
                
                $result = $this->product->create($data);
                
                if ($result['success']) {
                    logActivity('Product Created', "Product: {$data['name']} (Code: {$result['product_code']}, Barcode: {$result['barcode']})");
                    $_SESSION['success'] = 'Product created successfully with barcode: ' . $result['barcode'];
                    redirect('products.php');
                } else {
                    $_SESSION['error'] = $result['message'];
                    redirect('products.php?action=create');
                }
            } else {
                $_SESSION['errors'] = $errors;
                $_SESSION['old'] = $_POST;
                redirect('products.php?action=create');
            }
        } else {
            $suppliers = $this->supplier->getAll(1, 100)['suppliers'];
            $categories = $this->product->getCategories();
            require_once 'views/products/create.php';
        }
    }
    
    public function edit($id) {
        $product = $this->product->getById($id);
        
        if (!$product) {
            $_SESSION['error'] = 'Product not found';
            redirect('products.php');
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Smart barcode logic for edit
            $barcode = sanitizeInput($_POST['barcode'] ?? '');
            if (empty($barcode)) {
                // Keep existing barcode or generate new one if field is empty
                $barcode = $product['barcode'] ?? null;
                if (empty($barcode)) {
                    require_once __DIR__ . '/../includes/barcode.php';
                    $barcodeGen = new BarcodeGenerator();
                    $barcode = $barcodeGen->generateUniqueBarcode();
                }
            }
            
            $data = [
                'barcode' => $barcode,
                'name' => sanitizeInput($_POST['name']),
                'category' => sanitizeInput($_POST['category']),
                'cost_price' => floatval($_POST['cost_price']),
                'sale_price' => floatval($_POST['sale_price']),
                'stock' => intval($_POST['stock']),
                'low_stock_threshold' => intval($_POST['low_stock_threshold']),
                'supplier_id' => !empty($_POST['supplier_id']) ? intval($_POST['supplier_id']) : null
            ];
            
            $errors = $this->validateProductData($data, $id);
            
            if (empty($errors)) {
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $uploadResult = uploadFile($_FILES['image'], '../assets/images/products');
                    if ($uploadResult['success']) {
                        if ($product['image'] && file_exists('../assets/images/products/' . $product['image'])) {
                            unlink('../assets/images/products/' . $product['image']);
                        }
                        $data['image'] = $uploadResult['filename'];
                    } else {
                        $_SESSION['error'] = $uploadResult['message'];
                        redirect("products.php?action=edit&id=$id");
                        return;
                    }
                } else {
                    $data['image'] = $product['image'];
                }
                
                $result = $this->product->update($id, $data);
                
                if ($result['success']) {
                    logActivity('Product Updated', "Product: {$data['name']} (ID: $id)");
                    $_SESSION['success'] = 'Product updated successfully';
                    redirect('products.php');
                } else {
                    $_SESSION['error'] = $result['message'];
                    redirect("products.php?action=edit&id=$id");
                }
            } else {
                $_SESSION['errors'] = $errors;
                $_SESSION['old'] = $_POST;
                redirect("products.php?action=edit&id=$id");
            }
        } else {
            $suppliers = $this->supplier->getAll(1, 100)['suppliers'];
            $categories = $this->product->getCategories();
            require_once 'views/products/edit.php';
        }
    }
    
    public function delete($id) {
        $product = $this->product->getById($id);
        
        if (!$product) {
            jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
        }
        
        $result = $this->product->delete($id);
        
        if ($result['success']) {
            if ($product['image'] && file_exists('../assets/images/products/' . $product['image'])) {
                unlink('../assets/images/products/' . $product['image']);
            }
            
            logActivity('Product Deleted', "Product: {$product['name']} (ID: $id)");
            jsonResponse(['success' => true, 'message' => 'Product deleted successfully']);
        } else {
            jsonResponse(['success' => false, 'message' => $result['message']], 400);
        }
    }
    
    public function search() {
        $query = $_GET['q'] ?? '';
        
        if (empty($query)) {
            jsonResponse(['success' => false, 'message' => 'Search query is required'], 400);
        }
        
        $products = $this->product->search($query);
        jsonResponse(['success' => true, 'products' => $products]);
    }
    
    public function searchByBarcode() {
        $barcode = sanitizeInput($_GET['barcode'] ?? '');
        
        if (empty($barcode)) {
            jsonResponse(['success' => false, 'message' => 'Barcode required'], 400);
            return;
        }
        
        $product = $this->product->getByBarcode($barcode);
        
        if ($product) {
            jsonResponse(['success' => true, 'product' => $product]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Product not found']);
        }
    }
    
    public function updateStock() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $productId = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity']);
        $type = $_POST['type'];
        
        if (!in_array($type, ['sale', 'restock'])) {
            jsonResponse(['success' => false, 'message' => 'Invalid stock operation type'], 400);
        }
        
        if ($quantity <= 0) {
            jsonResponse(['success' => false, 'message' => 'Quantity must be greater than 0'], 400);
        }
        
        $result = $this->product->updateStock($productId, $quantity, $type);
        
        if ($result['success']) {
            $product = $this->product->getById($productId);
            logActivity('Stock Updated', "Product: {$product['name']} | Type: $type | Quantity: $quantity");
            jsonResponse([
                'success' => true, 
                'message' => 'Stock updated successfully',
                'new_stock' => $result['new_stock']
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => $result['message']], 400);
        }
    }
    
    public function view($id) {
        $product = $this->product->getById($id);
        
        if (!$product) {
            $_SESSION['error'] = 'Product not found';
            redirect('products.php');
            return;
        }
        
        $stockLogs = $this->product->getStockLogs($id);
        require_once 'views/products/view.php';
    }
    
    public function lowStock() {
        $threshold = $_GET['threshold'] ?? null;
        $products = $this->product->getLowStockProducts($threshold);
        
        if (isset($_GET['ajax'])) {
            jsonResponse(['success' => true, 'products' => $products]);
        }
        
        require_once 'views/products/low_stock.php';
    }
    
    public function generateBarcode() {
        $id = intval($_GET['id'] ?? 0);
        $temp = isset($_GET['temp']) && $_GET['temp'] === 'true';
        $providedBarcode = sanitizeInput($_GET['barcode'] ?? '');
        
        if (!$temp && $id <= 0) {
            jsonResponse(['success' => false, 'message' => 'Product ID is required'], 400);
            return;
        }
        
        if ($temp) {
            // Temporary barcode generation for create form
            $product = [
                'product_code' => 'TEMP' . time(),
                'name' => 'Temporary Product',
                'barcode' => $providedBarcode ?: ('BR' . time() . rand(100, 999))
            ];
        } else {
            // Generate barcode for existing product
            $product = $this->product->getById($id);
            
            if (!$product) {
                jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
                return;
            }
        }
        
        require_once __DIR__ . '/../includes/barcode.php';
        $barcodeGen = new BarcodeGenerator();
        
        // Use product's barcode if available, otherwise use product_code
        $barcodeText = !empty($product['barcode']) ? $product['barcode'] : $product['product_code'];
        
        // Generate barcode image
        $filename = 'barcode_' . $product['product_code'] . '.png';
        $result = $barcodeGen->generateBarcode($barcodeText, $filename);
        
        if ($result) {
            jsonResponse([
                'success' => true,
                'barcode_data' => $barcodeText,
                'barcode_image' => 'assets/images/barcodes/' . $filename,
                'product' => $product
            ]);
        } else {
            error_log("Barcode generation failed for product: " . $product['product_code']);
            jsonResponse(['success' => false, 'message' => 'Failed to generate barcode. Please check error logs.'], 500);
        }
    }
    
    private function validateProductData($data, $excludeId = null) {
        $errors = [];
        
        if (empty($data['name'])) {
            $errors['name'] = 'Product name is required';
        }
        
        // Validate barcode if provided
        if (!empty($data['barcode'])) {
            require_once __DIR__ . '/../includes/barcode.php';
            $barcodeGen = new BarcodeGenerator();
            if (!$barcodeGen->validateBarcode($data['barcode'])) {
                $errors['barcode'] = 'Barcode must be 3-50 alphanumeric characters';
            }
        }
        
        if ($data['cost_price'] < 0) {
            $errors['cost_price'] = 'Cost price must be greater than or equal to 0';
        }
        
        if ($data['sale_price'] < 0) {
            $errors['sale_price'] = 'Sale price must be greater than or equal to 0';
        }
        
        if ($data['sale_price'] < $data['cost_price']) {
            $errors['sale_price'] = 'Sale price must be greater than or equal to cost price';
        }
        
        if ($data['stock'] < 0) {
            $errors['stock'] = 'Stock must be greater than or equal to 0';
        }
        
        if ($data['low_stock_threshold'] < 0) {
            $errors['low_stock_threshold'] = 'Low stock threshold must be greater than or equal to 0';
        }
        
        return $errors;
    }
    
    private function exportToCSV($products, $filename) {
        // Clean output buffer
        if (ob_get_level()) {
            ob_end_clean();
        }
        
        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        
        // Start output buffer
        ob_start();
        
        // Output CSV
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8
        fwrite($output, "\xEF\xBB\xBF");
        
        // Header row
        fputcsv($output, ['Name', 'Category', 'Cost Price', 'Sale Price', 'Stock', 'Product Code', 'Created Date']);
        
        // Data rows
        foreach ($products as $product) {
            fputcsv($output, [
                $product['name'],
                $product['category'],
                $product['cost_price'],
                $product['sale_price'],
                $product['stock'],
                $product['product_code'],
                date('Y-m-d', strtotime($product['created_at']))
            ]);
        }
        
        fclose($output);
        
        // Get the CSV content
        $csvContent = ob_get_clean();
        
        echo $csvContent;
        exit;
    }
}

if (isset($_GET['action'])) {
    $controller = new ProductController();
    $action = $_GET['action'];
    
    switch ($action) {
        case 'create':
            $controller->create();
            break;
        case 'edit':
            $id = intval($_GET['id'] ?? 0);
            $controller->edit($id);
            break;
        case 'delete':
            $id = intval($_GET['id'] ?? 0);
            $controller->delete($id);
            break;
        case 'view':
            $id = intval($_GET['id'] ?? 0);
            $controller->view($id);
            break;
        case 'search':
            $controller->search();
            break;
        case 'update_stock':
            $controller->updateStock();
            break;
        case 'low_stock':
            $controller->lowStock();
            break;
        default:
            $controller->index();
            break;
    }
} else {
    $controller = new ProductController();
    $controller->index();
}
?>
