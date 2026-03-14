<?php
require_once 'models/Product.php';
require_once 'models/Customer.php';
require_once 'models/Invoice.php';
require_once 'includes/functions.php';

class BillingController {
    private $product;
    private $customer;
    private $invoice;
    
    public function __construct() {
        $this->product = new Product();
        $this->customer = new Customer();
        $this->invoice = new Invoice();
    }
    
    public function index() {
        $customers = $this->customer->getAll(1, 100)['customers'];
        require_once 'views/billing/index.php';
    }
    
    public function searchProducts() {
        $query = $_GET['q'] ?? '';
        
        if (empty($query)) {
            jsonResponse(['success' => false, 'message' => 'Search query is required'], 400);
        }
        
        $products = $this->product->search($query);
        jsonResponse(['success' => true, 'products' => $products]);
    }
    
    public function addToCart() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $productId = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity']);
        
        if ($productId <= 0 || $quantity <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid product or quantity'], 400);
        }
        
        $product = $this->product->getById($productId);
        if (!$product) {
            jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
        }
        
        if ($product['stock'] < $quantity) {
            jsonResponse(['success' => false, 'message' => 'Insufficient stock'], 400);
        }
        
        // Add to cart session
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        $cartItem = [
            'product_id' => $productId,
            'name' => $product['name'],
            'product_code' => $product['product_code'],
            'price' => $product['sale_price'],
            'cost_price' => $product['cost_price'],
            'quantity' => $quantity,
            'total' => $product['sale_price'] * $quantity
        ];
        
        $_SESSION['cart'][$productId] = $cartItem;
        
        jsonResponse(['success' => true, 'message' => 'Product added to cart']);
    }
    
    public function updateCart() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $productId = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity']);
        
        if ($productId <= 0 || $quantity <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid product or quantity'], 400);
        }
        
        if (!isset($_SESSION['cart'][$productId])) {
            jsonResponse(['success' => false, 'message' => 'Product not in cart'], 400);
        }
        
        $product = $this->product->getById($productId);
        if (!$product) {
            jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
        }
        
        if ($product['stock'] < $quantity) {
            jsonResponse(['success' => false, 'message' => 'Insufficient stock'], 400);
        }
        
        $_SESSION['cart'][$productId]['quantity'] = $quantity;
        $_SESSION['cart'][$productId]['total'] = $product['sale_price'] * $quantity;
        
        jsonResponse(['success' => true, 'message' => 'Cart updated']);
    }
    
    public function removeFromCart() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $productId = intval($_POST['product_id']);
        
        if (!isset($_SESSION['cart'][$productId])) {
            jsonResponse(['success' => false, 'message' => 'Product not in cart'], 400);
        }
        
        unset($_SESSION['cart'][$productId]);
        
        jsonResponse(['success' => true, 'message' => 'Product removed from cart']);
    }
    
    public function clearCart() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $_SESSION['cart'] = [];
        
        jsonResponse(['success' => true, 'message' => 'Cart cleared']);
    }
    
    public function applyDiscount() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $discount = floatval($_POST['discount']);
        
        if ($discount < 0 || $discount > 100) {
            jsonResponse(['success' => false, 'message' => 'Discount must be between 0 and 100'], 400);
        }
        
        $_SESSION['discount'] = $discount;
        
        jsonResponse(['success' => true, 'message' => 'Discount applied']);
    }
    
    public function checkout() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        if (empty($_SESSION['cart'])) {
            jsonResponse(['success' => false, 'message' => 'Cart is empty'], 400);
        }
        
        $customerId = intval($_POST['customer_id']);
        $paymentMethod = $_POST['payment_method'] ?? 'cash';
        
        $subtotal = 0;
        $totalCost = 0;
        $items = [];
        
        foreach ($_SESSION['cart'] as $item) {
            $subtotal += $item['total'];
            $totalCost += $item['cost_price'] * $item['quantity'];
            $items[] = [
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'cost_price' => $item['cost_price'],
                'total' => $item['total']
            ];
        }
        
        $discount = $_SESSION['discount'] ?? 0;
        $discountAmount = $subtotal * ($discount / 100);
        $tax = ($subtotal - $discountAmount) * 0.1; // 10% tax
        $total = $subtotal - $discountAmount + $tax;
        $profit = $total - $totalCost;
        
        $invoiceData = [
            'customer_id' => $customerId,
            'subtotal' => $subtotal,
            'discount' => $discountAmount,
            'tax' => $tax,
            'total' => $total,
            'profit' => $profit,
            'items' => $items
        ];
        
        $result = $this->invoice->create($invoiceData);
        
        if ($result['success']) {
            unset($_SESSION['cart']);
            unset($_SESSION['discount']);
            
            jsonResponse([
                'success' => true, 
                'message' => 'Invoice created successfully',
                'invoice_id' => $result['id']
            ]);
        } else {
            jsonResponse([
                'success' => false, 
                'message' => $result['message'] ?? 'Failed to create invoice'
            ]);
        }
    }
    
    public function getCart() {
        $cart = $_SESSION['cart'] ?? [];
        $discount = $_SESSION['discount'] ?? 0;
        
        $subtotal = 0;
        $totalCost = 0;
        
        foreach ($cart as $item) {
            $subtotal += $item['total'];
            $totalCost += $item['cost_price'] * $item['quantity'];
        }
        
        $discountAmount = $subtotal * ($discount / 100);
        $tax = ($subtotal - $discountAmount) * 0.1;
        $total = $subtotal - $discountAmount + $tax;
        $profit = $total - $totalCost;
        
        jsonResponse([
            'success' => true,
            'cart' => $cart,
            'summary' => [
                'subtotal' => $subtotal,
                'discount' => $discountAmount,
                'tax' => $tax,
                'total' => $total,
                'profit' => $profit
            ]
        ]);
    }
}
?>
