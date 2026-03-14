<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

// Database connection
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// AJAX Handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    switch ($action) {
        case 'search_product':
            $search = $_POST['search'] ?? '';
            
            try {
                if (empty($search)) {
                    $query = "SELECT id, name, product_code, sale_price, stock 
                             FROM products 
                             ORDER BY id DESC LIMIT 10";
                    $stmt = $conn->prepare($query);
                } else {
                    $query = "SELECT id, name, product_code, sale_price, stock 
                             FROM products 
                             WHERE (name LIKE :search OR product_code LIKE :search) 
                             ORDER BY name ASC LIMIT 20";
                    $stmt = $conn->prepare($query);
                    $searchParam = "%$search%";
                    $stmt->bindParam(':search', $searchParam);
                }
                $stmt->execute();
                $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'products' => $products]);
                exit;
                
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
                exit;
            }
            
        case 'add_customer':
            $name = trim($_POST['name']);
            $phone = trim($_POST['phone']);
            $address = trim($_POST['address']);
            
            if (empty($name) || empty($phone)) {
                echo json_encode(['success' => false, 'message' => 'Name and phone are required']);
                exit;
            }
            
            $query = "INSERT INTO customers (name, phone, address) VALUES (:name, :phone, :address)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':address', $address);
            
            if ($stmt->execute()) {
                $customer_id = $conn->lastInsertId();
                echo json_encode([
                    'success' => true, 
                    'customer_id' => $customer_id, 
                    'name' => $name, 
                    'phone' => $phone
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add customer']);
            }
            exit;
            
        case 'get_customers':
            $search = $_POST['search'] ?? '';
            
            try {
                if (empty($search)) {
                    $query = "SELECT id, name, phone FROM customers 
                             ORDER BY id DESC LIMIT 10";
                    $stmt = $conn->prepare($query);
                } else {
                    $query = "SELECT id, name, phone FROM customers 
                             WHERE name LIKE :search OR phone LIKE :search 
                             ORDER BY name ASC LIMIT 10";
                    $stmt = $conn->prepare($query);
                    $searchParam = "%$search%";
                    $stmt->bindParam(':search', $searchParam);
                }
                $stmt->execute();
                $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo json_encode(['success' => true, 'customers' => $customers]);
                exit;
                
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
                exit;
            }
            
        case 'complete_sale':
            $saleData = json_decode($_POST['sale_data'] ?? '{}', true);
            
            if (empty($saleData)) {
                echo json_encode(['success' => false, 'message' => 'Invalid sale data']);
                exit;
            }
            
            try {
                $conn->beginTransaction();
                
                // Insert sale
                $query = "INSERT INTO sales (customer_id, total_amount, paid_amount, payment_status, created_at) 
                         VALUES (:customer_id, :total_amount, :paid_amount, :payment_status, NOW())";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':customer_id', $saleData['customer_id']);
                $stmt->bindParam(':total_amount', $saleData['net_payable']);
                $stmt->bindParam(':paid_amount', $saleData['paid_amount']);
                $paymentStatus = (floatval($saleData['paid_amount']) >= floatval($saleData['net_payable'])) ? 'Paid' : 'Pending';
                $stmt->bindParam(':payment_status', $paymentStatus);
                $stmt->execute();
                $sale_id = $conn->lastInsertId();
                
                // Insert sale items and update stock
                foreach ($saleData['items'] as $item) {
                    // Insert sale item
                    $itemQuery = "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) 
                                  VALUES (:sale_id, :product_id, :quantity, :unit_price, :subtotal)";
                    $itemStmt = $conn->prepare($itemQuery);
                    $itemStmt->bindParam(':sale_id', $sale_id);
                    $itemStmt->bindParam(':product_id', $item['product_id']);
                    $itemStmt->bindParam(':quantity', $item['quantity']);
                    $itemStmt->bindParam(':unit_price', $item['price']);
                    $itemStmt->bindParam(':subtotal', $item['total']);
                    $itemStmt->execute();
                    
                    // Update stock
                    $updateQuery = "UPDATE products SET stock = stock - :quantity WHERE id = :product_id";
                    $updateStmt = $conn->prepare($updateQuery);
                    $updateStmt->bindParam(':quantity', $item['quantity']);
                    $updateStmt->bindParam(':product_id', $item['product_id']);
                    $updateStmt->execute();
                }
                
                $conn->commit();
                
                $invoice_no = 'INV' . date('YmdHis') . $sale_id;
                
                echo json_encode([
                    'success' => true, 
                    'sale_id' => $sale_id,
                    'invoice_no' => $invoice_no,
                    'message' => 'Sale completed successfully'
                ]);
                
            } catch (Exception $e) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            }
            exit;
            
        case 'get_recent_sales':
            $date = date('Y-m-d');
            
            $query = "SELECT s.*, c.name as customer_name 
                     FROM sales s 
                     LEFT JOIN customers c ON s.customer_id = c.id 
                     WHERE DATE(s.created_at) = :date
                     ORDER BY s.created_at DESC LIMIT 20";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':date', $date);
            $stmt->execute();
            $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($sales as &$sale) {
                $sale['created_at'] = date('h:i A', strtotime($sale['created_at']));
            }
            
            echo json_encode(['success' => true, 'sales' => $sales]);
            exit;
    }
}

// Get recent sales for initial load
$recent_sales_query = "SELECT s.*, c.name as customer_name 
                      FROM sales s 
                      LEFT JOIN customers c ON s.customer_id = c.id 
                      WHERE DATE(s.created_at) = CURDATE() 
                      ORDER BY s.created_at DESC LIMIT 10";
$recent_sales_stmt = $conn->prepare($recent_sales_query);
$recent_sales_stmt->execute();
$recent_sales = $recent_sales_stmt->fetchAll(PDO::FETCH_ASSOC);

$title = 'Sale';
$pageTitle = 'Sale - Manzar POS';
ob_start();
?>

