<?php
require_once 'models/Product.php';
require_once 'models/Customer.php';
require_once 'models/Invoice.php';
require_once 'models/Loyalty.php';
require_once 'includes/functions.php';

class BillingController {
    private $product;
    private $customer;
    private $invoice;
    private $loyalty;
    
    public function __construct() {
        $this->product = new Product();
        $this->customer = new Customer();
        $this->invoice = new Invoice();
        $this->loyalty = new Loyalty();
    }
    
    public function index() {
        $customers = $this->customer->getAll(1, 100)['customers'];
        require_once 'views/billing/index.php';
    }
    
    public function searchByBarcode() {
        $barcode = sanitizeInput($_GET['barcode'] ?? '');
        
        if (empty($barcode)) {
            jsonResponse(['success' => false, 'message' => 'Barcode is required'], 400);
        }
        
        // Try to find product by barcode or product code
        $product = $this->product->getByBarcode($barcode);
        
        if (!$product) {
            jsonResponse(['success' => false, 'message' => 'Product not found for this barcode'], 404);
        }
        
        jsonResponse(['success' => true, 'product' => $product]);
    }
    
    public function getAllProducts() {
        $products = $this->product->getAll(1, 1000)['products'];
        jsonResponse(['success' => true, 'products' => $products]);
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
        
        if ($quantity <= 0) {
            jsonResponse(['success' => false, 'message' => 'Quantity must be greater than 0'], 400);
        }
        
        $product = $this->product->getById($productId);
        
        if (!$product) {
            jsonResponse(['success' => false, 'message' => 'Product not found'], 404);
        }
        
        if ($product['stock'] < $quantity) {
            jsonResponse(['success' => false, 'message' => 'Insufficient stock. Available: ' . $product['stock']], 400);
        }
        
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        $cartItem = [
            'product_id' => $product['id'],
            'product_code' => $product['product_code'],
            'name' => $product['name'],
            'price' => $product['sale_price'],
            'cost_price' => $product['cost_price'],
            'quantity' => $quantity,
            'total' => $product['sale_price'] * $quantity
        ];
        
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId]['quantity'] += $quantity;
            $_SESSION['cart'][$productId]['total'] = $_SESSION['cart'][$productId]['price'] * $_SESSION['cart'][$productId]['quantity'];
        } else {
            $_SESSION['cart'][$productId] = $cartItem;
        }
        
        $this->updateCartTotals();
        
        jsonResponse([
            'success' => true,
            'message' => 'Product added to cart',
            'cart' => $_SESSION['cart'],
            'cart_summary' => $_SESSION['cart_summary']
        ]);
    }
    
    public function updateCartItem() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $productId = intval($_POST['product_id']);
        $quantity = intval($_POST['quantity']);
        
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$productId]);
        } else {
            if (!isset($_SESSION['cart'][$productId])) {
                jsonResponse(['success' => false, 'message' => 'Product not found in cart'], 404);
            }
            
            $product = $this->product->getById($productId);
            
            if ($product['stock'] < $quantity) {
                jsonResponse(['success' => false, 'message' => 'Insufficient stock. Available: ' . $product['stock']], 400);
            }
            
            $_SESSION['cart'][$productId]['quantity'] = $quantity;
            $_SESSION['cart'][$productId]['total'] = $_SESSION['cart'][$productId]['price'] * $quantity;
        }
        
        $this->updateCartTotals();
        
        jsonResponse([
            'success' => true,
            'message' => 'Cart updated',
            'cart' => $_SESSION['cart'],
            'cart_summary' => $_SESSION['cart_summary']
        ]);
    }
    
    public function removeFromCart() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $productId = intval($_POST['product_id']);
        
        if (isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
            $this->updateCartTotals();
            
            jsonResponse([
                'success' => true,
                'message' => 'Product removed from cart',
                'cart' => $_SESSION['cart'],
                'cart_summary' => $_SESSION['cart_summary']
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Product not found in cart'], 404);
        }
    }
    
    public function clearCart() {
        $_SESSION['cart'] = [];
        $_SESSION['cart_summary'] = [
            'subtotal' => 0,
            'discount' => 0,
            'tax' => 0,
            'total' => 0,
            'profit' => 0
        ];
        
        jsonResponse([
            'success' => true,
            'message' => 'Cart cleared',
            'cart' => [],
            'cart_summary' => $_SESSION['cart_summary']
        ]);
    }
    
    public function applyDiscount() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $discount = floatval($_POST['discount']);
        
        if ($discount < 0 || $discount > 100) {
            jsonResponse(['success' => false, 'message' => 'Discount must be between 0 and 100'], 400);
        }
        
        $_SESSION['cart_summary']['discount'] = $discount;
        $this->updateCartTotals();
        
        jsonResponse([
            'success' => true,
            'message' => 'Discount applied',
            'cart_summary' => $_SESSION['cart_summary']
        ]);
    }
    
    public function syncCart() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        // Handle both JSON and FormData
        if (isset($_POST['cart'])) {
            $cartData = json_decode($_POST['cart'], true);
            $cartSummaryData = json_decode($_POST['cart_summary'], true);
        } else {
            $jsonInput = file_get_contents('php://input');
            $data = json_decode($jsonInput, true);
            $cartData = $data['cart'] ?? [];
            $cartSummaryData = $data['cart_summary'] ?? [];
        }
        
        if (empty($cartData)) {
            jsonResponse(['success' => false, 'message' => 'Cart data is empty'], 400);
        }
        
        // Sync cart with session
        $_SESSION['cart'] = $cartData;
        $_SESSION['cart_summary'] = $cartSummaryData;
        
        jsonResponse(['success' => true, 'message' => 'Cart synced successfully']);
    }
    
    public function checkout() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        if (empty($_SESSION['cart'])) {
            jsonResponse(['success' => false, 'message' => 'Cart is empty'], 400);
        }
        
        // Handle both FormData and regular POST
        $customerId = !empty($_POST['customer_id']) ? intval($_POST['customer_id']) : null;
        $paymentMethod = sanitizeInput($_POST['payment_method'] ?? 'cash');
        $paidAmount = floatval($_POST['paid_amount'] ?? 0);
        
        if ($paidAmount < $_SESSION['cart_summary']['total']) {
            jsonResponse(['success' => false, 'message' => 'Paid amount is insufficient'], 400);
        }
        
        $invoiceData = [
            'customer_id' => $customerId,
            'subtotal' => $_SESSION['cart_summary']['subtotal'],
            'discount' => $_SESSION['cart_summary']['discount'],
            'loyalty_discount' => $_SESSION['cart_summary']['loyalty_discount'] ?? 0,
            'tax' => $_SESSION['cart_summary']['tax'],
            'total' => $_SESSION['cart_summary']['total'],
            'profit' => $_SESSION['cart_summary']['profit'],
            'items' => array_values($_SESSION['cart'])
        ];
        
        $result = $this->invoice->create($invoiceData);
        
        if ($result['success']) {
            logActivity('Invoice Created', "Invoice: {$result['invoice_number']} | Total: {$invoiceData['total']}");
            
            // Award loyalty points if customer exists
            if ($customerId && $invoiceData['subtotal'] > 0) {
                $this->loyalty->earnPoints($customerId, $result['invoice_id'], $invoiceData['subtotal']);
            }
            
            // Clear loyalty session data
            unset($_SESSION['redeemed_points']);
            unset($_SESSION['loyalty_discount']);
            
            $_SESSION['cart'] = [];
            $_SESSION['cart_summary'] = [
                'subtotal' => 0,
                'discount' => 0,
                'tax' => 0,
                'total' => 0,
                'profit' => 0
            ];
            
            jsonResponse([
                'success' => true,
                'message' => 'Invoice created successfully',
                'invoice_id' => $result['invoice_id'],
                'invoice_number' => $result['invoice_number']
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => $result['message']], 400);
        }
    }
    
    public function getCart() {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
            $_SESSION['cart_summary'] = [
                'subtotal' => 0,
                'discount' => 0,
                'tax' => 0,
                'total' => 0,
                'profit' => 0
            ];
        }
        
        jsonResponse([
            'success' => true,
            'cart' => $_SESSION['cart'],
            'cart_summary' => $_SESSION['cart_summary']
        ]);
    }
    
    public function generateBill() {
    $invoiceId = intval($_GET['id'] ?? 0);
    
    if ($invoiceId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Invalid invoice ID'], 400);
    }
    
    $result = $this->invoice->generatePrintableBill($invoiceId);
    
    if ($result['success']) {
        echo $result['html'];
    } else {
        echo '<h1>Error</h1><p>' . $result['message'] . '</p>';
    }
}

