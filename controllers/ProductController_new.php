<?php
require_once 'models/Product.php';
require_once 'models/Supplier.php';
require_once 'models/Invoice.php';
require_once 'includes/functions.php';

class ProductController {
    private $product;
    private $supplier;
    private $invoice;
    
    public function __construct() {
        $this->product = new Product();
        $this->supplier = new Supplier();
        $this->invoice = new Invoice();
    }
    
    public function index() {
        $page = intval($_GET['page'] ?? 1);
        $search = $_GET['search'] ?? '';
        
        $result = $this->product->getAll($page, 10, $search);
        $suppliers = $this->supplier->getAll(1, 100)['suppliers'];
        $categories = $this->product->getCategories();
        $stats = $this->product->getStats();
        
        require_once 'views/products/index.php';
    }
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'name' => $_POST['name'],
                'category' => $_POST['category'],
                'cost_price' => floatval($_POST['cost_price']),
                'sale_price' => floatval($_POST['sale_price']),
                'stock' => intval($_POST['stock']),
                'low_stock_threshold' => intval($_POST['low_stock_threshold']),
                'supplier_id' => intval($_POST['supplier_id']) ?: null
            ];
            
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'assets/images/products/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $filename = uniqid() . '_' . basename($_FILES['image']['name']);
                $targetPath = $uploadDir . $filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                    $data['image'] = $filename;
                }
            }
            
            $result = $this->product->create($data);
            
            if ($result['success']) {
                showToast('Product created successfully', 'success');
                redirect('products.php');
            } else {
                $_SESSION['errors'] = ['Failed to create product: ' . ($result['message'] ?? 'Unknown error')];
                $_SESSION['old'] = $_POST;
                redirect('products.php?action=create');
            }
        } else {
            $suppliers = $this->supplier->getAll(1, 100)['suppliers'];
            $categories = $this->product->getCategories();
            require_once 'views/products/create.php';
        }
    }
    
    public function edit() {
        $id = intval($_GET['id']);
        $product = $this->product->getById($id);
        
        if (!$product) {
            showToast('Product not found', 'error');
            redirect('products.php');
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'name' => $_POST['name'],
                'category' => $_POST['category'],
                'cost_price' => floatval($_POST['cost_price']),
                'sale_price' => floatval($_POST['sale_price']),
                'low_stock_threshold' => intval($_POST['low_stock_threshold']),
                'supplier_id' => intval($_POST['supplier_id']) ?: null
            ];
            
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'assets/images/products/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $filename = uniqid() . '_' . basename($_FILES['image']['name']);
                $targetPath = $uploadDir . $filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                    $data['image'] = $filename;
                    
                    // Delete old image
                    if ($product['image']) {
                        $oldImagePath = $uploadDir . $product['image'];
                        if (file_exists($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }
                }
            }
            
            $result = $this->product->update($id, $data);
            
            if ($result) {
                showToast('Product updated successfully', 'success');
                redirect('products.php');
            } else {
                $_SESSION['errors'] = ['Failed to update product'];
                $_SESSION['old'] = $_POST;
                redirect('products.php?action=edit&id=' . $id);
            }
        } else {
            $suppliers = $this->supplier->getAll(1, 100)['suppliers'];
            $categories = $this->product->getCategories();
            require_once 'views/products/edit.php';
        }
    }
    
    public function view() {
        $id = intval($_GET['id']);
        $product = $this->product->getById($id);
        
        if (!$product) {
            showToast('Product not found', 'error');
            redirect('products.php');
        }
        
        $stockLogs = $this->product->getStockLogs($id);
        require_once 'views/products/view.php';
    }
    
    public function delete() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $id = intval($_POST['id']);
        $result = $this->product->delete($id);
        
        if ($result) {
            jsonResponse(['success' => true, 'message' => 'Product deleted successfully']);
        } else {
            jsonResponse(['success' => false, 'message' => 'Failed to delete product']);
        }
    }
    
    public function restock() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $id = intval($_POST['id']);
        $quantity = intval($_POST['quantity']);
        
        if ($quantity <= 0) {
            jsonResponse(['success' => false, 'message' => 'Quantity must be greater than 0']);
        }
        
        $result = $this->product->updateStock($id, $quantity, 'restock');
        
        if ($result) {
            jsonResponse(['success' => true, 'message' => 'Stock updated successfully']);
        } else {
            jsonResponse(['success' => false, 'message' => 'Failed to update stock']);
        }
    }
    
    public function lowStock() {
        $page = intval($_GET['page'] ?? 1);
        $threshold = intval($_GET['threshold'] ?? 5);
        
        $products = $this->product->getLowStockProducts($threshold);
        $stats = $this->product->getStats();
        
        require_once 'views/products/low_stock.php';
    }
    
    public function search() {
        $query = $_GET['q'] ?? '';
        
        if (empty($query)) {
            jsonResponse(['success' => false, 'message' => 'Search query is required']);
        }
        
        $products = $this->product->search($query);
        jsonResponse(['success' => true, 'products' => $products]);
    }
}
?>