<!-- Page Content -->
<div class="p-4 bg-gradient-to-br from-blue-50 to-indigo-50 min-h-screen">
    <!-- Page Header -->
    <div class="mb-6">
        <div class="flex justify-between items-start mb-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 mb-2 flex items-center">
                    <img src="logo-white-01.png" alt="Manzar Computer Logo" class="w-12 h-12 rounded-lg shadow-lg mr-3 object-contain">
                    <span>Manzar Computer</span>
                    <span class="text-slate-400 ml-2">|</span>
                    <span class="ml-2 text-slate-700">Point of Sale</span>
                </h1>
                <p class="text-slate-600">Complete sales in 3 simple steps</p>
            </div>
            <div class="text-right">
                <div class="text-sm text-slate-500">Today's Date</div>
                <div class="text-lg font-semibold text-slate-900" id="currentDate"></div>
                <div class="text-sm text-slate-600" id="currentTime"></div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Side - Product Selection -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Product Search -->
            <div class="bg-white rounded-xl shadow-lg border border-blue-200 p-6">
                <h3 class="text-lg font-semibold text-slate-900 mb-4">🔍 Search Products</h3>
                
                <div class="space-y-4">
                    <!-- Barcode Scanner Input -->
                    <div class="relative">
                        <div id="barcodeScanner" class="relative">
                            <input type="text" id="barcodeInput" 
                                   class="w-full px-4 py-3 pr-12 border-2 border-green-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 font-mono text-lg transition-all duration-200"
                                   placeholder="📱 Scan barcode or type product code..." />
                            <div class="absolute right-3 top-3.5">
                                <i data-lucide="barcode" class="w-6 h-6 text-green-600"></i>
                            </div>
                            <div id="scanIndicator" class="absolute inset-0 border-2 border-green-500 rounded-lg pointer-events-none opacity-0 transition-opacity duration-300">
                                <div class="absolute top-0 left-0 right-0 h-0.5 bg-green-500 animate-pulse"></div>
                            </div>
                        </div>
                        <div class="mt-2 text-xs text-green-600 font-medium">
                            💡 Tip: Use barcode scanner or type product code and press Enter
                        </div>
                    </div>
                    
                    <!-- Manual Search Input -->
                    <div class="relative">
                        <input type="text" id="productSearch" 
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               placeholder="🔍 Type to search products by name..." />
                        <div class="absolute right-3 top-3.5">
                            <i data-lucide="search" class="w-5 h-5 text-slate-400"></i>
                        </div>
                    </div>
                </div>
                
                <div id="searchResults" class="max-h-96 overflow-y-auto mt-4"></div>
            </div>

            <!-- Cart Display -->
            <div class="bg-white rounded-xl shadow-lg border border-slate-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-slate-900">🛒 Shopping Cart</h3>
                    <span id="cartCount" class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm font-medium">0</span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-slate-200">
                                <th class="text-left py-2 text-slate-700 font-semibold">Product</th>
                                <th class="text-right py-2 text-slate-700 font-semibold">Price</th>
                                <th class="text-center py-2 text-slate-700 font-semibold">Qty</th>
                                <th class="text-right py-2 text-slate-700 font-semibold">Total</th>
                                <th class="text-center py-2 text-slate-700 font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody id="cartTable">
                            <!-- Cart items will be added here -->
                        </tbody>
                    </table>
                    <div id="emptyCart" class="text-center py-8 text-slate-400">
                        <p class="font-medium">Cart is empty</p>
                        <p class="text-sm mt-1">Search and add products to get started</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Customer & Payment -->
        <div class="space-y-6">
            <!-- Customer Information -->
            <div class="bg-white rounded-xl shadow-lg border border-slate-200 p-6">
                <h3 class="text-lg font-semibold text-slate-900 mb-4">👤 Customer Information</h3>
                
                <input type="hidden" id="selectedCustomerId" value="">
                
                <div class="space-y-4">
                    <div class="relative">
                        <input type="text" id="customerSearch" placeholder="Search customer (optional)..." 
                               class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg pl-10 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <i data-lucide="users" class="w-5 h-5 absolute left-3 top-3.5 text-slate-400"></i>
                    </div>
                    <div id="customerResults" class="absolute z-10 w-full bg-white border border-slate-200 rounded-lg shadow-lg max-h-48 overflow-y-auto hidden">
                        <!-- Results will be populated here -->
                    </div>
                    
                    <button onclick="openCustomerModal()" 
                            class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition font-medium">
                        + Add New Customer
                    </button>
                </div>
            </div>

            <!-- Payment & Bill Generation -->
            <div class="bg-white rounded-xl shadow-lg border border-green-200 p-6">
                <h3 class="text-lg font-semibold text-slate-900 mb-4">💳 Payment & Generate Bill</h3>
                
                <div class="space-y-4">
                    <!-- Payment Summary -->
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-4 border border-blue-200">
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-slate-600">Total Amount:</span>
                                <span class="font-bold text-blue-600" id="totalAmount">Rs.0.00</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600">Discount:</span>
                                <input type="number" id="discount" placeholder="0.00" min="0" step="0.01"
                                       class="w-20 px-2 py-1 bg-white border border-slate-300 rounded text-right focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-700 font-semibold">Net Payable:</span>
                                <span class="font-bold text-green-600" id="netPayable">Rs.0.00</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Payment Method:</label>
                        <select id="paymentMethod" class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="cash">💵 Cash</option>
                            <option value="card">💳 Card</option>
                            <option value="upi">📱 UPI</option>
                            <option value="bank">🏦 Bank Transfer</option>
                        </select>
                    </div>
                    
                    <!-- Amount Paid -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Amount Paid:</label>
                        <div class="flex space-x-2">
                            <input type="number" id="paidAmount" placeholder="0.00" min="0" step="0.01"
                                   class="flex-1 px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <button onclick="setNetPayableAmount()" class="px-4 py-3 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition font-medium">
                                Full Amount
                            </button>
                        </div>
                    </div>
                    
                    <!-- Balance Display -->
                    <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">Balance:</span>
                            <span class="font-bold text-slate-900" id="balance">Rs.0.00</span>
                        </div>
                        <div id="paymentStatus" class="hidden mt-2">
                            <span class="px-3 py-1 rounded-full text-sm font-medium"></span>
                        </div>
                    </div>
                    
                    <!-- Generate Bill Button -->
                    <button id="generateBillBtn" 
                            class="w-full py-3 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white rounded-lg transition font-bold flex items-center justify-center">
                        <i data-lucide="file-text" class="w-5 h-5 mr-2"></i>
                        Generate Bill & Complete Sale
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Sales Table -->
    <div class="mt-8 bg-white rounded-xl shadow-lg border border-slate-200 p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-semibold text-slate-900">Today's Recent Sales</h2>
            <button onclick="loadRecentSales()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
                🔄 Refresh
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-200">
                        <th class="text-left py-2 text-slate-700 font-semibold">Invoice #</th>
                        <th class="text-left py-2 text-slate-700 font-semibold">Customer</th>
                        <th class="text-right py-2 text-slate-700 font-semibold">Total</th>
                        <th class="text-right py-2 text-slate-700 font-semibold">Paid</th>
                        <th class="text-right py-2 text-slate-700 font-semibold">Balance</th>
                        <th class="text-center py-2 text-slate-700 font-semibold">Status</th>
                        <th class="text-left py-2 text-slate-700 font-semibold">Time</th>
                    </tr>
                </thead>
                <tbody id="recentSalesTable">
                    <?php foreach ($recent_sales as $sale): ?>
                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                        <td class="py-2 text-slate-900"><?php echo $sale['id']; ?></td>
                        <td class="py-2 text-slate-900"><?php echo $sale['customer_name'] ?? 'Walk-in'; ?></td>
                        <td class="py-2 text-right text-slate-900">Rs.<?php echo number_format($sale['total_amount'], 2); ?></td>
                        <td class="py-2 text-right text-slate-900">Rs.<?php echo number_format($sale['paid_amount'], 2); ?></td>
                        <td class="py-2 text-right text-slate-900">Rs.<?php echo number_format($sale['total_amount'] - $sale['paid_amount'], 2); ?></td>
                        <td class="py-2 text-center">
                            <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo $sale['payment_status'] === 'Paid' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                <?php echo $sale['payment_status']; ?>
                            </span>
                        </td>
                        <td class="py-2 text-slate-900"><?php echo date('h:i A', strtotime($sale['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Customer Modal -->
<div id="customerModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl border border-slate-200 p-6 w-full max-w-md">
        <h3 class="text-xl font-semibold text-slate-900 mb-4">Add New Customer</h3>
        <form id="customerForm" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Name *</label>
                <input type="text" name="name" required 
                       class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Phone *</label>
                <input type="tel" name="phone" required 
                       class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Address</label>
                <textarea name="address" rows="3" 
                          class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            <div class="flex space-x-3">
                <button type="submit" 
                        class="flex-1 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition font-medium">
                    Save Customer
                </button>
                <button type="button" onclick="closeCustomerModal()" 
                        class="flex-1 py-3 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg transition font-medium">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Bill Preview Modal -->
<div id="billPreviewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-bold text-gray-800">🧾 Bill Preview</h3>
            <button onclick="closeBillPreview()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="billPreviewContent" class="overflow-y-auto max-h-[75vh]">
            <!-- Bill content will be inserted here -->
        </div>
        <div class="flex justify-center space-x-4 mt-6">
            <button onclick="shareBillImage()" class="px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded-lg font-medium flex items-center text-sm">
                <i class="fab fa-whatsapp mr-2"></i>Share via WhatsApp
            </button>
            <button onclick="downloadBillImage()" class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg font-medium flex items-center text-sm">
                <i class="fas fa-download mr-2"></i>Download Image
            </button>
            <button onclick="printBill()" class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white rounded-lg font-medium flex items-center text-sm">
                <i class="fas fa-print mr-2"></i>Print
            </button>
            <button onclick="closeBillPreview()" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg font-medium flex items-center text-sm">
                <i class="fas fa-times mr-2"></i>Close
            </button>
        </div>
    </div>
</div>

<script>
// Global variables
let cart = [];
let selectedCustomer = null;

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    setupEventListeners();
    updateCartDisplay();
    updateDateTime();
    
    // Load initial data
    performSearch('');
    loadRecentSales();
    
    // Update time every second
    setInterval(updateDateTime, 1000);
});

// Setup event listeners
function setupEventListeners() {
    // Barcode scanner input
    const barcodeInput = document.getElementById('barcodeInput');
    if (barcodeInput) {
        let scanTimeout;
        
        barcodeInput.addEventListener('input', function() {
            const value = this.value.trim();
            
            // Clear existing timeout
            if (scanTimeout) {
                clearTimeout(scanTimeout);
            }
            
            // Set a small delay to allow for complete barcode scan
            scanTimeout = setTimeout(() => {
                if (value.length >= 3) {
                    performBarcodeSearch(value);
                }
            }, 300);
        });
        
        // Handle Enter key for barcode scanning
        barcodeInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const value = this.value.trim();
                if (value) {
                    performBarcodeSearch(value);
                }
            }
        });
        
        // Auto-focus on barcode input when page loads
        barcodeInput.focus();
        
        // Handle barcode scanner rapid input (most scanners send data very quickly)
        let lastInputTime = 0;
        barcodeInput.addEventListener('keydown', function(e) {
            const currentTime = Date.now();
            const timeDiff = currentTime - lastInputTime;
            
            // If input is very rapid (less than 50ms between characters), likely from scanner
            if (timeDiff < 50 && e.key.length === 1) {
                // This is likely a barcode scanner input
                this.classList.add('bg-green-50');
            }
            
            lastInputTime = currentTime;
        });
    }
    
    // Product search
    const productSearch = document.getElementById('productSearch');
    if (productSearch) {
        productSearch.addEventListener('input', function() {
            performSearch(this.value.trim());
        });
    }
    
    // Customer search
    const customerSearch = document.getElementById('customerSearch');
    if (customerSearch) {
        customerSearch.addEventListener('input', function() {
            performCustomerSearch(this.value.trim());
        });
    }
    
    // Customer form
    const customerForm = document.getElementById('customerForm');
    if (customerForm) {
        customerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            addCustomer();
        });
    }
    
    // Generate bill button
    const generateBillBtn = document.getElementById('generateBillBtn');
    if (generateBillBtn) {
        generateBillBtn.addEventListener('click', finalizeSale);
    }
    
    // Payment inputs
    const discountInput = document.getElementById('discount');
    const paidAmountInput = document.getElementById('paidAmount');
    if (discountInput) discountInput.addEventListener('input', triggerPaymentUpdate);
    if (paidAmountInput) paidAmountInput.addEventListener('input', triggerPaymentUpdate);
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        const productSearch = document.getElementById('productSearch');
        const productResults = document.getElementById('searchResults');
        const customerSearch = document.getElementById('customerSearch');
        const customerResults = document.getElementById('customerResults');
        
        if (productSearch && productResults && !productSearch.contains(e.target) && !productResults.contains(e.target)) {
            productResults.style.display = 'none';
        }
        
        if (customerSearch && customerResults && !customerSearch.contains(e.target) && !customerResults.contains(e.target)) {
            customerResults.style.display = 'none';
        }
    });
}

