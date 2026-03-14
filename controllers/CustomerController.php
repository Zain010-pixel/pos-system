<?php
require_once 'models/Customer.php';
require_once 'includes/functions.php';

class CustomerController {
    private $customer;
    
    public function __construct() {
        $this->customer = new Customer();
    }
    
    public function index() {
        $page = $_GET['page'] ?? 1;
        $search = $_GET['search'] ?? '';
        $result = $this->customer->getAll($page, 10, $search);
        
        $title = 'Customers';
        $pageTitle = 'Customer Management';
        ob_start();
        
        include 'views/customers/index.php';
        
        $content = ob_get_clean();
        require_once 'views/layouts/main.php';
    }
    
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'name' => sanitizeInput($_POST['name']),
                'phone' => sanitizeInput($_POST['phone'] ?? ''),
                'email' => sanitizeInput($_POST['email'] ?? ''),
                'address' => sanitizeInput($_POST['address'] ?? '')
            ];
            
            $result = $this->customer->create($data);
            
            if ($result['success']) {
                logActivity('Customer Created', "Customer: {$data['name']}");
                $_SESSION['success'] = 'Customer created successfully';
                redirect('customers.php');
            } else {
                $_SESSION['error'] = $result['message'];
                $_SESSION['old'] = $_POST;
                redirect('customers.php');
            }
        }
    }
    
    public function update() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id']);
            $data = [
                'name' => sanitizeInput($_POST['name']),
                'phone' => sanitizeInput($_POST['phone'] ?? ''),
                'email' => sanitizeInput($_POST['email'] ?? ''),
                'address' => sanitizeInput($_POST['address'] ?? '')
            ];
            
            $result = $this->customer->update($id, $data);
            
            if ($result['success']) {
                logActivity('Customer Updated', "Customer: {$data['name']} (ID: $id)");
                $_SESSION['success'] = 'Customer updated successfully';
                redirect('customers.php');
            } else {
                $_SESSION['error'] = $result['message'];
                $_SESSION['old'] = $_POST;
                redirect('customers.php');
            }
        }
    }
    
    public function delete() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id']);
            $result = $this->customer->delete($id);
            
            if ($result['success']) {
                logActivity('Customer Deleted', "Customer ID: $id");
                $_SESSION['success'] = 'Customer deleted successfully';
            } else {
                $_SESSION['error'] = $result['message'];
            }
            redirect('customers.php');
        }
    }
    
    public function view() {
        $id = intval($_GET['id']);
        $customer = $this->customer->getById($id);
        
        if (!$customer) {
            $_SESSION['error'] = 'Customer not found';
            redirect('customers.php');
        }
        
        $title = 'Customer Details';
        $pageTitle = 'Customer Management';
        ob_start();
        
        include 'views/customers/view.php';
        
        $content = ob_get_clean();
        require_once 'views/layouts/main.php';
    }
    
    public function search() {
        $query = $_GET['q'] ?? '';
        $customers = $this->customer->search($query);
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'customers' => $customers
        ]);
    }
}
?>
