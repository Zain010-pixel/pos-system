function getCustomers() {
    try {
        $db = new Database();
        $stmt = $db->conn->prepare("
            SELECT id, name, phone, email, balance, total_purchases 
            FROM customers 
            ORDER BY name ASC
        ");
        $stmt->execute();
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'customers' => $customers]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Failed to get customers: ' . $e->getMessage()]);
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
        $db = new Database();
        $stmt = $db->conn->prepare("
            INSERT INTO customers (name, phone, email, address, created_at) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $phone, $email, $address, date('Y-m-d H:i:s')]);
        $customerId = $db->conn->lastInsertId();
        
        echo json_encode(['success' => true, 'customer_id' => $customerId]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Failed to add customer: ' . $e->getMessage()]);
    }
}

function processSale() {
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
    $subtotal = str_replace(['₹', ','], '', $input['subtotal'] ?? '0');
    $discountAmount = str_replace(['₹', ','], '', $input['discount_amount'] ?? '0');
    $tax = str_replace(['₹', ','], '', $input['tax'] ?? '0');
    $total = str_replace(['₹', ','], '', $input['total'] ?? '0');
    
    if (empty($cartItems)) {
        echo json_encode(['success' => false, 'message' => 'Cart is empty']);
        return;
    }
    
    try {
        $db = new Database();
        $db->conn->beginTransaction();
        
        // Generate invoice number
        $invoiceNumber = $db->generateInvoiceNumber();
        
        // Create invoice
        $stmt = $db->conn->prepare("
            INSERT INTO invoices (
                invoice_number, customer_id, subtotal, discount, tax, total, 
                paid_amount, balance_amount, payment_method, payment_status, 
                created_at, profit
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $invoiceNumber,
            $customerId,
            $subtotal,
            $discountAmount,
            $tax,
            $total,
            $paidAmount,
            $paymentMethod === 'credit' ? $total : ($total - $paidAmount),
            $paymentMethod,
            $paymentMethod === 'credit' ? 'credit' : ($paidAmount >= $total ? 'paid' : 'partial'),
            date('Y-m-d H:i:s'),
            0 // Will calculate profit
        ]);
        
        $invoiceId = $db->conn->lastInsertId();
        
        // Add invoice items and update stock
        $totalProfit = 0;
        foreach ($cartItems as $item) {
            $productId = $item['product_id'];
            $quantity = $item['quantity'];
            $unitPrice = $item['price'];
            $unitCost = $item['cost_price'];
            $itemTotal = $unitPrice * $quantity;
            
            // Calculate profit
            $itemProfit = ($unitPrice - $unitCost) * $quantity;
            $totalProfit += $itemProfit;
            
            // Add invoice item
            $stmt = $db->conn->prepare("
                INSERT INTO invoice_items (
                    invoice_id, product_id, quantity, price, cost_price, total
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$invoiceId, $productId, $quantity, $unitPrice, $unitCost, $itemTotal]);
            
            // Update product stock
            $stmt = $db->conn->prepare("
                UPDATE products SET stock = stock - ? WHERE id = ?
            ");
            $stmt->execute([$quantity, $productId]);
        }
        
        // Update customer balance if credit sale
        if ($customerId && $paymentMethod === 'credit') {
            $balance = $total;
            $stmt = $db->conn->prepare("
                UPDATE customers SET 
                    balance = balance + COALESCE(balance, 0),
                    total_purchases = total_purchases + 1
                WHERE id = ?
            ");
            $stmt->execute([$balance, $customerId, $total]);
        }
        
        $db->conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Sale completed successfully',
            'invoice_id' => $invoiceId,
            'invoice_number' => $invoiceNumber,
            'total' => $total,
            'change' => ($paidAmount - $total)
        ]);
        
    } catch (Exception $e) {
        $db->conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'Sale failed: ' . $e->getMessage()]);
    }
}