// Update date and time
function updateDateTime() {
    const now = new Date();
    const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit' };
    
    const currentDate = document.getElementById('currentDate');
    const currentTime = document.getElementById('currentTime');
    
    if (currentDate) currentDate.textContent = now.toLocaleDateString('en-US', dateOptions);
    if (currentTime) currentTime.textContent = now.toLocaleTimeString('en-US', timeOptions);
}

// Product search
function performSearch(query) {
    const resultsDiv = document.getElementById('searchResults');
    if (!resultsDiv) return;
    
    resultsDiv.innerHTML = '<div class="p-4 text-center text-slate-500">🔍 Searching...</div>';
    
    const formData = new FormData();
    formData.append('action', 'search_product');
    formData.append('search', query);
    
    fetch('sale_clean_new.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        displaySearchResults(data);
    })
    .catch(error => {
        console.error('Search error:', error);
        resultsDiv.innerHTML = '<div class="p-4 text-red-500">❌ Search failed</div>';
    });
}

// Barcode search - searches by exact product code first
function performBarcodeSearch(barcode) {
    const resultsDiv = document.getElementById('searchResults');
    const scanIndicator = document.getElementById('scanIndicator');
    const barcodeInput = document.getElementById('barcodeInput');
    
    if (!resultsDiv) return;
    
    // Show scanning animation
    if (scanIndicator) {
        scanIndicator.style.opacity = '1';
    }
    barcodeInput.classList.add('ring-2', 'ring-green-500', 'ring-opacity-50');
    
    resultsDiv.innerHTML = '<div class="p-4 text-center text-green-500">📱 Scanning barcode...</div>';
    
    const formData = new FormData();
    formData.append('action', 'search_product');
    formData.append('search', barcode);
    
    fetch('sale_clean_new.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Hide scanning animation
        if (scanIndicator) {
            scanIndicator.style.opacity = '0';
        }
        barcodeInput.classList.remove('ring-2', 'ring-green-500', 'ring-opacity-50');
        
        if (data.success && data.products && data.products.length > 0) {
            // Try to find exact match first
            const exactMatch = data.products.find(product => product.product_code === barcode);
            if (exactMatch) {
                // Auto-add exact match to cart
                if (exactMatch.stock > 0) {
                    addToCart(exactMatch);
                    showNotification(`✅ Product added: ${exactMatch.name}`, 'success');
                    // Clear barcode input
                    barcodeInput.value = '';
                    resultsDiv.innerHTML = '';
                    
                    // Flash success animation
                    barcodeInput.classList.add('bg-green-100');
                    setTimeout(() => {
                        barcodeInput.classList.remove('bg-green-100');
                    }, 500);
                } else {
                    showNotification(`❌ Product out of stock: ${exactMatch.name}`, 'error');
                    // Flash error animation
                    barcodeInput.classList.add('bg-red-100');
                    setTimeout(() => {
                        barcodeInput.classList.remove('bg-red-100');
                    }, 500);
                }
            } else {
                // Show search results if no exact match
                displaySearchResults(data);
                showNotification('🔍 No exact match found. Showing similar products.', 'info');
            }
        } else {
            showNotification('❌ Product not found for this barcode', 'error');
            resultsDiv.innerHTML = '<div class="p-8 text-center text-slate-500">📦 No products found for this barcode</div>';
            
            // Flash error animation
            barcodeInput.classList.add('bg-red-100');
            setTimeout(() => {
                barcodeInput.classList.remove('bg-red-100');
            }, 500);
        }
    })
    .catch(error => {
        console.error('Barcode search error:', error);
        
        // Hide scanning animation
        if (scanIndicator) {
            scanIndicator.style.opacity = '0';
        }
        barcodeInput.classList.remove('ring-2', 'ring-green-500', 'ring-opacity-50');
        
        resultsDiv.innerHTML = '<div class="p-4 text-red-500">❌ Barcode scan failed</div>';
    });
}

// Display search results
function displaySearchResults(data) {
    const resultsDiv = document.getElementById('searchResults');
    if (!resultsDiv) return;
    
    resultsDiv.innerHTML = '';
    
    if (!data.success) {
        resultsDiv.innerHTML = '<div class="p-4 text-red-500">❌ ' + (data.message || 'Search failed') + '</div>';
        return;
    }
    
    if (!data.products || data.products.length === 0) {
        resultsDiv.innerHTML = '<div class="p-8 text-center text-slate-500">📦 No products found</div>';
        return;
    }
    
    data.products.forEach(product => {
        const canAdd = product.stock > 0;
        const productDiv = document.createElement('div');
        productDiv.className = `p-4 mb-2 border rounded-lg cursor-pointer transition-all ${
            canAdd ? 'bg-green-50 hover:bg-green-100 border-green-200' : 'bg-red-50 border-red-200 opacity-60'
        }`;
        
        productDiv.innerHTML = `
            <div class="flex justify-between items-center">
                <div class="flex-1">
                    <div class="font-semibold text-slate-900">${product.name}</div>
                    <div class="text-sm text-slate-600">Code: ${product.product_code}</div>
                    <div class="text-sm ${canAdd ? 'text-green-600' : 'text-red-600'}">
                        Stock: ${product.stock} ${canAdd ? '✅' : '❌'}
                    </div>
                </div>
                <div class="text-right">
                    <div class="font-bold text-slate-900">Rs.${parseFloat(product.sale_price).toFixed(2)}</div>
                    <div class="text-sm ${canAdd ? 'text-green-600' : 'text-red-600'}">
                        ${canAdd ? 'Click to add' : 'Out of stock'}
                    </div>
                </div>
            </div>
        `;
        
        if (canAdd) {
            productDiv.onclick = () => addToCart(product);
        }
        
        resultsDiv.appendChild(productDiv);
    });
    
    resultsDiv.style.display = 'block';
}

// Add product to cart
function addToCart(product) {
    const existingItem = cart.find(item => item.product_id == product.id);
    
    if (existingItem) {
        if (existingItem.quantity < product.stock) {
            existingItem.quantity++;
            showNotification('Product quantity updated', 'success');
        } else {
            showNotification('Insufficient stock', 'error');
            return;
        }
    } else {
        cart.push({
            product_id: product.id,
            name: product.name,
            code: product.product_code,
            unit_price: parseFloat(product.sale_price),
            quantity: 1,
            available_stock: product.stock
        });
        showNotification('Product added to cart', 'success');
    }
    
    // Clear search
    document.getElementById('searchResults').innerHTML = '';
    document.getElementById('productSearch').value = '';
    
    updateCartDisplay();
    triggerPaymentUpdate();
}

