<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'search_products':
            searchProducts();
            break;
            
        case 'search_customers':
            searchCustomers();
            break;
            
        case 'add_customer':
            addCustomer();
            break;
            
        case 'complete_sale':
            completeSale();
            break;
            
        case 'get_recent_sales':
            getRecentSales();
            break;
            
        case 'get_sale':
            getSale();
            break;
            
        case 'edit_sale':
            editSale();
            break;
            
        case 'delete_sale':
            deleteSale();
            break;
            
        case 'get_receipt':
            getReceipt();
            break;
            
        default:
            json_response(['success' => false, 'message' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    error_log("Billing API Error: " . $e->getMessage());
    json_response(['success' => false, 'message' => 'Server error occurred'], 500);
}

// Search Products
function searchProducts() {
    global $pdo;
    
    $query = $_GET['query'] ?? '';
    if (strlen($query) < 2) {
        json_response(['success' => true, 'products' => []]);
    }
    
    $stmt = $pdo->prepare("
        SELECT id, name, product_code, sale_price, stock_quantity as stock 
        FROM products 
        WHERE (name LIKE ? OR product_code LIKE ?) 
        AND stock_quantity > 0 
        ORDER BY name 
        LIMIT 10
    ");
    
    $searchTerm = "%$query%";
    $stmt->execute([$searchTerm, $searchTerm]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format prices
    foreach ($products as &$product) {
        $product['price'] = number_format($product['sale_price'], 2);
    }
    
    json_response(['success' => true, 'products' => $products]);
}

// Search Customers
function searchCustomers() {
    global $pdo;
    
    $query = $_GET['query'] ?? '';
    if (strlen($query) < 2) {
        json_response(['success' => true, 'customers' => []]);
    }
    
    $stmt = $pdo->prepare("
        SELECT id, name, phone 
        FROM customers 
        WHERE name LIKE ? OR phone LIKE ? 
        ORDER BY name 
        LIMIT 10
    ");
    
    $searchTerm = "%$query%";
    $stmt->execute([$searchTerm, $searchTerm]);
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    json_response(['success' => true, 'customers' => $customers]);
}

// Add Customer
function addCustomer() {
    global $pdo;
    
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    
    // Validation
    if (empty($name) || empty($phone)) {
        json_response(['success' => false, 'message' => 'Name and phone are required'], 400);
    }
    
    // Check if customer already exists
    $stmt = $pdo->prepare("SELECT id FROM customers WHERE phone = ?");
    $stmt->execute([$phone]);
    if ($stmt->fetch()) {
        json_response(['success' => false, 'message' => 'Customer with this phone number already exists'], 400);
    }
    
    // Insert new customer
    $stmt = $pdo->prepare("
        INSERT INTO customers (name, phone, email, address, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    if ($stmt->execute([$name, $phone, $email, $address])) {
        $customerId = $pdo->lastInsertId();
        $customer = [
            'id' => $customerId,
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'address' => $address
        ];
        json_response(['success' => true, 'customer' => $customer]);
    } else {
        json_response(['success' => false, 'message' => 'Failed to add customer'], 500);
    }
}

// Complete Sale
function completeSale() {
    global $pdo;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        json_response(['success' => false, 'message' => 'Invalid data'], 400);
    }
    
    $customerId = $data['customer_id'] ?? null;
    $items = $data['items'] ?? [];
    $totalAmount = $data['total_amount'] ?? 0;
    $paidAmount = $data['paid_amount'] ?? 0;
    $paymentStatus = $data['payment_status'] ?? 'pending';
    
    if (empty($items)) {
        json_response(['success' => false, 'message' => 'No items in sale'], 400);
    }
    
    try {
        $pdo->beginTransaction();
        
        // Insert sale record
        $stmt = $pdo->prepare("
            INSERT INTO sales (customer_id, total_amount, paid_amount, payment_status, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([$customerId, $totalAmount, $paidAmount, $paymentStatus]);
        $saleId = $pdo->lastInsertId();
        
        // Insert sale items and update stock
        foreach ($items as $item) {
            $productId = $item['id'];
            $quantity = $item['quantity'];
            $price = $item['price'];
            
            // Insert sale item
            $stmt = $pdo->prepare("
                INSERT INTO sale_items (sale_id, product_id, quantity, price, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$saleId, $productId, $quantity, $price]);
            
            // Update product stock
            $stmt = $pdo->prepare("
                UPDATE products 
                SET stock_quantity = stock_quantity - ? 
                WHERE id = ? AND stock_quantity >= ?
            ");
            $stmt->execute([$quantity, $productId, $quantity]);
            
            // Add stock log
            $stmt = $pdo->prepare("
                INSERT INTO stock_logs (product_id, quantity, type, reference_id, created_at) 
                VALUES (?, ?, 'sale', ?, NOW())
            ");
            $stmt->execute([$productId, -$quantity, $saleId]);
        }
        
        $pdo->commit();
        
        json_response([
            'success' => true, 
            'sale_id' => $saleId,
            'message' => 'Sale completed successfully'
        ]);
        
    } catch (Exception $e) {
        $pdo->rollback();
        error_log("Sale completion error: " . $e->getMessage());
        json_response(['success' => false, 'message' => 'Failed to complete sale'], 500);
    }
}

// Get Recent Sales
function getRecentSales() {
    global $pdo;
    
    $stmt = $pdo->query("
        SELECT s.*, c.name as customer_name, c.phone as customer_phone,
               COUNT(si.id) as item_count
        FROM sales s 
        LEFT JOIN customers c ON s.customer_id = c.id 
        LEFT JOIN sale_items si ON s.id = si.sale_id 
        GROUP BY s.id 
        ORDER BY s.created_at DESC 
        LIMIT 20
    ");
    
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    json_response(['success' => true, 'sales' => $sales]);
}

// Get Single Sale
function getSale() {
    global $pdo;
    
    $saleId = $_GET['id'] ?? 0;
    
    $stmt = $pdo->prepare("
        SELECT s.*, c.name as customer_name, c.phone as customer_phone
        FROM sales s 
        LEFT JOIN customers c ON s.customer_id = c.id 
        WHERE s.id = ?
    ");
    $stmt->execute([$saleId]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$sale) {
        json_response(['success' => false, 'message' => 'Sale not found'], 404);
    }
    
    json_response(['success' => true, 'sale' => $sale]);
}

// Edit Sale
function editSale() {
    global $pdo;
    
    $saleId = $_POST['sale_id'] ?? 0;
    $paidAmount = $_POST['paid_amount'] ?? 0;
    
    if (empty($saleId)) {
        json_response(['success' => false, 'message' => 'Sale ID is required'], 400);
    }
    
    // Get current sale details
    $stmt = $pdo->prepare("SELECT * FROM sales WHERE id = ?");
    $stmt->execute([$saleId]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$sale) {
        json_response(['success' => false, 'message' => 'Sale not found'], 404);
    }
    
    $totalAmount = $sale['total_amount'];
    $paymentStatus = $paidAmount >= $totalAmount ? 'paid' : 'pending';
    
    // Update sale
    $stmt = $pdo->prepare("
        UPDATE sales 
        SET paid_amount = ?, payment_status = ? 
        WHERE id = ?
    ");
    
    if ($stmt->execute([$paidAmount, $paymentStatus, $saleId])) {
        json_response(['success' => true, 'message' => 'Sale updated successfully']);
    } else {
        json_response(['success' => false, 'message' => 'Failed to update sale'], 500);
    }
}

// Delete Sale
function deleteSale() {
    global $pdo;
    
    $saleId = $_GET['id'] ?? 0;
    
    if (empty($saleId)) {
        json_response(['success' => false, 'message' => 'Sale ID is required'], 400);
    }
    
    try {
        $pdo->beginTransaction();
        
        // Get sale items to restore stock
        $stmt = $pdo->prepare("
            SELECT product_id, quantity 
            FROM sale_items 
            WHERE sale_id = ?
        ");
        $stmt->execute([$saleId]);
        $saleItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Restore stock for each item
        foreach ($saleItems as $item) {
            $productId = $item['product_id'];
            $quantity = $item['quantity'];
            
            $stmt = $pdo->prepare("
                UPDATE products 
                SET stock_quantity = stock_quantity + ? 
                WHERE id = ?
            ");
            $stmt->execute([$quantity, $productId]);
            
            // Add stock log
            $stmt = $pdo->prepare("
                INSERT INTO stock_logs (product_id, quantity, type, reference_id, created_at) 
                VALUES (?, ?, 'sale_reversal', ?, NOW())
            ");
            $stmt->execute([$productId, $quantity, $saleId]);
        }
        
        // Delete sale items
        $stmt = $pdo->prepare("DELETE FROM sale_items WHERE sale_id = ?");
        $stmt->execute([$saleId]);
        
        // Delete sale
        $stmt = $pdo->prepare("DELETE FROM sales WHERE id = ?");
        $stmt->execute([$saleId]);
        
        $pdo->commit();
        
        json_response(['success' => true, 'message' => 'Sale deleted successfully']);
        
    } catch (Exception $e) {
        $pdo->rollback();
        error_log("Sale deletion error: " . $e->getMessage());
        json_response(['success' => false, 'message' => 'Failed to delete sale'], 500);
    }
}

// Generate Receipt
function getReceipt() {
    global $pdo;
    
    $saleId = $_GET['id'] ?? 0;
    
    // Get sale details
    $stmt = $pdo->prepare("
        SELECT s.*, c.name as customer_name, c.phone as customer_phone
        FROM sales s 
        LEFT JOIN customers c ON s.customer_id = c.id 
        WHERE s.id = ?
    ");
    $stmt->execute([$saleId]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$sale) {
        json_response(['success' => false, 'message' => 'Sale not found'], 404);
    }
    
    // Get sale items
    $stmt = $pdo->prepare("
        SELECT si.*, p.name, p.product_code
        FROM sale_items si
        JOIN products p ON si.product_id = p.id
        WHERE si.sale_id = ?
    ");
    $stmt->execute([$saleId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generate thermal receipt HTML
    $receiptHtml = generateThermalReceiptHTML($sale, $items);
    
    json_response([
        'success' => true, 
        'receipt_html' => $receiptHtml,
        'sale' => $sale,
        'items' => $items
    ]);
}

// Generate Thermal Receipt HTML
function generateThermalReceiptHTML($sale, $items) {
    $shopName = "Manzar Computer Shop";
    $shopAddress = "Your Address Here";
    $shopPhone = "+92 XXX XXXXXXX";
    
    $html = "
    <div style='font-family: monospace; font-size: 12px; text-align: center;'>
        <div style='border-bottom: 2px dashed #000; padding-bottom: 10px; margin-bottom: 10px;'>
            <h2 style='margin: 0; font-size: 18px; font-weight: bold;'>{$shopName}</h2>
            <p style='margin: 2px 0; font-size: 10px;'>{$shopAddress}</p>
            <p style='margin: 2px 0; font-size: 10px;'>Tel: {$shopPhone}</p>
        </div>
        
        <div style='margin-bottom: 10px;'>
            <p style='margin: 2px 0;'><strong>Invoice:</strong> #" . str_pad($sale['id'], 6, '0', STR_PAD_LEFT) . "</p>
            <p style='margin: 2px 0;'><strong>Date:</strong> " . date('Y-m-d H:i:s', strtotime($sale['created_at'])) . "</p>
            <p style='margin: 2px 0;'><strong>Customer:</strong> " . htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer') . "</p>";
    
    if (!empty($sale['customer_phone'])) {
        $html .= "<p style='margin: 2px 0;'><strong>Phone:</strong> " . htmlspecialchars($sale['customer_phone']) . "</p>";
    }
    
    $html .= "
        </div>
        
        <div style='border-bottom: 1px solid #000; padding-bottom: 5px; margin-bottom: 10px;'>
            <table style='width: 100%; font-size: 11px;'>
                <tr>
                    <td style='text-align: left; padding: 2px 0;'><strong>Item</strong></td>
                    <td style='text-align: right; padding: 2px 0;'><strong>Qty</strong></td>
                    <td style='text-align: right; padding: 2px 0;'><strong>Price</strong></td>
                    <td style='text-align: right; padding: 2px 0;'><strong>Total</strong></td>
                </tr>";
    
    foreach ($items as $item) {
        $itemTotal = $item['quantity'] * $item['price'];
        $html .= "
                <tr>
                    <td style='text-align: left; padding: 2px 0;'>" . htmlspecialchars($item['name']) . "</td>
                    <td style='text-align: right; padding: 2px 0;'>{$item['quantity']}</td>
                    <td style='text-align: right; padding: 2px 0;'>Rs. " . number_format($item['price'], 2) . "</td>
                    <td style='text-align: right; padding: 2px 0;'>Rs. " . number_format($itemTotal, 2) . "</td>
                </tr>";
    }
    
    $balance = $sale['total_amount'] - $sale['paid_amount'];
    
    $html .= "
            </table>
        </div>
        
        <div style='border-top: 2px dashed #000; padding-top: 10px;'>
            <table style='width: 100%; font-size: 12px;'>
                <tr>
                    <td style='text-align: left; padding: 2px 0;'><strong>Subtotal:</strong></td>
                    <td style='text-align: right; padding: 2px 0;'>Rs. " . number_format($sale['total_amount'], 2) . "</td>
                </tr>
                <tr>
                    <td style='text-align: left; padding: 2px 0;'><strong>Paid:</strong></td>
                    <td style='text-align: right; padding: 2px 0;'>Rs. " . number_format($sale['paid_amount'], 2) . "</td>
                </tr>
                <tr>
                    <td style='text-align: left; padding: 2px 0;'><strong>Balance:</strong></td>
                    <td style='text-align: right; padding: 2px 0; font-weight: bold;'>Rs. " . number_format($balance, 2) . "</td>
                </tr>
            </table>
        </div>
        
        <div style='margin-top: 15px; padding-top: 10px; border-top: 1px dashed #000;'>
            <p style='margin: 2px 0; font-size: 10px;'><strong>Payment Status:</strong> " . ucfirst($sale['payment_status']) . "</p>
            <p style='margin: 5px 0; font-size: 9px; text-align: center;'>Thank you for your business!</p>
            <p style='margin: 2px 0; font-size: 9px; text-align: center;'>{$shopName}</p>
        </div>
    </div>";
    
    return $html;
}

// JSON Response Helper
function json_response($data, $status_code = 200) {
    http_response_code($status_code);
    echo json_encode($data);
    exit;
}
?>
