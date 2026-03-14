<?php
require_once '../includes/auth.php';
require_once '../models/Product.php';
require_once '../models/Customer.php';
require_once '../models/Invoice.php';
require_once '../includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

$product = new Product();
$customer = new Customer();
$invoice = new Invoice();

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

// Cart management functions
function addToCart() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid request data']);
        return;
    }
    
    $productId = $input['product_id'] ?? 0;
    $quantity = $input['quantity'] ?? 1;
    
    if ($productId <= 0 || $quantity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
        return;
    }
    
    try {
        $product = $GLOBALS['product']->getById($productId);
        
        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            return;
        }
        
        if ($quantity > $product['stock']) {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
            return;
        }
        
        // For now, return success (in a real implementation, you'd use session/cart)
        echo json_encode([
            'success' => true,
            'message' => 'Product added to cart',
            'product' => $product,
            'quantity' => $quantity
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function updateCart() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid request data']);
        return;
    }
    
    $productId = $input['product_id'] ?? 0;
    $quantity = $input['quantity'] ?? 1;
    
    try {
        $product = $GLOBALS['product']->getById($productId);
        
        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            return;
        }
        
        if ($quantity > $product['stock']) {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Cart updated',
            'product' => $product,
            'quantity' => $quantity
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function removeFromCart() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid request data']);
        return;
    }
    
    $productId = $input['product_id'] ?? 0;
    
    try {
        echo json_encode([
            'success' => true,
            'message' => 'Product removed from cart',
            'product_id' => $productId
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function clearCart() {
    try {
        echo json_encode([
            'success' => true,
            'message' => 'Cart cleared'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getCart() {
    try {
        // For now, return empty cart (in a real implementation, you'd use session/cart)
        echo json_encode([
            'success' => true,
            'cart' => [],
            'cart_summary' => [
                'total_items' => 0,
                'subtotal' => 0,
                'total' => 0
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

switch ($action) {
    case 'search_products':
        searchProducts();
        break;
        
    case 'search_barcode':
        searchByBarcode();
        break;
        
    case 'add_to_cart':
        addToCart();
        break;
        
    case 'update_cart':
        updateCart();
        break;
        
    case 'remove_from_cart':
        removeFromCart();
        break;
        
    case 'clear_cart':
        clearCart();
        break;
        
    case 'get_cart':
        getCart();
        break;
        
    case 'add_customer':
        addCustomer();
        break;
        
    case 'checkout':
        checkout();
        break;
        
    case 'get_receipt':
        getThermalReceipt();
        break;
        
    case 'get_whatsapp_message':
        getWhatsAppMessage();
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function searchProducts() {
    $query = $_GET['query'] ?? '';
    $category = $_GET['category'] ?? '';
    
    try {
        // Use basic search if category is provided, otherwise use the search method
        if (!empty($category)) {
            $products = $GLOBALS['product']->search($query);
            // Filter by category manually since search method doesn't support it
            if (!empty($category)) {
                $products = array_filter($products, function($product) use ($category) {
                    return strtolower($product['category'] ?? '') === strtolower($category);
                });
            }
        } else {
            $products = $GLOBALS['product']->search($query);
        }
        
        echo json_encode([
            'success' => true,
            'products' => array_values($products)
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Search failed: ' . $e->getMessage()
        ]);
    }
}

function searchByBarcode() {
    $barcode = $_GET['barcode'] ?? '';
    
    if (empty($barcode)) {
        echo json_encode(['success' => false, 'message' => 'Barcode required']);
        return;
    }
    
    try {
        // First try to find by barcode in database
        $product = $GLOBALS['product']->getByBarcode($barcode);
        
        if ($product) {
            echo json_encode([
                'success' => true,
                'product' => $product
            ]);
            return;
        }
        
        // Try to parse as QR code data if barcode lookup fails
        try {
            $qrData = json_decode($barcode, true);
            
            // Validate QR data structure
            if ($qrData && isset($qrData['product_id']) && isset($qrData['name'])) {
                // Get product by ID from QR data
                $product = $GLOBALS['product']->getById($qrData['product_id']);
                
                if ($product) {
                    echo json_encode([
                        'success' => true,
                        'product' => $product,
                        'source' => 'qr_code'
                    ]);
                    return;
                }
            }
        } catch (Exception $e) {
            // QR data parsing failed, continue to not found
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Product not found'
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Search failed: ' . $e->getMessage()
        ]);
    }
}

function addToCart() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid request data']);
        return;
    }
    
    $productId = $input['product_id'] ?? 0;
    $quantity = $input['quantity'] ?? 1;
    
    if ($productId <= 0 || $quantity <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
        return;
    }
    
    try {
        $product = $GLOBALS['product']->getById($productId);
        
        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            return;
        }
        
        if ($quantity > $product['stock']) {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
            return;
        }
        
        // For now, return success (in a real implementation, you'd use session/cart)
        echo json_encode([
            'success' => true,
            'message' => 'Product added to cart',
            'product' => $product,
            'quantity' => $quantity
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function updateCart() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid request data']);
        return;
    }
    
    $productId = $input['product_id'] ?? 0;
    $quantity = $input['quantity'] ?? 1;
    
    try {
        $product = $GLOBALS['product']->getById($productId);
        
        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            return;
        }
        
        if ($quantity > $product['stock']) {
            echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Cart updated',
            'product' => $product,
            'quantity' => $quantity
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function addCustomer() {
    $name = trim($_POST['customerName'] ?? '');
    $phone = trim($_POST['customerPhone'] ?? '');
    $email = trim($_POST['customerEmail'] ?? '');
    $address = trim($_POST['customerAddress'] ?? '');
    
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Customer name is required']);
        return;
    }
    
    try {
        $customerId = $GLOBALS['customer']->create([
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'address' => $address,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($customerId) {
            $newCustomer = $GLOBALS['customer']->getById($customerId);
            echo json_encode([
                'success' => true,
                'customer' => $newCustomer
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create customer']);
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to add customer: ' . $e->getMessage()
        ]);
    }
}

function checkout() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        echo json_encode(['success' => false, 'message' => 'Invalid request data']);
        return;
    }
    
    $customerId = $input['customer_id'] ?? null;
    $paymentMethod = $input['payment_method'] ?? 'cash';
    $paidAmount = $input['paid_amount'] ?? 0;
    $cartItems = $input['cart_items'] ?? [];
    $discountPercentage = $input['discount_percentage'] ?? 0;
    $subtotal = str_replace(['Rs', ','], '', $input['subtotal'] ?? '0');
    $discountAmount = str_replace(['Rs', ','], '', $input['discount_amount'] ?? '0');
    $tax = str_replace(['Rs', ','], '', $input['tax'] ?? '0');
    $total = str_replace(['Rs', ','], '', $input['total'] ?? '0');
    
    if (empty($cartItems)) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty']);
        return;
    }
    
    try {
        // Prepare items for invoice creation
        $items = [];
        $totalProfit = 0;
        
        foreach ($cartItems as $item) {
            $productId = $item['product_id'];
            $quantity = $item['quantity'];
            $unitPrice = $item['price'];
            $itemTotal = $unitPrice * $quantity;
            
            // Get product cost for profit calculation
            $productDetails = $GLOBALS['product']->getById($productId);
            $unitCost = $productDetails['cost_price'] ?? $unitPrice * 0.7; // Default to 70% of sale price if cost not available
            $itemProfit = ($unitPrice - $unitCost) * $quantity;
            $totalProfit += $itemProfit;
            
            $items[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'price' => $unitPrice,
                'cost_price' => $unitCost,
                'total' => $itemTotal
            ];
        }
        
        // Create invoice with items
        $invoiceData = [
            'customer_id' => $customerId,
            'subtotal' => $subtotal,
            'discount' => $discountAmount,
            'tax' => $tax,
            'total' => $total,
            'profit' => $totalProfit,
            'items' => $items
        ];
        
        $result = $GLOBALS['invoice']->create($invoiceData);
        
        if ($result['success']) {
            $invoiceId = $result['invoice_id'];
            
            // Handle payment status and customer balance
            $paymentStatus = 'paid';
            $balanceAmount = 0;
            
            if ($paymentMethod === 'credit') {
                $paymentStatus = 'credit';
                $balanceAmount = $total;
                $paidAmount = 0;
            } elseif ($paymentMethod === 'partial') {
                $paymentStatus = 'partial';
                $balanceAmount = $total - $paidAmount;
            }
            
            // Update invoice with payment details
            $GLOBALS['invoice']->update($invoiceId, [
                'paid_amount' => $paidAmount,
                'balance_amount' => $balanceAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus
            ]);
            
            // Update customer balance if credit sale
            if ($customerId && $balanceAmount > 0) {
                $GLOBALS['customer']->updateBalance($customerId, $balanceAmount, 'sale', "Invoice #{$result['invoice_number']}", $invoiceId);
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Sale completed successfully',
                'invoice_id' => $invoiceId,
                'invoice_number' => $result['invoice_number'],
                'total' => $total,
                'change' => ($paidAmount - $total)
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => $result['message'] ?? 'Checkout failed'
            ]);
        }
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Checkout failed: ' . $e->getMessage()
        ]);
    }
}

function getThermalReceipt() {
    $invoiceId = $_GET['invoice_id'] ?? 0;
    
    if (!$invoiceId) {
        echo json_encode(['success' => false, 'message' => 'Invoice ID required']);
        return;
    }
    
    try {
        $invoice = $GLOBALS['invoice']->getById($invoiceId);
        if (!$invoice) {
            echo json_encode(['success' => false, 'message' => 'Invoice not found']);
            return;
        }
        
        $customer = $invoice['customer_id'] ? $GLOBALS['customer']->getById($invoice['customer_id']) : null;
        $items = $GLOBALS['invoice']->getItems($invoiceId);
        
        // Generate thermal receipt HTML
        $receiptHTML = '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Receipt - Invoice #' . htmlspecialchars($invoice['invoice_number']) . '</title>
            <style>
                body { font-family: "Courier New", monospace; font-size: 12px; margin: 0; padding: 10px; }
                .header { text-align: center; font-weight: bold; margin-bottom: 15px; }
                .info { margin-bottom: 10px; }
                .item { display: flex; justify-content: space-between; margin: 5px 0; }
                .total { border-top: 1px dashed #000; margin-top: 10px; padding-top: 5px; font-weight: bold; }
                .footer { text-align: center; margin-top: 20px; font-size: 10px; }
            </style>
        </head>
        <body>
            <div class="thermal-receipt">
                <div class="header">
                    <h2>MANZAR COMPUTER</h2>
                    <p>Receipt - Invoice #' . htmlspecialchars($invoice['invoice_number']) . '</p>
                    <p>' . date('d M Y, H:i') . '</p>
                </div>
                
                <div class="info">';
        
        if ($customer) {
            $receiptHTML .= '
                    <p><strong>Customer:</strong> ' . htmlspecialchars($customer['name']) . '</p>';
            if ($customer['phone']) {
                $receiptHTML .= '
                    <p><strong>Phone:</strong> ' . htmlspecialchars($customer['phone']) . '</p>';
            }
        }
        
        $receiptHTML .= '
                </div>
                
                <div class="items">';
        
        foreach ($items as $item) {
            $receiptHTML .= '
                    <div class="item">
                        <span>' . htmlspecialchars($item['product_name']) . ' x' . $item['quantity'] . '</span>
                        <span>Rs' . number_format($item['total'], 2) . '</span>
                    </div>';
        }
        
        $receiptHTML .= '
                </div>
                
                <div class="total">
                    <div class="item">
                        <span>Subtotal:</span>
                        <span>Rs' . number_format($invoice['subtotal'], 2) . '</span>
                    </div>';
        
        if ($invoice['discount'] > 0) {
            $receiptHTML .= '
                    <div class="item">
                        <span>Discount:</span>
                        <span>-Rs' . number_format($invoice['discount'], 2) . '</span>
                    </div>';
        }
        
        if ($invoice['tax'] > 0) {
            $receiptHTML .= '
                    <div class="item">
                        <span>Tax:</span>
                        <span>Rs' . number_format($invoice['tax'], 2) . '</span>
                    </div>';
        }
        
        $receiptHTML .= '
                    <div class="item">
                        <span><strong>Total:</strong></span>
                        <span><strong>Rs' . number_format($invoice['total'], 2) . '</strong></span>
                    </div>';
        
        if ($invoice['paid_amount'] > 0) {
            $receiptHTML .= '
                    <div class="item">
                        <span>Paid:</span>
                        <span>Rs' . number_format($invoice['paid_amount'], 2) . '</span>
                    </div>';
        }
        
        if ($invoice['balance_amount'] > 0) {
            $receiptHTML .= '
                    <div class="item">
                        <span>Balance:</span>
                        <span>Rs' . number_format($invoice['balance_amount'], 2) . '</span>
                    </div>';
        }
        
        $change = $invoice['paid_amount'] - $invoice['total'];
        if ($change > 0) {
            $receiptHTML .= '
                    <div class="item">
                        <span>Change:</span>
                        <span>Rs' . number_format($change, 2) . '</span>
                    </div>';
        }
        
        $receiptHTML .= '
                </div>
                
                <div class="footer">
                    <p>Thank you for your business!</p>
                    <p>For any queries, please contact us</p>
                </div>
            </div>
        </body>
        </html>';
        
        echo json_encode([
            'success' => true,
            'receipt_html' => $receiptHTML
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error generating receipt: ' . $e->getMessage()
        ]);
    }
}

function getWhatsAppMessage() {
    $invoiceId = $_GET['invoice_id'] ?? 0;
    
    if (!$invoiceId) {
        echo json_encode(['success' => false, 'message' => 'Invoice ID required']);
        return;
    }
    
    try {
        $invoice = $GLOBALS['invoice']->getById($invoiceId);
        if (!$invoice) {
            echo json_encode(['success' => false, 'message' => 'Invoice not found']);
            return;
        }
        
        $customer = $invoice['customer_id'] ? $GLOBALS['customer']->getById($invoice['customer_id']) : null;
        
        // Create WhatsApp message
        $message = "🧾 *MANZAR COMPUTER RECEIPT* 🧾\n\n";
        $message .= "📋 Invoice #: " . $invoice['invoice_number'] . "\n";
        $message .= "📅 Date: " . date('d M Y, H:i') . "\n\n";
        
        if ($customer) {
            $message .= "👤 Customer: " . $customer['name'] . "\n";
            if ($customer['phone']) {
                $message .= "📱 Phone: " . $customer['phone'] . "\n";
            }
            $message .= "\n";
        }
        
        $message .= "💰 Total Amount: Rs" . number_format($invoice['total'], 2) . "\n";
        
        if ($invoice['paid_amount'] > 0) {
            $message .= "💵 Paid Amount: Rs" . number_format($invoice['paid_amount'], 2) . "\n";
        }
        
        if ($invoice['balance_amount'] > 0) {
            $message .= "💳 Balance Due: Rs" . number_format($invoice['balance_amount'], 2) . "\n";
        }
        
        $change = $invoice['paid_amount'] - $invoice['total'];
        if ($change > 0) {
            $message .= "💸 Change: Rs" . number_format($change, 2) . "\n";
        }
        
        $message .= "\n🙏 Thank you for your business!";
        
        echo json_encode([
            'success' => true,
            'message' => $message
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error generating WhatsApp message: ' . $e->getMessage()
        ]);
    }
}

switch ($action) {
    case 'search_products':
        searchProducts();
        break;
        
    case 'search_barcode':
        searchByBarcode();
        break;
        
    case 'add_to_cart':
        addToCart();
        break;
        
    case 'update_cart':
        updateCart();
        break;
        
    case 'remove_from_cart':
        removeFromCart();
        break;
        
    case 'clear_cart':
        clearCart();
        break;
        
    case 'get_cart':
        getCart();
        break;
        
    case 'add_customer':
        addCustomer();
        break;
        
    case 'checkout':
        checkout();
        break;
        
    case 'get_receipt':
        getThermalReceipt();
        break;
        
    case 'get_whatsapp_message':
        getWhatsAppMessage();
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