public function downloadBill() {
    $invoiceId = intval($_GET['id'] ?? 0);
    
    if ($invoiceId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Invalid invoice ID'], 400);
    }
    
    $result = $this->invoice->generatePrintableBill($invoiceId);
    
    if ($result['success']) {
        $filename = 'bill_' . date('Y-m-d_H-i-s') . '.html';
        
        header('Content-Type: text/html');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($result['html']));
        
        echo $result['html'];
    } else {
        echo '<h1>Error</h1><p>' . $result['message'] . '</p>';
    }
}

public function getCustomerLoyalty() {
        $customerId = intval($_GET['customer_id'] ?? 0);
        
        if ($customerId <= 0) {
            jsonResponse(['success' => false, 'message' => 'Valid customer ID required'], 400);
        }
        
        $loyalty = $this->loyalty->getCustomerLoyalty($customerId);
        
        if ($loyalty) {
            jsonResponse(['success' => true, 'loyalty' => $loyalty]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Customer not found'], 404);
        }
    }
    
    public function redeemPoints() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $customerId = intval($_POST['customer_id'] ?? 0);
        $points = intval($_POST['points'] ?? 0);
        
        if ($customerId <= 0 || $points <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid parameters'], 400);
        }
        
        $result = $this->loyalty->redeemPoints($customerId, $points);
        
        if ($result['success']) {
            // Store redeemed points in session for checkout
            $_SESSION['redeemed_points'] = $points;
            $_SESSION['loyalty_discount'] = $result['discount_amount'];
            
            jsonResponse([
                'success' => true,
                'message' => $result['message'],
                'discount_amount' => $result['discount_amount']
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => $result['message']], 400);
        }
    }
    
    public function createCustomer() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
        
        $data = [
            'name' => sanitizeInput($_POST['name']),
            'phone' => sanitizeInput($_POST['phone'] ?? ''),
            'email' => sanitizeInput($_POST['email'] ?? ''),
            'address' => sanitizeInput($_POST['address'] ?? '')
        ];
        
        $errors = $this->validateCustomerData($data);
        
        if (!empty($errors)) {
            jsonResponse(['success' => false, 'message' => 'Validation failed', 'errors' => $errors], 400);
        }
        
        $result = $this->customer->create($data);
        
        if ($result['success']) {
            jsonResponse([
                'success' => true,
                'message' => 'Customer created successfully',
                'customer' => ['id' => $result['id'], 'name' => $data['name']]
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => $result['message']], 400);
        }
    }
    
    private function updateCartTotals() {
        $subtotal = 0;
        $profit = 0;
        
        foreach ($_SESSION['cart'] as $item) {
            $subtotal += $item['total'];
            $profit += ($item['price'] - $item['cost_price']) * $item['quantity'];
        }
        
        $discount = $_SESSION['cart_summary']['discount'] ?? 0;
        $discountAmount = calculateDiscount($subtotal, $discount);
        
        // Add loyalty discount if available
        $loyaltyDiscount = $_SESSION['loyalty_discount'] ?? 0;
        
        $taxableAmount = $subtotal - $discountAmount - $loyaltyDiscount;
        $tax = calculateTax($taxableAmount);
        $total = $subtotal - $discountAmount - $loyaltyDiscount + $tax;
        
        $_SESSION['cart_summary'] = [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'discount_amount' => $discountAmount,
            'loyalty_discount' => $loyaltyDiscount,
            'tax' => $tax,
            'total' => $total,
            'profit' => $profit
        ];
    }
    
    private function validateCustomerData($data) {
        $errors = [];
        
        if (empty($data['name'])) {
            $errors['name'] = 'Customer name is required';
        }
        
        if (!empty($data['email']) && !validateEmail($data['email'])) {
            $errors['email'] = 'Invalid email format';
        }
        
        return $errors;
    }
}