// Update cart display
function updateCartDisplay() {
    const tbody = document.getElementById('cartTable');
    const emptyCart = document.getElementById('emptyCart');
    const cartCount = document.getElementById('cartCount');
    
    if (!tbody || !emptyCart || !cartCount) return;
    
    if (cart.length === 0) {
        tbody.innerHTML = '';
        emptyCart.style.display = 'block';
        cartCount.textContent = '0';
        return;
    }
    
    emptyCart.style.display = 'none';
    cartCount.textContent = cart.length;
    
    tbody.innerHTML = cart.map((item, index) => {
        const subtotal = item.unit_price * item.quantity;
        
        return `
            <tr class="border-b border-slate-100">
                <td class="py-2">
                    <div class="font-medium text-slate-900">${item.name}</div>
                    <div class="text-xs text-slate-600">${item.code}</div>
                </td>
                <td class="py-2 text-right text-slate-900">Rs.${item.unit_price.toFixed(2)}</td>
                <td class="py-2 text-center">
                    <div class="flex items-center justify-center space-x-1">
                        <button onclick="updateQuantity(${index}, ${item.quantity - 1})" 
                                class="p-1 bg-slate-100 hover:bg-slate-200 rounded" 
                                ${item.quantity <= 1 ? 'disabled' : ''}>
                            <i data-lucide="minus" class="w-3 h-3"></i>
                        </button>
                        <span class="w-8 text-center">${item.quantity}</span>
                        <button onclick="updateQuantity(${index}, ${item.quantity + 1})" 
                                class="p-1 bg-slate-100 hover:bg-slate-200 rounded"
                                ${item.quantity >= item.available_stock ? 'disabled' : ''}>
                            <i data-lucide="plus" class="w-3 h-3"></i>
                        </button>
                    </div>
                </td>
                <td class="py-2 text-right font-semibold text-slate-900">Rs.${subtotal.toFixed(2)}</td>
                <td class="py-2 text-center">
                    <button onclick="removeFromCart(${index})" 
                            class="p-1 bg-red-100 hover:bg-red-200 text-red-600 rounded">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Update quantity
function updateQuantity(index, newQuantity) {
    if (newQuantity <= 0 || newQuantity > cart[index].available_stock) {
        showNotification('Invalid quantity', 'error');
        return;
    }
    cart[index].quantity = newQuantity;
    updateCartDisplay();
    triggerPaymentUpdate();
}

// Remove from cart
function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
    triggerPaymentUpdate();
}

// Trigger payment update
function triggerPaymentUpdate() {
    const subtotal = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const total = Math.max(0, subtotal - discount);
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const balance = paidAmount - total;
    
    const totalAmount = document.getElementById('totalAmount');
    const netPayable = document.getElementById('netPayable');
    const balanceElement = document.getElementById('balance');
    const paymentStatus = document.getElementById('paymentStatus');
    
    if (totalAmount) totalAmount.textContent = `Rs.${subtotal.toFixed(2)}`;
    if (netPayable) netPayable.textContent = `Rs.${total.toFixed(2)}`;
    if (balanceElement) {
        balanceElement.textContent = `Rs.${balance.toFixed(2)}`;
        balanceElement.style.color = balance >= 0 ? '#16a34a' : '#dc2626';
    }
    
    if (paymentStatus && cart.length > 0) {
        paymentStatus.classList.remove('hidden');
        const statusSpan = paymentStatus.querySelector('span');
        if (balance >= 0) {
            statusSpan.textContent = '✅ Paid';
            statusSpan.className = 'px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-700';
        } else {
            statusSpan.textContent = '⚠️ Pending';
            statusSpan.className = 'px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-700';
        }
    } else if (paymentStatus) {
        paymentStatus.classList.add('hidden');
    }
}

// Set net payable amount
function setNetPayableAmount() {
    const netPayableText = document.getElementById('netPayable').textContent;
    const netPayable = parseFloat(netPayableText.replace('Rs.', ''));
    document.getElementById('paidAmount').value = netPayable.toFixed(2);
    triggerPaymentUpdate();
}

// Customer search
function performCustomerSearch(query) {
    const resultsContainer = document.getElementById('customerResults');
    if (!resultsContainer || query.length < 2) {
        resultsContainer.style.display = 'none';
        return;
    }
    
    resultsContainer.innerHTML = '<div class="p-3 text-center text-slate-500">Searching...</div>';
    resultsContainer.style.display = 'block';
    
    const formData = new FormData();
    formData.append('action', 'get_customers');
    formData.append('search', query);
    
    fetch('sale_clean_new.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        displayCustomerResults(data);
    })
    .catch(error => {
        console.error('Customer search error:', error);
        resultsContainer.innerHTML = '<div class="p-3 text-red-500">Search error</div>';
    });
}

// Display customer results
function displayCustomerResults(data) {
    const container = document.getElementById('customerResults');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (!data.success || !data.customers || data.customers.length === 0) {
        container.innerHTML = '<div class="p-3 text-center text-slate-500">No customers found</div>';
        return;
    }
    
    data.customers.forEach(customer => {
        const customerDiv = document.createElement('div');
        customerDiv.className = 'p-3 hover:bg-slate-50 cursor-pointer border-b';
        customerDiv.innerHTML = `
            <div class="flex justify-between items-center">
                <div>
                    <div class="font-medium text-slate-900">${customer.name}</div>
                    <div class="text-sm text-slate-600">${customer.phone}</div>
                </div>
            </div>
        `;
        
        customerDiv.onclick = () => selectCustomer(customer.id, customer.name, customer.phone);
        container.appendChild(customerDiv);
    });
}

// Select customer
function selectCustomer(id, name, phone) {
    selectedCustomer = { id, name, phone };
    
    document.getElementById('customerResults').style.display = 'none';
    document.getElementById('customerSearch').value = name;
    document.getElementById('selectedCustomerId').value = id;
    
    showNotification(`Customer selected: ${name}`, 'success');
}

// Customer modal functions
function openCustomerModal() {
    document.getElementById('customerModal').classList.remove('hidden');
}

function closeCustomerModal() {
    document.getElementById('customerModal').classList.add('hidden');
    document.getElementById('customerForm').reset();
}

// Add customer
function addCustomer() {
    const formData = new FormData(document.getElementById('customerForm'));
    formData.append('action', 'add_customer');
    
    fetch('sale_clean_new.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            selectCustomer(data.customer_id, data.name, data.phone);
            closeCustomerModal();
            showNotification('Customer added successfully', 'success');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error adding customer:', error);
        showNotification('Error adding customer', 'error');
    });
}

// Finalize sale
function finalizeSale() {
    if (cart.length === 0) {
        showNotification('Cart is empty', 'error');
        return;
    }
    
    const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    
    if (paid < 0) {
        showNotification('Invalid payment amount', 'error');
        return;
    }
    
    const saleData = {
        customer_id: selectedCustomer ? selectedCustomer.id : null,
        net_payable: total - discount,
        paid_amount: paid,
        items: cart.map(item => ({
            product_id: item.product_id,
            quantity: item.quantity,
            price: item.unit_price,
            total: item.unit_price * item.quantity
        }))
    };
    
    const formData = new FormData();
    formData.append('action', 'complete_sale');
    formData.append('sale_data', JSON.stringify(saleData));
    
    fetch('sale_clean_new.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(`✅ Sale completed! Invoice #${data.sale_id}`, 'success');
            showBillPreview(data.sale_id, data.invoice_no);
            resetAfterSale();
            loadRecentSales();
        } else {
            showNotification(`❌ ${data.message}`, 'error');
        }
    })
    .catch(error => {
        console.error('Sale error:', error);
        showNotification('Network error occurred', 'error');
    });
}

// Reset after sale
function resetAfterSale() {
    cart = [];
    selectedCustomer = null;
    
    document.getElementById('selectedCustomerId').value = '';
    document.getElementById('customerSearch').value = '';
    document.getElementById('paidAmount').value = '';
    document.getElementById('discount').value = '0';
    document.getElementById('productSearch').value = '';
    
    updateCartDisplay();
    triggerPaymentUpdate();
    
    showNotification('🔄 Ready for next sale', 'info');
}

// Load recent sales
function loadRecentSales() {
    const formData = new FormData();
    formData.append('action', 'get_recent_sales');
    
    fetch('sale_clean_new.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayRecentSales(data.sales);
        }
    })
    .catch(error => {
        console.error('Error loading recent sales:', error);
    });
}