function getProduct() {
    $productId = $_GET['id'] ?? 0;
    
    if ($productId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Product ID required']);
        return;
    }
    
    try {
        $db = new Database();
        $stmt = $db->conn->prepare("
            SELECT p.*, c.company_name as supplier_name 
            FROM products p 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            WHERE p.id = ?
        ");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            echo json_encode(['success' => true, 'product' => $product]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function getWhatsAppMessage() {
    $invoiceId = $_GET['invoice_id'] ?? 0;
    
    if ($invoiceId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invoice ID required']);
        return;
    }
    
    try {
        $db = new Database();
        
        // Get invoice details
        $stmt = $db->conn->prepare("
            SELECT i.*, c.name as customer_name, c.phone as customer_phone 
            FROM invoices i 
            LEFT JOIN customers c ON i.customer_id = c.id 
            WHERE i.id = ?
        ");
        $stmt->execute([$invoiceId]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$invoice) {
            echo json_encode(['success' => false, 'message' => 'Invoice not found']);
            return;
        }
        
        // Get invoice items
        $stmt = $db->conn->prepare("
            SELECT ii.*, p.name as product_name 
            FROM invoice_items ii 
            JOIN products p ON ii.product_id = p.id 
            WHERE ii.invoice_id = ?
        ");
        $stmt->execute([$invoiceId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Create WhatsApp message
        $message = "🧾 *MANZAR COMPUTER RECEIPT* 🧾\n\n";
        $message .= "📋 Invoice #: " . $invoice['invoice_number'] . "\n";
        $message .= "📅 Date: " . date('d M Y, H:i', strtotime($invoice['created_at'])) . "\n\n";
        
        if ($invoice['customer_name']) {
            $message .= "👤 Customer: " . $invoice['customer_name'] . "\n";
            if ($invoice['customer_phone']) {
                $message .= "📱 Phone: " . $invoice['customer_phone'] . "\n";
            }
            $message .= "\n";
        }
        
        $message .= "📋 Items:\n";
        foreach ($items as $item) {
            $message .= "• " . $item['product_name'] . " x" . $item['quantity'] . " = ₹" . number_format($item['total'], 2) . "\n";
        }
        
        $message .= "\n💰 Total Amount: ₹" . number_format($invoice['total'], 2) . "\n";
        
        if ($invoice['paid_amount'] > 0) {
            $message .= "💵 Paid Amount: ₹" . number_format($invoice['paid_amount'], 2) . "\n";
        }
        
        if ($invoice['balance_amount'] > 0) {
            $message .= "💳 Balance Due: ₹" . number_format($invoice['balance_amount'], 2) . "\n";
        }
        
        $change = $invoice['paid_amount'] - $invoice['total'];
        if ($change > 0) {
            $message .= "💸 Change: ₹" . number_format($change, 2) . "\n";
        }
        
        $message .= "\n🙏 Thank you for your business!";
        
        echo json_encode(['success' => true, 'message' => $message]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

// Barcode scanner functionality
function searchProductByBarcode($barcode) {
    $db = new Database();
    
    try {
        $stmt = $db->conn->prepare("
            SELECT p.*, s.company_name as supplier_name
            FROM products p
            LEFT JOIN suppliers s ON p.supplier_id = s.id
            WHERE p.product_code = ?
        ");
        $stmt->execute([$barcode]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($product) {
            echo json_encode(['success' => true, 'product' => $product]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Shopping cart functionality
function addToCart($productId, $quantity, $price) {
    session_start();
    
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Check if product already in cart
    foreach ($_SESSION['cart'] as $item) {
        if ($item['product_id'] == $productId) {
            // Update quantity if already exists
            $_SESSION['cart'][$productId]['quantity'] += $quantity;
            echo json_encode(['success' => true, 'message' => 'Product quantity updated in cart']);
            return;
        }
    }
    
    // Add new item to cart
    $_SESSION['cart'][$productId] = [
        'product_id' => $productId,
        'quantity' => $quantity,
        'price' => $price,
        'added_at' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode(['success' => true, 'message' => 'Product added to cart', 'cart_count' => count($_SESSION['cart'])]);
}

function removeFromCart($productId) {
    session_start();
    
    if (isset($_SESSION['cart'][$productId])) {
        unset($_SESSION['cart'][$productId]);
        echo json_encode(['success' => true, 'message' => 'Product removed from cart', 'cart_count' => count($_SESSION['cart'])]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not found in cart']);
    }
}

function updateCartItem($productId, $quantity) {
    session_start();
    
    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId]['quantity'] = $quantity;
        echo json_encode(['success' => true, 'message' => 'Cart item updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not found in cart']);
    }
}

function getCart() {
    session_start();
    
    $cart = $_SESSION['cart'] ?? [];
    $cartDetails = [];
    
    foreach ($cart as $productId => $item) {
        $cartDetails[] = [
            'product_id' => $productId,
            'quantity' => $item['quantity'],
            'price' => $item['price']
        ];
    }
    
    echo json_encode(['success' => true, 'cart' => $cartDetails, 'cart_count' => count($cartDetails)]);
}

function clearCart() {
    session_start();
    $_SESSION['cart'] = [];
    echo json_encode(['success' => true, 'message' => 'Cart cleared']);
}

function getCustomers() {
?>
