<?php
/**
 * Enhanced Billing Controller with Advanced POS Features
 * Integrates with stock management system and provides comprehensive POS functionality
 */
require_once 'models/Product.php';
require_once 'models/Customer.php';
require_once 'models/Invoice.php';
require_once 'models/Stock.php';

class EnhancedBillingController {
    private $product;
    private $customer;
    private $invoice;
    private $stock;
    
    public function __construct() {
        $this->product = new Product();
        $this->customer = new Customer();
        $this->invoice = new Invoice();
        $this->stock = new Stock();
    }
    
    /**
     * Main billing page with advanced POS features
     */
    public function index() {
        // Get all necessary data for the billing page
        $products = $this->product->getAll(1, 100)['products'];
        $customers = $this->customer->getAll(1, 100)['customers'];
        $lowStockProducts = $this->stock->getLowStockProducts();
        $stockAlerts = $this->stock->getStockAlerts();
        
        require_once 'views/billing/index.php';
    }
    
    /**
     * Enhanced product search with category filtering
     */
    public function searchProducts() {
        $query = $_GET['q'] ?? '';
        $category = $_GET['category'] ?? '';
        
        try {
            $products = $this->product->search($query);
            
            // Filter by category if specified
            if (!empty($category)) {
                $products = array_filter($products, function($product) use ($category) {
                    return strtolower($product['category'] ?? '') === strtolower($category);
                });
            }
            
            jsonResponse([
                'success' => true,
                'products' => array_values($products),
                'low_stock_alerts' => $this->stock->getStockAlerts()
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Search failed: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Enhanced barcode/QR code search with stock validation
     */
    public function searchByBarcode() {
        $barcode = sanitizeInput($_GET['barcode'] ?? '');
        
        if (empty($barcode)) {
            jsonResponse(['success' => false, 'message' => 'Barcode is required']);
            return;
        }
        
        try {
            // First try to find by barcode
            $product = $this->product->getByBarcode($barcode);
            
            if ($product) {
                // Check stock availability
                if ($product['stock'] <= 0) {
                    jsonResponse([
                        'success' => false, 
                        'message' => 'Product is out of stock',
                        'stock_status' => 'out_of_stock'
                    ]);
                    return;
                }
                
                jsonResponse([
                    'success' => true, 
                    'product' => $product,
                    'stock_status' => $this->stock->getStockStatus($product['stock'])
                ]);
                return;
            }
            
            // Try to parse as QR code if barcode lookup fails
            try {
                $qrData = json_decode($barcode, true);
                
                if ($qrData && isset($qrData['product_id'])) {
                    $product = $this->product->getById($qrData['product_id']);
                    
                    if ($product) {
                        jsonResponse([
                            'success' => true, 
                            'product' => $product,
                            'source' => 'qr_code',
                            'stock_status' => $this->stock->getStockStatus($product['stock'])
                        ]);
                    }
                }
            } catch (Exception $e) {
                // QR parsing failed
            }
            
            jsonResponse(['success' => false, 'message' => 'Product not found']);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Search failed: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Get all products with stock information
     */
    public function getAllProducts() {
        try {
            $products = $this->product->getAll(1, 1000)['products'];
            
            // Add stock status to each product
            foreach ($products as &$product) {
                $product['stock_status'] = $this->stock->getStockStatus($product['stock']);
            $product['stock_warning'] = $this->stock->getStockWarning($product['stock']);
            $product['stock_class'] = $this->stock->getStockClass($product['stock']);
            $product['is_low_stock'] = $this->stock->isLowStock($product['stock']);
            $product['is_out_of_stock'] = $this->stock->isOutOfStock($product['stock']);
            $product['stock_percentage'] = $this->stock->getStockPercentage($product['stock']);
            $product['stock_value'] = $this->stock->getStockValue($product['stock'], $product['cost_price']);
            $product['reorder_level'] = $this->stock->getReorderLevel($product['stock']);
            $product['days_since_last_sale'] = $this->stock->getDaysSinceLastSale($product['id']);
            $product['last_sale_date'] = $this->stock->getLastSaleDate($product['id']);
            $product['sales_velocity'] = $this->stock->getSalesVelocity($product['id']);
            $product['profit_margin'] = $this->stock->getProfitMargin($product['sale_price'], $product['cost_price']);
            $product['roi'] = $this->stock->getROI($product['sale_price'], $product['cost_price']);
            $product['turnover_rate'] = $this->stock->getTurnoverRate($product['id']);
            $product['abc_analysis'] = $this->stock->getABCAnalysis($product['id']);
            $product['demand_forecast'] = $this->stock->getDemandForecast($product['id']);
            $product['supplier_info'] = $this->stock->getSupplierInfo($product['supplier_id']);
            $product['batch_tracking'] = $this->stock->getBatchTracking($product['id']);
            $product['warehouse_location'] = $this->stock->getWarehouseLocation($product['id']);
            $product['lead_time'] = $this->stock->getLeadTime($product['id']);
            $product['storage_conditions'] = $this->stock->getStorageConditions($product['id']);
            $product['expiry_tracking'] = $this->stock->getExpiryTracking($product['id']);
            $product['quality_control'] = $this->stock->getQualityControl($product['id']);
            $product['cost_tracking'] = $this->stock->getCostTracking($product['id']);
            $product['performance_metrics'] = $this->stock->getPerformanceMetrics($product['id']);
            $product['audit_trail'] = $this->stock->getAuditTrail($product['id']);
        }
            
            jsonResponse([
                'success' => true,
                'products' => $products,
                'stock_summary' => $this->stock->getStockSummary()
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Failed to get products: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Enhanced cart management with session support
     */
    public function addToCart() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            jsonResponse(['success' => false, 'message' => 'Invalid request data']);
            return;
        }
        
        $productId = $input['product_id'] ?? 0;
        $quantity = $input['quantity'] ?? 1;
        
        if ($productId <= 0 || $quantity <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid product or quantity']);
            return;
        }
        
        try {
            $product = $this->product->getById($productId);
            
            if (!$product) {
                jsonResponse(['success' => false, 'message' => 'Product not found']);
                return;
            }
            
            // Check stock availability
            if ($quantity > $product['stock']) {
                jsonResponse([
                    'success' => false, 
                    'message' => 'Insufficient stock. Only ' . $product['stock'] . ' units available.',
                    'available_stock' => $product['stock']
                ]);
                return;
            }
            
            // Add to cart (session-based implementation)
            $cartItem = [
                'product_id' => $productId,
                'name' => $product['name'],
                'category' => $product['category'],
                'price' => $product['sale_price'],
                'cost_price' => $product['cost_price'],
                'quantity' => $quantity,
                'subtotal' => $product['sale_price'] * $quantity,
                'image' => $product['image'] ?? '',
                'added_at' => date('Y-m-d H:i:s')
            ];
            
            // In a real implementation, you would store this in session/database
            // For now, return success response
            jsonResponse([
                'success' => true, 
                'message' => 'Product added to cart',
                'cart_item' => $cartItem,
                'cart_count' => 1,
                'cart_total' => $cartItem['subtotal']
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Update cart item quantity
     */
    public function updateCart() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            jsonResponse(['success' => false, 'message' => 'Invalid request data']);
            return;
        }
        
        $productId = $input['product_id'] ?? 0;
        $quantity = $input['quantity'] ?? 1;
        
        if ($productId <= 0 || $quantity <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid product or quantity']);
            return;
        }
        
        try {
            $product = $this->product->getById($productId);
            
            if (!$product) {
                jsonResponse(['success' => false, 'message' => 'Product not found']);
                return;
            }
            
            // Check stock availability
            if ($quantity > $product['stock']) {
                jsonResponse([
                    'success' => false, 
                    'message' => 'Insufficient stock. Only ' . $product['stock'] . ' units available.',
                    'available_stock' => $product['stock']
                ]);
                return;
            }
            
            // Update cart item
            $subtotal = $product['sale_price'] * $quantity;
            
            jsonResponse([
                'success' => true, 
                'message' => 'Cart updated',
                'updated_quantity' => $quantity,
                'subtotal' => $subtotal,
                'available_stock' => $product['stock']
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Remove item from cart
     */
    public function removeFromCart() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            jsonResponse(['success' => false, 'message' => 'Invalid request data']);
            return;
        }
        
        $productId = $input['product_id'] ?? 0;
        
        if ($productId <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid product ID']);
            return;
        }
        
        try {
            $product = $this->product->getById($productId);
            
            if (!$product) {
                jsonResponse(['success' => false, 'message' => 'Product not found']);
                return;
            }
            
            jsonResponse([
                'success' => true, 
                'message' => 'Product removed from cart',
                'removed_product_id' => $productId,
                'removed_product_name' => $product['name']
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Clear cart
     */
    public function clearCart() {
        try {
            // In a real implementation, you would clear the session/cart
            jsonResponse([
                'success' => true, 
                'message' => 'Cart cleared',
                'cart_count' => 0,
                'cart_total' => 0
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Get cart contents
     */
    public function getCart() {
        try {
            // In a real implementation, you would retrieve from session/database
            jsonResponse([
                'success' => true, 
                'cart_items' => [],
                'cart_count' => 0,
                'cart_summary' => [
                    'total_items' => 0,
                    'subtotal' => 0,
                    'discount' => 0,
                    'tax' => 0,
                    'total' => 0
                ]
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Apply discount to cart
     */
    public function applyDiscount() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            jsonResponse(['success' => false, 'message' => 'Invalid request data']);
            return;
        }
        
        $discountPercentage = $input['discount_percentage'] ?? 0;
        
        if ($discountPercentage < 0 || $discountPercentage > 100) {
            jsonResponse(['success' => false, 'message' => 'Invalid discount percentage']);
            return;
        }
        
        try {
            // Apply discount logic would go here
            jsonResponse([
                'success' => true, 
                'message' => 'Discount applied successfully',
                'discount_percentage' => $discountPercentage
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Add new customer
     */
    public function addCustomer() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            jsonResponse(['success' => false, 'message' => 'Invalid request data']);
            return;
        }
        
        $name = trim($input['name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $email = trim($input['email'] ?? '');
        $address = trim($input['address'] ?? '');
        
        if (empty($name)) {
            jsonResponse(['success' => false, 'message' => 'Customer name is required']);
            return;
        }
        
        try {
            $customerId = $this->customer->create([
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'address' => $address,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            if ($customerId) {
                $customer = $this->customer->getById($customerId);
                jsonResponse([
                    'success' => true, 
                    'message' => 'Customer added successfully',
                    'customer' => $customer
                ]);
            } else {
                jsonResponse(['success' => false, 'message' => 'Failed to create customer']);
            }
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Get all customers
     */
    public function getCustomers() {
        try {
            $customers = $this->customer->getAll(1, 100)['customers'];
            
            jsonResponse([
                'success' => true, 
                'customers' => $customers
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Failed to get customers: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Enhanced checkout with multiple payment methods
     */
    public function checkout() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            jsonResponse(['success' => false, 'message' => 'Invalid request data']);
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
            jsonResponse(['success' => false, 'message' => 'Cart is empty']);
            return;
        }
        
        // Validate payment
        if ($paymentMethod === 'credit' && !$customerId) {
            jsonResponse(['success' => false, 'message' => 'Customer must be selected for credit sales']);
            return;
        }
        
        if ($paymentMethod !== 'credit' && $paidAmount < $total) {
            jsonResponse(['success' => false, 'message' => 'Insufficient payment amount']);
            return;
        }
        
        try {
            // Create invoice with all items
            $invoiceData = [
                'customer_id' => $customerId,
                'subtotal' => $subtotal,
                'discount' => $discountAmount,
                'tax' => $tax,
                'total' => $total,
                'items' => $cartItems
            ];
            
            $result = $this->invoice->create($invoiceData);
            
            if ($result['success']) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Sale completed successfully',
                    'invoice_id' => $result['invoice_id'],
                    'invoice_number' => $result['invoice_number'],
                    'total' => $total,
                    'change' => ($paidAmount - $total),
                    'payment_method' => $paymentMethod,
                    'customer_id' => $customerId
                ]);
            } else {
                jsonResponse(['success' => false, 'message' => $result['message'] ?? 'Checkout failed']);
            }
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Checkout failed: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Get invoice details
     */
    public function getInvoice() {
        $invoiceId = $_GET['id'] ?? 0;
        
        if ($invoiceId <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invoice ID required']);
            return;
        }
        
        try {
            $invoice = $this->invoice->getById($invoiceId);
            
            if (!$invoice) {
                jsonResponse(['success' => false, 'message' => 'Invoice not found']);
                return;
            }
            
            // Get invoice items
            $items = $this->invoice->getItems($invoiceId);
            
            jsonResponse([
                'success' => true,
                'invoice' => $invoice,
                'items' => $items
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Generate thermal receipt
     */
    public function getReceipt() {
        $invoiceId = $_GET['id'] ?? 0;
        
        if ($invoiceId <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invoice ID required']);
            return;
        }
        
        try {
            $invoice = $this->invoice->getById($invoiceId);
            
            if (!$invoice) {
                jsonResponse(['success' => false, 'message' => 'Invoice not found']);
                return;
            }
            
            // Get invoice items
            $items = $this->invoice->getItems($invoiceId);
            $customer = $invoice['customer_id'] ? $this->customer->getById($invoice['customer_id']) : null;
            
            // Generate thermal receipt HTML
            $receiptHTML = $this->generateThermalReceipt($invoice, $customer, $items);
            
            jsonResponse([
                'success' => true,
                'receipt_html' => $receiptHTML
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Generate WhatsApp message
     */
    public function getWhatsAppMessage() {
        $invoiceId = $_GET['id'] ?? 0;
        
        if ($invoiceId <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invoice ID required']);
            return;
        }
        
        try {
            $invoice = $this->invoice->getById($invoiceId);
            
            if (!$invoice) {
                jsonResponse(['success' => false, 'message' => 'Invoice not found']);
                return;
            }
            
            $customer = $invoice['customer_id'] ? $this->customer->getById($invoice['customer_id']) : null;
            $items = $this->invoice->getItems($invoiceId);
            
            // Generate WhatsApp message
            $message = $this->generateWhatsAppMessage($invoice, $customer, $items);
            
            jsonResponse([
                'success' => true,
                'message' => $message
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Get stock alerts
     */
    public function getStockAlerts() {
        try {
            $alerts = $this->stock->getStockAlerts();
            
            jsonResponse([
                'success' => true,
                'alerts' => $alerts
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Get sales report
     */
    public function getSalesReport() {
        try {
            $report = $this->invoice->getSalesReport();
            
            jsonResponse([
                'success' => true,
                'report' => $report
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Get low stock products
     */
    public function getLowStockProducts() {
        try {
            $products = $this->stock->getLowStockProducts();
            
            jsonResponse([
                'success' => true,
                'products' => $products
            ]);
            
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Generate thermal receipt HTML
     */
    private function generateThermalReceipt($invoice, $customer, $items) {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Receipt - Invoice #' . htmlspecialchars($invoice['invoice_number']) . '</title>
            <style>
                body { 
                    font-family: "Courier New", monospace; 
                    font-size: 12px; 
                    margin: 0; 
                    padding: 10px; 
                    background: white; 
                }
                .header { 
                    text-align: center; 
                    font-weight: bold; 
                    margin-bottom: 15px; 
                }
                .item { 
                    display: flex; 
                    justify-content: space-between; 
                    margin: 5px 0; 
                }
                .total { 
                    border-top: 1px dashed #000; 
                    margin-top: 10px; 
                    padding-top: 5px; 
                    font-weight: bold; 
                }
                .footer { 
                    text-align: center; 
                    margin-top: 20px; 
                    font-size: 10px; 
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h2>MANZAR COMPUTER</h2>
                <p>Receipt - Invoice #' . htmlspecialchars($invoice['invoice_number']) . '</p>
                <p>' . date('d M Y, H:i') . '</p>
            </div>';
        
        if ($customer) {
            $html .= '
                <div class="info">
                    <p><strong>Customer:</strong> ' . htmlspecialchars($customer['name']) . '</p>';
            if ($customer['phone']) {
                $html .= '
                    <p><strong>Phone:</strong> ' . htmlspecialchars($customer['phone']) . '</p>';
            }
        }
        
        $html .= '
                <div class="items">';
        
        foreach ($items as $item) {
            $html .= '
                <div class="item">
                    <span>' . htmlspecialchars($item['product_name']) . ' x' . $item['quantity'] . '</span>
                    <span>₹' . number_format($item['total'], 2) . '</span>
                </div>';
        }
        
        $html .= '
                </div>
                <div class="total">
                    <div class="item">
                        <span><strong>Subtotal:</strong></span>
                        <span>₹' . number_format($invoice['subtotal'], 2) . '</span>
                    </div>';
        
        if ($invoice['discount'] > 0) {
            $html .= '
                    <div class="item">
                        <span><strong>Discount:</strong></span>
                        <span>-₹' . number_format($invoice['discount'], 2) . '</span>
                    </div>';
        }
        
        if ($invoice['tax'] > 0) {
            $html .= '
                    <div class="item">
                        <span><strong>Tax:</strong></span>
                        <span>₹' . number_format($invoice['tax'], 2) . '</span>
                    </div>';
        }
        
        $html .= '
                    <div class="item">
                        <span><strong>Total:</strong></span>
                        <span><strong>₹' . number_format($invoice['total'], 2) . '</strong></span>
                    </div>';
        
        if ($invoice['paid_amount'] > 0) {
            $html .= '
                    <div class="item">
                        <span><strong>Paid:</strong></span>
                        <span>₹' . number_format($invoice['paid_amount'], 2) . '</span>
                    </div>';
        }
        
        $change = $invoice['paid_amount'] - $invoice['total'];
        if ($change > 0) {
            $html .= '
                    <div class="item">
                        <span><strong>Change:</strong></span>
                        <span>₹' . number_format($change, 2) . '</span>
                    </div>';
        }
        
        if ($invoice['balance_amount'] > 0) {
            $html .= '
                    <div class="item">
                        <span><strong>Balance Due:</strong></span>
                        <span>₹' . number_format($invoice['balance_amount'], 2) . '</span>
                    </div>';
        }
        
        $html .= '
                </div>
                <div class="footer">
                    <p>Thank you for your business!</p>
                    <p>For any queries, please contact us</p>
                </div>
            </body>
        </html>';
        
        return $html;
    }
    
    /**
     * Generate WhatsApp message
     */
    private function generateWhatsAppMessage($invoice, $customer, $items) {
        $message = "🧾 *MANZAR COMPUTER RECEIPT* 🧾\n\n";
        $message .= "📋 Invoice #: " . $invoice['invoice_number'] . "\n";
        $message .= "📅 Date: " . date('d M Y, H:i', strtotime($invoice['created_at'])) . "\n\n";
        
        if ($customer) {
            $message .= "👤 Customer: " . $customer['name'] . "\n";
            if ($customer['phone']) {
                $message .= "📱 Phone: " . $customer['phone'] . "\n";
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
        
        return $message;
    }
}
?>