// Display recent sales
function displayRecentSales(sales) {
    const tbody = document.getElementById('recentSalesTable');
    if (!tbody) return;
    
    if (sales.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-8 text-slate-400">No sales found</td></tr>';
        return;
    }
    
    tbody.innerHTML = sales.map(sale => `
        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
            <td class="py-2 text-slate-900">#${sale.id}</td>
            <td class="py-2 text-slate-900">${sale.customer_name || 'Walk-in'}</td>
            <td class="py-2 text-right text-slate-900">Rs.${parseFloat(sale.total_amount).toFixed(2)}</td>
            <td class="py-2 text-right text-slate-900">Rs.${parseFloat(sale.paid_amount).toFixed(2)}</td>
            <td class="py-2 text-right text-slate-900">Rs.${(parseFloat(sale.total_amount) - parseFloat(sale.paid_amount)).toFixed(2)}</td>
            <td class="py-2 text-center">
                <span class="px-2 py-1 rounded-full text-xs font-medium ${
                    sale.payment_status === 'Paid' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
                }">
                    ${sale.payment_status}
                </span>
            </td>
            <td class="py-2 text-slate-900">${sale.created_at}</td>
        </tr>
    `).join('');
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 flex items-center space-x-2 transform transition-all duration-300 translate-x-full`;
    
    const colors = {
        success: 'bg-green-500 text-white',
        error: 'bg-red-500 text-white',
        info: 'bg-blue-500 text-white',
        warning: 'bg-yellow-500 text-white'
    };
    
    notification.className += ` ${colors[type] || colors.info}`;
    
    notification.innerHTML = `<span>${message}</span>`;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            if (notification.parentNode) {
                document.body.removeChild(notification);
            }
        }, 300);
    }, 3000);
}

// Bill and WhatsApp functions
function showBillPreview(saleId, invoiceNo) {
    const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    const balance = paid - (total - discount);
    
    // Create bill HTML for preview
    let billHTML = 
        '<div id="billContent" style="font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif; padding: 50px; max-width: 750px; margin: 0 auto; background: linear-gradient(145deg, #ffffff 0%, #f8f9fa 100%); border: 3px solid transparent; border-image: linear-gradient(45deg, #667eea, #764ba2, #667eea) 1; border-radius: 20px; box-shadow: 0 20px 40px rgba(0,0,0,0.1), 0 0 0 1px rgba(102, 126, 234, 0.1); position: relative; overflow: hidden;">' +
            '<div style="position: absolute; top: 0; left: 0; right: 0; height: 8px; background: linear-gradient(90deg, #667eea 0%, #764ba2 50%, #667eea 100%);"></div>' +
            '<div style="position: absolute; top: 8px; left: 0; right: 0; height: 2px; background: linear-gradient(90deg, rgba(102, 126, 234, 0.3) 0%, rgba(118, 75, 162, 0.3) 50%, rgba(102, 126, 234, 0.3) 100%);"></div>' +
            '<div style="text-align: center; margin-bottom: 40px; padding-bottom: 30px; border-bottom: 3px solid #e9ecef; position: relative;">' +
                '<div style="margin-bottom: 20px;">' +
                    '<div style="position: relative; display: inline-block;">' +
                        '<div style="position: absolute; top: -5px; left: -5px; right: -5px; bottom: -5px; background: linear-gradient(45deg, #667eea, #764ba2); border-radius: 15px; opacity: 0.1;"></div>' +
                        '<img src="logo-01.png" alt="Manzar Computer Logo" style="width: 160px; height: auto; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); border: 3px solid white; position: relative; z-index: 1;">' +
                    '</div>' +
                '</div>' +
                '<div style="font-size: 36px; font-weight: 300; margin: 30px 0 8px 0; color: #1a202c; text-shadow: 2px 2px 4px rgba(0,0,0,0.1); letter-spacing: -1px;">MANZAR COMPUTER</div>' +
                '<div style="font-size: 16px; color: #718096; margin-bottom: 20px; font-weight: 500; letter-spacing: 2px;">YOUR TRUSTED TECHNOLOGY PARTNER</div>' +
                '<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 18px 30px; border-radius: 15px; display: inline-block; margin: 20px 0; box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3); position: relative; overflow: hidden;">' +
                    '<div style="position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent); animation: shimmer 3s infinite;"></div>' +
                    '<div style="position: relative; z-index: 1;">' +
                        '<div style="font-size: 14px; font-weight: 600; margin-bottom: 5px; opacity: 0.9;">OFFICIAL INVOICE</div>' +
                        '<h3 style="margin: 0; font-size: 24px; font-weight: bold; letter-spacing: 1px;">#' + invoiceNo + '</h3>' +
                    '</div>' +
                '</div>' +
                '<div style="display: flex; justify-content: center; gap: 40px; margin-top: 30px; flex-wrap: wrap;">' +
                    '<div style="text-align: center; background: #f7fafc; padding: 15px 25px; border-radius: 12px; border: 1px solid #e2e8f0; min-width: 120px;">' +
                        '<div style="font-size: 12px; color: #a0aec0; font-weight: 600; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 1px;">Sale ID</div>' +
                        '<div style="font-size: 20px; font-weight: bold; color: #2d3748;">#' + saleId + '</div>' +
                    '</div>' +
                    '<div style="text-align: center; background: #f7fafc; padding: 15px 25px; border-radius: 12px; border: 1px solid #e2e8f0; min-width: 120px;">' +
                        '<div style="font-size: 12px; color: #a0aec0; font-weight: 600; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 1px;">Date</div>' +
                        '<div style="font-size: 16px; font-weight: bold; color: #2d3748;">' + new Date().toLocaleDateString() + '</div>' +
                    '</div>' +
                '</div>' +
                '<div style="margin-top: 25px; padding: 20px; background: linear-gradient(135deg, #edf2f7 0%, #e2e8f0 100%); border-radius: 15px; border: 1px solid #cbd5e0; position: relative;">' +
                    '<div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: linear-gradient(180deg, #667eea 0%, #764ba2 100%); border-radius: 15px 0 0 15px;"></div>' +
                    '<div style="padding-left: 15px;">' +
                        '<div style="font-size: 14px; color: #4a5568; margin-bottom: 8px;"><strong>BILL TO:</strong></div>' +
                        '<div style="font-size: 18px; font-weight: 600; color: #2d3748; margin-bottom: 5px;">' + (selectedCustomer ? selectedCustomer.name : 'Walk-in Customer') + '</div>' +
                        (selectedCustomer && selectedCustomer.phone ? '<div style="font-size: 14px; color: #718096;"><i style="margin-right: 8px;">📞</i>' + selectedCustomer.phone + '</div>' : '') +
                    '</div>' +
                '</div>' +
            '</div>' +
            '<table style="width: 100%; border-collapse: separate; border-spacing: 0; margin: 30px 0; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-radius: 15px; overflow: hidden; background: white;">' +
                '<thead>' +
                    '<tr style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; position: relative;">' +
                        '<th style="padding: 20px 15px; text-align: left; font-weight: 600; font-size: 14px; letter-spacing: 0.5px; border-right: 1px solid rgba(255,255,255,0.1);">#</th>' +
                        '<th style="padding: 20px 15px; text-align: left; font-weight: 600; font-size: 14px; letter-spacing: 0.5px; border-right: 1px solid rgba(255,255,255,0.1);">PRODUCT DETAILS</th>' +
                        '<th style="padding: 20px 15px; text-align: right; font-weight: 600; font-size: 14px; letter-spacing: 0.5px; border-right: 1px solid rgba(255,255,255,0.1);">UNIT PRICE</th>' +
                        '<th style="padding: 20px 15px; text-align: center; font-weight: 600; font-size: 14px; letter-spacing: 0.5px; border-right: 1px solid rgba(255,255,255,0.1);">QUANTITY</th>' +
                        '<th style="padding: 20px 15px; text-align: right; font-weight: 600; font-size: 14px; letter-spacing: 0.5px;">TOTAL</th>' +
                    '</tr>' +
                '</thead>' +
                '<tbody>';
    
    for (let i = 0; i < cart.length; i++) {
        const item = cart[i];
        billHTML += 
            '<tr style="' + (i % 2 === 0 ? 'background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);' : 'background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);') + ' transition: all 0.3s ease;">' +
                '<td style="padding: 18px 15px; font-size: 15px; font-weight: 600; color: #4a5568; border-bottom: 1px solid #e2e8f0;">' + (i + 1) + '</td>' +
                '<td style="padding: 18px 15px; font-size: 15px; font-weight: 500; color: #2d3748; border-bottom: 1px solid #e2e8f0;">' +
                    '<div style="font-weight: 600; margin-bottom: 4px;">' + item.name + '</div>' +
                    '<div style="font-size: 12px; color: #718096;">Code: ' + item.code + '</div>' +
                '</td>' +
                '<td style="padding: 18px 15px; text-align: right; font-size: 15px; font-weight: 600; color: #4a5568; border-bottom: 1px solid #e2e8f0;">Rs.' + item.unit_price.toFixed(2) + '</td>' +
                '<td style="padding: 18px 15px; text-align: center; font-size: 15px; font-weight: 600; color: #4a5568; border-bottom: 1px solid #e2e8f0;">' +
                    '<div style="background: #edf2f7; padding: 8px 12px; border-radius: 8px; display: inline-block; min-width: 50px;">' + item.quantity + '</div>' +
                '</td>' +
                '<td style="padding: 18px 15px; text-align: right; font-size: 16px; font-weight: bold; color: #667eea; border-bottom: 1px solid #e2e8f0;">Rs.' + (item.unit_price * item.quantity).toFixed(2) + '</td>' +
            '</tr>';
    }
    
    billHTML += 
                '</tbody>' +
            '</table>' +
            '<div style="margin: 40px 0; padding: 30px; background: linear-gradient(145deg, #f7fafc 0%, #edf2f7 100%); border: 2px solid #e2e8f0; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); position: relative;">' +
                '<div style="position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: white; padding: 0 20px;">' +
                    '<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 8px 20px; border-radius: 20px; font-size: 12px; font-weight: 600; letter-spacing: 1px; text-transform: uppercase;">PAYMENT SUMMARY</div>' +
                '</div>' +
                '<div style="margin-top: 15px;">' +
                    '<div style="display: flex; justify-content: space-between; align-items: center; margin: 15px 0; padding: 12px 0; border-bottom: 1px solid #e2e8f0;">' +
                        '<div style="font-size: 16px; font-weight: 500; color: #4a5568;">Subtotal Amount</div>' +
                        '<div style="font-size: 18px; font-weight: 600; color: #2d3748;">Rs.' + total.toFixed(2) + '</div>' +
                    '</div>';
    if (discount > 0) {
        billHTML += '<div style="display: flex; justify-content: space-between; align-items: center; margin: 15px 0; padding: 12px 0; border-bottom: 1px solid #e2e8f0;">' +
                    '<div style="font-size: 16px; font-weight: 500; color: #48bb78;">Discount Applied</div>' +
                    '<div style="font-size: 18px; font-weight: 600; color: #48bb78;">-Rs.' + discount.toFixed(2) + '</div>' +
                '</div>';
    }
    billHTML += 
                    '<div style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0; padding: 20px 0; border-top: 2px solid #667eea; border-bottom: 2px solid #667eea;">' +
                        '<div style="font-size: 20px; font-weight: 600; color: #667eea;">Net Payable Amount</div>' +
                        '<div style="font-size: 28px; font-weight: bold; color: #667eea;">Rs.' + (total - discount).toFixed(2) + '</div>' +
                    '</div>' +
                    '<div style="display: flex; justify-content: space-between; align-items: center; margin: 15px 0; padding: 12px 0;">' +
                        '<div style="font-size: 16px; font-weight: 500; color: #4a5568;">Amount Paid</div>' +
                        '<div style="font-size: 18px; font-weight: 600; color: #2d3748;">Rs.' + paid.toFixed(2) + '</div>' +
                    '</div>' +
                    '<div style="display: flex; justify-content: space-between; align-items: center; margin: 15px 0; padding: 12px 0;">' +
                        '<div style="font-size: 16px; font-weight: 500; color: #4a5568;">Remaining Balance</div>' +
                        '<div style="font-size: 20px; font-weight: bold; color: ' + (balance >= 0 ? '#48bb78' : '#f56565') + ';">Rs.' + balance.toFixed(2) + '</div>' +
                    '</div>' +
                    '<div style="margin-top: 25px; padding: 20px; background: ' + (balance >= 0 ? 'linear-gradient(135deg, #c6f6d5 0%, #9ae6b4 100%)' : 'linear-gradient(135deg, #fed7d7 0%, #feb2b2 100%)') + '; border-radius: 15px; border: 2px solid ' + (balance >= 0 ? '#48bb78' : '#f56565') + '; text-align: center;">' +
                        '<div style="font-size: 18px; font-weight: bold; color: ' + (balance >= 0 ? '#22543d' : '#742a2a') + '; margin-bottom: 5px;">' +
                            (balance >= 0 ? '✅ PAYMENT COMPLETED' : '⏳ PAYMENT PENDING') +
                        '</div>' +
                        '<div style="font-size: 14px; color: ' + (balance >= 0 ? '#2f855a' : '#c53030') + ';">' +
                            (balance >= 0 ? 'Thank you for your payment!' : 'Remaining balance: Rs.' + Math.abs(balance).toFixed(2)) +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>' +
            '<div style="margin-top: 40px; text-align: center; padding: 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 20px; box-shadow: 0 15px 35px rgba(102, 126, 234, 0.3); position: relative; overflow: hidden;">' +
                '<div style="position: relative; z-index: 1;">' +
                    '<div style="font-size: 24px; font-weight: bold; margin-bottom: 10px;">THANK YOU FOR YOUR BUSINESS!</div>' +
                    '<div style="font-size: 16px; margin-bottom: 15px; opacity: 0.9;">We appreciate your trust in Manzar Computer</div>' +
                    '<div style="font-size: 14px; opacity: 0.8; margin-bottom: 8px;">📞 +92 311 5281027 | +92 333 5280228</div>' +
                    '<div style="font-size: 12px; opacity: 0.7;">📍 City Trade Center Tehsil Chowk, Chakwal</div>' +
                    '<div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.2); font-size: 12px; opacity: 0.6;">Developed by: Devlyx Solution | +923345182049 / +923395129192</div>' +
                '</div>' +
            '</div>' +
        '</div>';
    
    // Insert bill HTML into modal
    document.getElementById('billPreviewContent').innerHTML = billHTML;
    
    // Show modal
    document.getElementById('billPreviewModal').classList.remove('hidden');
    
    // Store current sale data for sharing
    window.currentBillData = {
        saleId: saleId,
        invoiceNo: invoiceNo,
        total: total,
        discount: discount,
        paid: paid,
        balance: balance,
        items: cart // Store cart items for bill generation
    };
}

function closeBillPreview() {
    document.getElementById('billPreviewModal').classList.add('hidden');
}

function shareBillImage() {
    if (!window.currentBillData) return;
    
    showNotification('📸 Generating bill image...', 'info');
    
    // Create a simplified bill element for WhatsApp sharing
    const simplifiedBillHTML = createSimplifiedBillHTML();
    
    // Create a temporary container for the simplified bill
    const tempContainer = document.createElement('div');
    tempContainer.innerHTML = simplifiedBillHTML;
    tempContainer.style.position = 'absolute';
    tempContainer.style.left = '-9999px';
    tempContainer.style.top = '-9999px';
    document.body.appendChild(tempContainer);
    
    const billElement = tempContainer.querySelector('#billContent');
    if (!billElement) {
        showNotification('❌ Bill content not found', 'error');
        document.body.removeChild(tempContainer);
        return;
    }
    
    html2canvas(billElement, {
        backgroundColor: '#ffffff',
        scale: 2,
        logging: false,
        useCORS: true
    }).then(function(canvas) {
        canvas.toBlob(function(blob) {
            const file = new File([blob], 'invoice_' + window.currentBillData.invoiceNo + '.png', { type: 'image/png' });
            
            // Clean up temporary container
            document.body.removeChild(tempContainer);
            
            // Try Web Share API first
            if (navigator.share && navigator.canShare && navigator.canShare({ files: [file] })) {
                navigator.share({
                    title: 'Invoice #' + window.currentBillData.invoiceNo,
                    text: 'Invoice from Manzar Computer',
                    files: [file]
                }).then(function() {
                    showNotification('✅ Bill shared successfully!', 'success');
                }).catch(function(error) {
                    console.log('Share cancelled, trying WhatsApp...', error);
                    shareViaWhatsAppImage(file);
                });
            } else {
                shareViaWhatsAppImage(file);
            }
        });
    }).catch(function(error) {
        console.error('Error generating image:', error);
        showNotification('❌ Failed to generate bill image', 'error');
        // Clean up temporary container
        if (tempContainer.parentNode) {
            document.body.removeChild(tempContainer);
        }
    });
}

function createSimplifiedBillHTML() {
    // Use stored bill data instead of cart to ensure values are available
    const total = window.currentBillData.total;
    const discount = window.currentBillData.discount;
    const paid = window.currentBillData.paid;
    const balance = window.currentBillData.balance;
    const items = window.currentBillData.items || []; // Use stored items
    
    let simplifiedHTML = 
        '<div id="billContent" style="font-family: Arial, sans-serif; padding: 15px; max-width: 500px; margin: 0 auto; background: white; border: 2px solid #000; border-radius: 8px; font-size: 14px;">' +
            '<div style="text-align: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #000; display: flex; flex-direction: column; align-items: center; background: white;">' +
                '<div style="margin-bottom: 10px;">' +
                    '<img src="logo-01.png" alt="Manzar Computer Logo" style="max-width: 80px; height: auto; display: block; margin: 0 auto;">' +
                '</div>' +
                '<div style="font-size: 18px; font-weight: bold; margin: 8px 0; color: #000;">MANZAR COMPUTER</div>' +
                '<div style="font-size: 12px; color: #000; margin-bottom: 10px;">OFFICIAL INVOICE</div>' +
                '<div style="background: #000; color: white; padding: 6px 15px; border-radius: 4px; display: inline-block; margin: 8px 0;">' +
                    '<h3 style="margin: 0; font-size: 16px; font-weight: bold;">#' + window.currentBillData.invoiceNo + '</h3>' +
                '</div>' +
                '<div style="margin-top: 10px; font-size: 11px; color: #000;">' +
                    '<div><strong>Sale ID:</strong> #' + window.currentBillData.saleId + '</div>' +
                    '<div><strong>Date:</strong> ' + new Date().toLocaleDateString() + '</div>' +
                '</div>' +
                '<div style="margin-top: 10px; padding: 10px; background: white; border-radius: 4px; text-align: left; width: 100%; border: 1px solid #000;">' +
                    '<div style="font-size: 12px; color: #000; margin-bottom: 4px;"><strong>BILL TO:</strong></div>' +
                    '<div style="font-size: 14px; font-weight: bold; color: #000;">' + (selectedCustomer ? selectedCustomer.name : 'Walk-in Customer') + '</div>' +
                    (selectedCustomer && selectedCustomer.phone ? '<div style="font-size: 11px; color: #000;">📞 ' + selectedCustomer.phone + '</div>' : '') +
                '</div>' +
            '</div>' +
            '<table style="width: 100%; border-collapse: collapse; margin: 15px 0; border: 2px solid #000; background: white; font-size: 12px;">' +
                '<thead>' +
                    '<tr style="background: #000; color: white;">' +
                        '<th style="padding: 8px; text-align: center; font-weight: bold; border: 1px solid #000; background: #000; color: white; font-size: 12px;">#</th>' +
                        '<th style="padding: 8px; text-align: left; font-weight: bold; border: 1px solid #000; background: #000; color: white; font-size: 12px;">PRODUCT</th>' +
                        '<th style="padding: 8px; text-align: right; font-weight: bold; border: 1px solid #000; background: #000; color: white; font-size: 12px;">PRICE</th>' +
                        '<th style="padding: 8px; text-align: center; font-weight: bold; border: 1px solid #000; background: #000; color: white; font-size: 12px;">QTY</th>' +
                        '<th style="padding: 8px; text-align: right; font-weight: bold; border: 1px solid #000; background: #000; color: white; font-size: 12px;">TOTAL</th>' +
                    '</tr>' +
                '</thead>' +
                '<tbody style="background: white;">';
    
    for (let i = 0; i < items.length; i++) {
        const item = items[i];
        simplifiedHTML += 
            '<tr style="' + (i % 2 === 0 ? 'background: #f9f9f9;' : 'background: white;') + '">' +
                '<td style="padding: 8px; text-align: center; border: 1px solid #000; font-weight: bold; color: #000; font-size: 12px;">' + (i + 1) + '</td>' +
                '<td style="padding: 8px; border: 1px solid #000; color: #000; font-size: 12px;">' +
                    '<div style="font-weight: bold; margin-bottom: 3px; color: #000;">' + item.name + '</div>' +
                    '<div style="font-size: 10px; color: #666;">Code: ' + item.code + '</div>' +
                '</td>' +
                '<td style="padding: 8px; text-align: right; border: 1px solid #000; color: #000; font-size: 12px;">Rs.' + item.unit_price.toFixed(2) + '</td>' +
                '<td style="padding: 8px; text-align: center; border: 1px solid #000; font-weight: bold; color: #000; font-size: 12px;">' + item.quantity + '</td>' +
                '<td style="padding: 8px; text-align: right; border: 1px solid #000; font-weight: bold; color: #000; font-size: 12px;">Rs.' + (item.unit_price * item.quantity).toFixed(2) + '</td>' +
            '</tr>';
    }
    
    simplifiedHTML += 
                '</tbody>' +
            '</table>' +
            '<div style="margin: 15px 0; padding: 15px; background: white; border: 2px solid #000; border-radius: 5px;">' +
                '<div style="font-size: 16px; font-weight: bold; text-align: center; margin-bottom: 15px; color: #000;">PAYMENT SUMMARY</div>' +
                '<div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0; border-bottom: 1px solid #000;">' +
                    '<div style="font-size: 14px; color: #000; font-weight: 600;">Subtotal</div>' +
                    '<div style="font-size: 14px; font-weight: bold; color: #000;">Rs.' + total.toFixed(2) + '</div>' +
                '</div>';
    if (discount > 0) {
        simplifiedHTML += '<div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0; border-bottom: 1px solid #000;">' +
                    '<div style="font-size: 14px; color: #000; font-weight: 600;">Discount</div>' +
                    '<div style="font-size: 14px; font-weight: bold; color: #000;">-Rs.' + discount.toFixed(2) + '</div>' +
                '</div>';
    }
    simplifiedHTML += 
                '<div style="display: flex; justify-content: space-between; margin: 15px 0; padding: 10px 0; border-top: 2px solid #000; border-bottom: 2px solid #000;">' +
                    '<div style="font-size: 16px; font-weight: bold; color: #000;">Net Amount</div>' +
                    '<div style="font-size: 16px; font-weight: bold; color: #000;">Rs.' + (total - discount).toFixed(2) + '</div>' +
                '</div>' +
                '<div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0;">' +
                    '<div style="font-size: 14px; color: #000; font-weight: 600;">Paid</div>' +
                    '<div style="font-size: 14px; font-weight: bold; color: #000;">Rs.' + paid.toFixed(2) + '</div>' +
                '</div>' +
                '<div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0;">' +
                    '<div style="font-size: 14px; color: #000; font-weight: 600;">Balance</div>' +
                    '<div style="font-size: 14px; font-weight: bold; color: #000;">Rs.' + balance.toFixed(2) + '</div>' +
                '</div>' +
                '<div style="margin-top: 20px; padding: 15px; background: white; border: 2px solid #000; border-radius: 5px;">' +
                    '<div style="font-size: 16px; font-weight: bold; text-align: center; margin-bottom: 10px; color: #000;">' +
                        (balance >= 0 ? '✅ PAYMENT COMPLETED' : '⏳ PAYMENT PENDING') +
                    '</div>' +
                    '<div style="font-size: 14px; color: #000; margin-top: 5px;">' +
                        (balance >= 0 ? 'Thank you for your payment!' : 'Remaining balance: Rs.' + Math.abs(balance).toFixed(2)) +
                    '</div>' +
                '</div>' +
                '<div style="margin-top: 20px; text-align: center; padding: 15px; background: white; border: 2px solid #000; border-radius: 5px;">' +
                    '<div style="font-size: 16px; font-weight: bold; margin-bottom: 10px; color: #000;">THANK YOU FOR YOUR BUSINESS!</div>' +
                    '<div style="font-size: 13px; margin-bottom: 8px; color: #000;">We appreciate your trust in Manzar Computer</div>' +
                    '<div style="font-size: 12px; margin-bottom: 6px; color: #000;">📞 +92 311 5281027 | +92 333 5280228</div>' +
                    '<div style="font-size: 11px; margin-top: 10px; padding-top: 10px; border-top: 1px solid #000; color: #000;">📍 City Trade Center Tehsil Chowk, Chakwal</div>' +
                    '<div style="font-size: 11px; margin-top: 8px; color: #000;">Developed by: Devlyx Solution | +923345182049 / +923395129192</div>' +
                '</div>' +
            '</div>' +
        '</div>'; return simplifiedHTML;
}

function shareViaWhatsAppImage(file) {
    const reader = new FileReader();
    reader.onload = function(e) {
        const dataUrl = e.target.result;
        
        // Create download link
        const downloadLink = document.createElement('a');
        downloadLink.href = dataUrl;
        downloadLink.download = 'invoice_' + window.currentBillData.invoiceNo + '.png';
        downloadLink.click();
        
        showNotification('📱 Image downloaded! Opening WhatsApp...', 'info');
        
        // Open WhatsApp with message
        setTimeout(function() {
            const message = '🧾 *Invoice #' + window.currentBillData.invoiceNo + '*\n\n🏪 *Manzar Computer*\n📅 Date: ' + new Date().toLocaleDateString() + '\n👤 Customer: ' + (selectedCustomer ? selectedCustomer.name : 'Walk-in Customer') + '\n💰 Total: Rs.' + window.currentBillData.total.toFixed(2) + '\n\nPlease find the invoice image attached.';
            
            let whatsappUrl = 'https://wa.me/?text=' + encodeURIComponent(message);
            if (selectedCustomer && selectedCustomer.phone) {
                let cleanPhone = selectedCustomer.phone.replace(/\D/g, '');
                if (cleanPhone.length === 10 && !cleanPhone.startsWith('92')) {
                    cleanPhone = '92' + cleanPhone;
                }
                whatsappUrl = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent(message);
            }
            
            window.open(whatsappUrl, '_blank');
        }, 1000);
    };
    reader.readAsDataURL(file);
}

function shareViaWhatsApp(invoiceNo, saleId) {
    const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    const balance = paid - (total - discount);
    
    // Create a clean, formatted bill text for WhatsApp
    let billText = '🧾 *INVOICE #' + invoiceNo + '*\n\n';
    billText += '🏪 *Manzar Computer*\n';
    billText += '📅 Date: ' + new Date().toLocaleDateString() + '\n';
    billText += '👤 Customer: ' + (selectedCustomer ? selectedCustomer.name : 'Walk-in Customer') + '\n';
    if (selectedCustomer && selectedCustomer.phone) {
        billText += '📞 Phone: ' + selectedCustomer.phone + '\n';
    }
    billText += '\n📋 *Items:*\n';
    
    for (let i = 0; i < cart.length; i++) {
        const item = cart[i];
        billText += (i + 1) + '. ' + item.name + '\n';
        billText += '   💰 Rs.' + item.unit_price.toFixed(2) + ' × ' + item.quantity + ' = Rs.' + (item.unit_price * item.quantity).toFixed(2) + '\n';
    }
    
    billText += '\n💳 *Payment Summary:*\n';
    billText += '📊 Total Amount: Rs.' + total.toFixed(2) + '\n';
    if (discount > 0) {
        billText += '🎁 Discount: Rs.' + discount.toFixed(2) + '\n';
    }
    billText += '💵 Net Payable: Rs.' + (total - discount).toFixed(2) + '\n';
    billText += '💸 Paid Amount: Rs.' + paid.toFixed(2) + '\n';
    billText += '💰 Balance: Rs.' + balance.toFixed(2) + '\n';
    billText += '✅ Status: ' + (balance >= 0 ? 'Paid' : 'Pending') + '\n';
    
    billText += '\n*Thank you for your business!*\n';
    billText += '📍 City Trade Center Tehsil Chowk, Chakwal\n';
    billText += '📞 +92 311 5281027 | +92 333 5280228\n';
    billText += 'Developed by: Devlyx Solution | +923345182049 / +923395129192';
    
    // Create WhatsApp URL
    let whatsappUrl = 'https://wa.me/?text=' + encodeURIComponent(billText);
    
    // Check if customer has phone number for direct message
    if (selectedCustomer && selectedCustomer.phone) {
        // Clean phone number (remove non-digits, add country code if needed)
        let cleanPhone = selectedCustomer.phone.replace(/\D/g, '');
        if (cleanPhone.length === 10 && !cleanPhone.startsWith('92')) {
            cleanPhone = '92' + cleanPhone; // Add Pakistan country code
        }
        whatsappUrl = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent(billText);
    }
    
    // Open WhatsApp in a new window
    window.open(whatsappUrl, '_blank');
    
    // Show success notification
    showNotification('📱 Opening WhatsApp to share bill...', 'success');
}

function downloadBillImage() {
    if (!window.currentBillData) return;
    
    const billElement = document.getElementById('billContent');
    if (!billElement) {
        showNotification('❌ Bill content not found', 'error');
        return;
    }
    
    showNotification('📸 Generating bill image...', 'info');
    
    html2canvas(billElement, {
        backgroundColor: '#ffffff',
        scale: 2,
        logging: false,
        useCORS: true
    }).then(function(canvas) {
        canvas.toBlob(function(blob) {
            const url = URL.createObjectURL(blob);
            const downloadLink = document.createElement('a');
            downloadLink.href = url;
            downloadLink.download = 'invoice_' + window.currentBillData.invoiceNo + '.png';
            downloadLink.click();
            URL.revokeObjectURL(url);
            
            showNotification('✅ Bill image downloaded!', 'success');
        });
    }).catch(function(error) {
        console.error('Error generating image:', error);
        showNotification('❌ Failed to generate bill image', 'error');
    });
}

function printBill() {
    const billElement = document.getElementById('billContent');
    if (!billElement) {
        showNotification('❌ Bill content not found', 'error');
        return;
    }
    
    // Create print-optimized bill HTML
    const total = window.currentBillData.total;
    const discount = window.currentBillData.discount;
    const paid = window.currentBillData.paid;
    const balance = window.currentBillData.balance;
    
    let printHTML = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Invoice #${window.currentBillData.invoiceNo}</title>
            <style>
                @page {
                    margin: 10mm;
                    size: A4;
                }
                
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    font-size: 12px;
                    line-height: 1.4;
                    color: #000;
                    background: white;
                    max-width: 100%;
                    height: 100vh;
                    overflow: hidden;
                }
                
                .print-container {
                    width: 100%;
                    max-width: 210mm;
                    margin: 0 auto;
                    padding: 15px;
                    height: calc(100vh - 20mm);
                    display: flex;
                    flex-direction: column;
                }
                
                .header {
                    text-align: center;
                    margin-bottom: 15px;
                    padding-bottom: 10px;
                    border-bottom: 2px solid #000;
                }
                
                .logo {
                    width: 80px;
                    height: auto;
                    margin-bottom: 8px;
                }
                
                .company-name {
                    font-size: 20px;
                    font-weight: bold;
                    margin: 5px 0;
                    color: #000;
                }
                
                .tagline {
                    font-size: 11px;
                    color: #666;
                    margin-bottom: 8px;
                }
                
                .invoice-info {
                    background: #f5f5f5;
                    padding: 8px;
                    border-radius: 4px;
                    margin: 8px 0;
                    font-size: 11px;
                }
                
                .customer-info {
                    margin: 10px 0;
                    padding: 8px;
                    background: #fafafa;
                    border-left: 3px solid #000;
                }
                
                .items-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 10px 0;
                    font-size: 11px;
                }
                
                .items-table th {
                    background: #000;
                    color: white;
                    padding: 6px 4px;
                    text-align: left;
                    font-weight: bold;
                    font-size: 10px;
                }
                
                .items-table td {
                    padding: 6px 4px;
                    border-bottom: 1px solid #ddd;
                    vertical-align: top;
                }
                
                .items-table .item-name {
                    font-weight: 600;
                    font-size: 11px;
                }
                
                .items-table .item-code {
                    font-size: 9px;
                    color: #666;
                }
                
                .items-table .text-right {
                    text-align: right;
                }
                
                .items-table .text-center {
                    text-align: center;
                }
                
                .summary {
                    margin-top: auto;
                    padding: 10px;
                    background: #f9f9f9;
                    border: 1px solid #ddd;
                    border-radius: 4px;
                }
                
                .summary-row {
                    display: flex;
                    justify-content: space-between;
                    margin: 4px 0;
                    font-size: 11px;
                }
                
                .summary-row.total {
                    border-top: 2px solid #000;
                    padding-top: 6px;
                    margin-top: 8px;
                    font-weight: bold;
                    font-size: 12px;
                }
                
                .summary-row.balance {
                    font-weight: bold;
                    font-size: 11px;
                }
                
                .status {
                    text-align: center;
                    margin: 8px 0;
                    padding: 6px;
                    border-radius: 4px;
                    font-weight: bold;
                    font-size: 11px;
                }
                
                .status.paid {
                    background: #d4edda;
                    color: #155724;
                    border: 1px solid #c3e6cb;
                }
                
                .status.pending {
                    background: #f8d7da;
                    color: #721c24;
                    border: 1px solid #f5c6cb;
                }
                
                .footer {
                    text-align: center;
                    margin-top: 10px;
                    padding-top: 8px;
                    border-top: 1px solid #ddd;
                    font-size: 9px;
                    color: #666;
                }
                
                @media print {
                    body {
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                    
                    .no-print {
                        display: none !important;
                    }
                }
            </style>
        </head>
        <body>
            <div class="print-container">
                <div class="header">
                    <img src="logo-01.png" alt="Manzar Computer" class="logo">
                    <div class="company-name">MANZAR COMPUTER</div>
                    <div class="tagline">YOUR TRUSTED TECHNOLOGY PARTNER</div>
                    <div class="invoice-info">
                        <strong>INVOICE #${window.currentBillData.invoiceNo}</strong> | 
                        Sale ID: #${window.currentBillData.saleId} | 
                        Date: ${new Date().toLocaleDateString()}
                    </div>
                </div>
                
                <div class="customer-info">
                    <strong>BILL TO:</strong><br>
                    ${selectedCustomer ? selectedCustomer.name : 'Walk-in Customer'}<br>
                    ${selectedCustomer && selectedCustomer.phone ? '📞 ' + selectedCustomer.phone : ''}
                </div>
                
                <table class="items-table">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th width="45%">PRODUCT</th>
                            <th width="15%" class="text-right">PRICE</th>
                            <th width="10%" class="text-center">QTY</th>
                            <th width="15%" class="text-right">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
    `;
    
    // Add items to table
    const items = window.currentBillData.items || [];
    for (let i = 0; i < items.length; i++) {
        const item = items[i];
        printHTML += `
            <tr>
                <td>${i + 1}</td>
                <td>
                    <div class="item-name">${item.name}</div>
                    <div class="item-code">Code: ${item.code}</div>
                </td>
                <td class="text-right">Rs.${item.unit_price.toFixed(2)}</td>
                <td class="text-center">${item.quantity}</td>
                <td class="text-right">Rs.${(item.unit_price * item.quantity).toFixed(2)}</td>
            </tr>
        `;
    }
    
    printHTML += `
                    </tbody>
                </table>
                
                <div class="summary">
                    <div class="summary-row">
                        <span>Subtotal Amount:</span>
                        <span>Rs.${total.toFixed(2)}</span>
                    </div>
                    ${discount > 0 ? `
                    <div class="summary-row">
                        <span>Discount Applied:</span>
                        <span style="color: #28a745;">-Rs.${discount.toFixed(2)}</span>
                    </div>
                    ` : ''}
                    <div class="summary-row total">
                        <span>Net Payable Amount:</span>
                        <span>Rs.${(total - discount).toFixed(2)}</span>
                    </div>
                    <div class="summary-row">
                        <span>Amount Paid:</span>
                        <span>Rs.${paid.toFixed(2)}</span>
                    </div>
                    <div class="summary-row balance">
                        <span>Remaining Balance:</span>
                        <span style="color: ${balance >= 0 ? '#28a745' : '#dc3545'};">
                            Rs.${balance.toFixed(2)}
                        </span>
                    </div>
                </div>
                
                <div class="status ${balance >= 0 ? 'paid' : 'pending'}">
                    ${balance >= 0 ? '✅ PAYMENT COMPLETED' : '⏳ PAYMENT PENDING'}
                </div>
                
                <div class="footer">
                    <strong>THANK YOU FOR YOUR BUSINESS!</strong><br>
                    📞 +92 311 5281027 | +92 333 5280228<br>
                    📍 City Trade Center Tehsil Chowk, Chakwal<br>
                    Developed by: Devlyx Solution | +923345182049 / +923395129192
                </div>
            </div>
        </body>
        </html>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printHTML);
    printWindow.document.close();
    
    // Wait for content to load, then print
    printWindow.onload = function() {
        setTimeout(() => {
            printWindow.print();
            printWindow.close();
        }, 500);
    };
}
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
