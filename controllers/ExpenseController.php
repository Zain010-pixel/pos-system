<?php
require_once 'models/Expense.php';
require_once 'includes/functions.php';

class ExpenseController {
    private $expense;
    
    public function __construct() {
        $this->expense = new Expense();
    }
    
    public function index() {
        $page = intval($_GET['page'] ?? 1);
        $date_from = $_GET['date_from'] ?? '';
        $date_to = $_GET['date_to'] ?? '';
        $category = $_GET['category'] ?? '';
        
        $result = $this->expense->getAll($page, 10, $category, $date_from, $date_to);
        $categories = $this->expense->getCategories();
        $stats = $this->expense->getStats($date_from, $date_to);
        
        require_once 'views/expenses/index.php';
    }
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'category' => sanitizeInput($_POST['category']),
                'description' => sanitizeInput($_POST['description'] ?? ''),
                'amount' => floatval($_POST['amount']),
                'date' => sanitizeInput($_POST['date']),
                'created_by' => $_SESSION['user_id'] ?? null
            ];
            
            // Handle receipt upload
            if (isset($_FILES['receipt_image']) && $_FILES['receipt_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../assets/receipts/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $fileName = uniqid('receipt_', true) . '.' . pathinfo($_FILES['receipt_image']['name'], PATHINFO_EXTENSION);
                $uploadPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['receipt_image']['tmp_name'], $uploadPath)) {
                    $data['receipt_image'] = $fileName;
                }
            }
            
            $result = $this->expense->create($data);
            
            if ($result['success']) {
                logActivity('Expense Created', "Category: {$data['category']} | Amount: {$data['amount']}");
                $_SESSION['success'] = $result['message'];
                header('Location: expenses.php');
                exit;
            } else {
                $_SESSION['error'] = $result['message'];
            }
        }
        
        $categories = $this->expense->getCategories();
        require_once 'views/expenses/create.php';
    }
    
    public function edit() {
        $id = intval($_GET['id'] ?? 0);
        $expense = $this->expense->getById($id);
        
        if (!$expense) {
            $_SESSION['error'] = 'Expense not found';
            header('Location: expenses.php');
            exit;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'category' => sanitizeInput($_POST['category']),
                'description' => sanitizeInput($_POST['description'] ?? ''),
                'amount' => floatval($_POST['amount']),
                'date' => sanitizeInput($_POST['date'])
            ];
            
            // Handle receipt upload
            if (isset($_FILES['receipt_image']) && $_FILES['receipt_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../assets/receipts/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $fileName = uniqid('receipt_', true) . '.' . pathinfo($_FILES['receipt_image']['name'], PATHINFO_EXTENSION);
                $uploadPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['receipt_image']['tmp_name'], $uploadPath)) {
                    $data['receipt_image'] = $fileName;
                }
            }
            
            $result = $this->expense->update($id, $data);
            
            if ($result['success']) {
                logActivity('Expense Updated', "ID: $id | Category: {$data['category']} | Amount: {$data['amount']}");
                $_SESSION['success'] = $result['message'];
                header('Location: expenses.php');
                exit;
            } else {
                $_SESSION['error'] = $result['message'];
            }
        }
        
        $categories = $this->expense->getCategories();
        require_once 'views/expenses/edit.php';
    }
    
    public function delete() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['id'])) {
            jsonResponse(['success' => false, 'message' => 'Invalid request'], 400);
        }
        
        $id = intval($_GET['id']);
        $expense = $this->expense->getById($id);
        
        if (!$expense) {
            jsonResponse(['success' => false, 'message' => 'Expense not found'], 404);
        }
        
        $result = $this->expense->delete($id);
        
        if ($result['success']) {
            logActivity('Expense Deleted', "ID: $id | Category: {$expense['category']} | Amount: {$expense['amount']}");
            jsonResponse(['success' => true, 'message' => $result['message']]);
        } else {
            jsonResponse(['success' => false, 'message' => $result['message']], 400);
        }
    }
    
    public function getStats() {
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        
        $stats = $this->expense->getStats($dateFrom, $dateTo);
        $monthlyExpenses = $this->expense->getMonthlyExpenses(12);
        
        jsonResponse([
            'success' => true,
            'stats' => $stats,
            'monthly_expenses' => $monthlyExpenses
        ]);
    }
}

if (isset($_GET['action'])) {
    $controller = new ExpenseController();
    $action = $_GET['action'];
    
    switch ($action) {
        case 'create':
            $controller->create();
            break;
        case 'edit':
            $controller->edit();
            break;
        case 'delete':
            $controller->delete();
            break;
        case 'stats':
            $controller->getStats();
            break;
        default:
            $controller->index();
            break;
    }
} else {
    $controller = new ExpenseController();
    $controller->index();
}
?>
