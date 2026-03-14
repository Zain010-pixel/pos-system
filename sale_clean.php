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
                
                <input type="text" id="productSearch" 
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                       placeholder="Type to search products..." />
                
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
    
    fetch('sale_clean.php', {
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
    
    fetch('sale_clean.php', {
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
    
    fetch('sale_clean.php', {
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
    
    fetch('sale_clean.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(`✅ Sale completed! Invoice #${data.sale_id}`, 'success');
            generateBill(data.sale_id, data.invoice_no);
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

// Generate bill
function generateBill(saleId, invoiceNo) {
    const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    const balance = paid - (total - discount);
    
    const billHTML = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Invoice ${invoiceNo}</title>
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; line-height: 1.4; }
                .bill-container { max-width: 800px; margin: 0 auto; border: 1px solid #ddd; padding: 20px; }
                .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 15px; }
                .shop-name { font-size: 24px; font-weight: bold; margin: 10px 0; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background: #f5f5f5; font-weight: bold; }
                .text-right { text-align: right; }
                .summary { margin-top: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #eee; }
                .summary-row { display: flex; justify-content: space-between; margin: 5px 0; }
                .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class="bill-container">
                <div class="header">
                    <div class="shop-name">Manzar Computer</div>
                    <h3>Invoice #${invoiceNo}</h3>
                    <p>Sale ID: #${saleId}</p>
                    <p>Date: ${new Date().toLocaleDateString()}</p>
                    <p>Customer: ${selectedCustomer ? selectedCustomer.name : 'Walk-in Customer'}</p>
                </div>
                
                <table>
                    <tr><th>#</th><th>Item</th><th>Price</th><th>Qty</th><th>Total</th></tr>
                    ${cart.map((item, index) => `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${item.name}</td>
                            <td class="text-right">Rs.${item.unit_price.toFixed(2)}</td>
                            <td class="text-right">${item.quantity}</td>
                            <td class="text-right">Rs.${(item.unit_price * item.quantity).toFixed(2)}</td>
                        </tr>
                    `).join('')}
                </table>
                
                <div class="summary">
                    <div class="summary-row"><span>Total Amount:</span><span>Rs.${total.toFixed(2)}</span></div>
                    <div class="summary-row"><span>Discount:</span><span>Rs.${discount.toFixed(2)}</span></div>
                    <div class="summary-row"><span>Net Payable:</span><span>Rs.${(total - discount).toFixed(2)}</span></div>
                    <div class="summary-row"><span>Paid Amount:</span><span>Rs.${paid.toFixed(2)}</span></div>
                    <div class="summary-row"><span>Balance:</span><span>Rs.${balance.toFixed(2)}</span></div>
                </div>
                
                <div class="footer">
                    <p><strong>Thank you for your business!</strong></p>
                    <p>Developed by: Devlyx Solution</p>
                </div>
            </div>
            
            <div style="text-align: center; margin: 20px;">
                <button onclick="window.print()" style="background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; margin: 5px;">🖨️ Print</button>
                <button onclick="window.close()" style="background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 4px; margin: 5px;">❌ Close</button>
            </div>
        </body>
        </html>
    `;
    
    const billWindow = window.open('', '_blank', 'width=800,height=600');
    if (billWindow) {
        billWindow.document.write(billHTML);
        billWindow.document.close();
    } else {
        showNotification('Please allow popups for this site', 'error');
    }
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
    
    fetch('sale_clean.php', {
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
    
    notification.innerHTML = `
        <span>${message}</span>
    `;
    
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
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
                    window.performCustomerSearch = function() {
                        const query = document.getElementById('customerSearch').value.trim();
                        console.log('🔍 Searching customers for:', query);
                        const resultsDiv = document.getElementById('customerResults');
                        
                        resultsDiv.innerHTML = '<div style="padding: 20px; text-align: center;">🔍 Searching...</div>';
                        resultsDiv.style.display = 'block';
                        
                        const formData = new FormData();
                        formData.append('action', 'get_customers');
                        formData.append('search', query);
                        
                        fetch('sale_clean.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(function(response) {
                            console.log('Customer response status:', response.status);
                            return response.json();
                        })
                        .then(function(data) {
                            console.log('Customer search data:', data);
                            resultsDiv.innerHTML = '';
                            
                            if (!data.success) {
                                resultsDiv.innerHTML = '<div style="padding: 20px; color: red;">Error: ' + (data.message || 'Unknown error') + '</div>';
                                return;
                            }
                            
                            if (!data.customers || data.customers.length === 0) {
                                resultsDiv.innerHTML = '<div style="padding: 40px; text-align: center; color: #666;">No customers found</div>';
                                return;
                            }
                            
                            data.customers.forEach(function(customer) {
                                const customerDiv = document.createElement('div');
                                customerDiv.style.cssText = 'padding: 15px; margin: 5px 0; border: 1px solid #e2e8f0; cursor: pointer; transition: all 0.3s;';
                                customerDiv.innerHTML = `
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <div style="font-weight: 600; color: #1f2937; margin-bottom: 4px;">${customer.name}</div>
                                            <div style="font-size: 14px; color: #6b7280;">📞 ${customer.phone}</div>
                                        </div>
                                        <div style="font-size: 12px; color: #10b981; font-weight: 500;">👆 Select</div>
                                    </div>
                                `;
                                
                                customerDiv.onclick = function() {
                                    selectCustomer(customer.id, customer.name, customer.phone);
                                };
                                
                                customerDiv.onmouseover = function() {
                                    this.style.backgroundColor = '#f0fdf4';
                                };
                                customerDiv.onmouseout = function() {
                                    this.style.backgroundColor = 'white';
                                };
                                
                                resultsDiv.appendChild(customerDiv);
                            });
                        })
                        .catch(function(error) {
                            console.error('Customer search error:', error);
                            resultsDiv.innerHTML = '<div style="padding: 20px; color: red;">Search error: ' + error.message + '</div>';
                        });
                    };
                    
                    // Select customer function (global)
                    window.selectCustomer = function(id, name, phone) {
                        console.log('👤 Selected customer:', {id, name, phone});
                        
                        // Store customer data
                        selectedCustomer = { id, name, phone };
                        
                        // Hide dropdown
                        document.getElementById('customerResults').style.display = 'none';
                        
                        // Fill search input
                        document.getElementById('customerSearch').value = name;
                        
                        // Store customer ID
                        document.getElementById('selectedCustomerId').value = id;
                        
                        console.log('✅ Customer selected:', name);
                    };
                    
                    // Payment calculation functions
                    window.triggerPaymentUpdate = function() {
                        const tbody = document.getElementById('cartTable');
                        const rows = tbody.getElementsByTagName('tr');
                        let subtotal = 0;
                        
                        for (let i = 0; i < rows.length; i++) {
                            const row = rows[i];
                            const totalCell = row.querySelector('.total-amount');
                            if (totalCell) {
                                const totalText = totalCell.textContent;
                                const total = parseFloat(totalText.replace('Rs.', ''));
                                subtotal += total;
                            }
                        }
                        
                        const discount = parseFloat(document.getElementById('discount').value) || 0;
                        const total = Math.max(0, subtotal - discount);
                        const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
                        const balance = paidAmount - total;
                        
                        document.getElementById('totalAmount').textContent = 'Rs.' + subtotal.toFixed(2);
                        document.getElementById('netPayable').textContent = 'Rs.' + total.toFixed(2);
                        document.getElementById('balance').textContent = 'Rs.' + balance.toFixed(2);
                        
                        // Update payment status
                        const statusDiv = document.getElementById('paymentStatus');
                        const statusSpan = statusDiv.querySelector('span');
                        statusDiv.classList.remove('hidden');
                        
                        if (balance >= 0) {
                            statusSpan.textContent = '✅ Paid';
                            statusSpan.className = 'px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-700';
                        } else {
                            statusSpan.textContent = '⚠️ Due';
                            statusSpan.className = 'px-3 py-1 rounded-full text-sm font-medium bg-orange-100 text-orange-700';
                        }
                    };
                    
                    // Set net payable amount
                    window.setNetPayableAmount = function() {
                        const netPayableText = document.getElementById('netPayable').textContent;
                        const netPayable = parseFloat(netPayableText.replace('Rs.', ''));
                        document.getElementById('paidAmount').value = netPayable.toFixed(2);
                        triggerPaymentUpdate();
                    };
                    
                    // Finalize sale - Simplified version
                    window.finalizeAndGenerateBill = function() {
                        console.log('🧾 Starting simplified finalizeAndGenerateBill...');
                        
                        const tbody = document.getElementById('cartTable');
                        const rows = tbody.getElementsByTagName('tr');
                        
                        if (rows.length === 0) {
                            console.log('❌ Cart is empty!');
                            alert('❌ Cart is empty!');
                            return;
                        }
                        
                        // Simple test first - just generate bill without saving to database
                        const totalAmount = document.getElementById('totalAmount').textContent;
                        const netPayable = document.getElementById('netPayable').textContent;
                        const paidAmount = document.getElementById('paidAmount').value;
                        const paymentMethod = document.getElementById('paymentMethod').value;
                        const customerId = document.getElementById('selectedCustomerId').value;
                        
                        // Collect cart items
                        const cartItems = [];
                        for (let i = 0; i < rows.length; i++) {
                            const row = rows[i];
                            const name = row.cells[0].textContent.trim();
                            const code = row.cells[1].textContent.trim();
                            const price = parseFloat(row.dataset.price);
                            const quantity = parseInt(row.querySelector('input[type="number"]').value);
                            const total = price * quantity;
                            
                            cartItems.push({
                                name: name,
                                code: code,
                                price: price,
                                quantity: quantity,
                                total: total
                            });
                        }
                        
                        console.log('🛒 Cart items collected:', cartItems);
                        console.log('💰 Payment info:', {totalAmount, netPayable, paidAmount, paymentMethod});
                        
                        // Generate test bill immediately
                        const testSaleId = 'TEST' + Date.now();
                        const testInvoiceNo = 'TEST' + Date.now();
                        
                        generatePrintableBillWithData(testSaleId, testInvoiceNo, cartItems, {
                            customerName: document.getElementById('customerSearch').value || 'Walk-in Customer',
                            customerId: customerId,
                            totalAmount: totalAmount,
                            discount: document.getElementById('discount').value || '0.00',
                            netPayable: netPayable,
                            paidAmount: paidAmount,
                            balance: document.getElementById('balance').textContent,
                            paymentMethod: paymentMethod
                        });
                        
                        console.log('✅ Test bill generated successfully!');
                    };
                    </script>
                
                <!-- Cart Display -->
                <div class="border-t border-slate-200 pt-4">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-slate-200">
                                    <th class="text-left py-3 text-slate-700 font-semibold">Product Name</th>
                                    <th class="text-left py-3 text-slate-700 font-semibold">Product Code</th>
                                    <th class="text-right py-3 text-slate-700 font-semibold">Unit Price</th>
                                    <th class="text-center py-3 text-slate-700 font-semibold">Quantity</th>
                                    <th class="text-right py-3 text-slate-700 font-semibold">Total</th>
                                    <th class="text-center py-3 text-slate-700 font-semibold">Action</th>
                                </tr>
                            </thead>
                            <tbody id="cartTable">
                                <!-- Cart items will be added here -->
                            </tbody>
                        </table>
                        <div id="emptyCart" class="text-center py-8 text-slate-400">
                            <i data-lucide="shopping-cart" class="w-12 h-12 mx-auto mb-2"></i>
                            <p class="font-medium">Cart is empty</p>
                            <p class="text-sm mt-1">Search and add products to get started</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side - Customer & Payment (40%) -->
        <div class="space-y-6">
            <!-- Step 2: Customer Information -->
            <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6 hover:shadow-2xl transition-all duration-300">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-slate-900 flex items-center">
                        <div class="w-8 h-8 bg-slate-300 text-white rounded-full flex items-center justify-center font-semibold mr-3">2</div>
                        Customer Information
                    </h3>
                </div>
                
                <div class="space-y-4">
                    <!-- Hidden field to store selected customer ID -->
                    <input type="hidden" id="selectedCustomerId" value="">
                    
                    <div style="position: relative;">
                        <input type="text" id="customerSearch" placeholder="👤 Search customer (optional)..." 
                               class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg pl-12 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                               onkeyup="performCustomerSearch()" 
                               oninput="performCustomerSearch()">
                        <i data-lucide="users" class="w-5 h-5 absolute left-4 top-3.5 text-slate-400"></i>
                    </div>
                    <div id="customerResults" style="margin-top: 8px; background: white; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-height: 200px; overflow-y: auto; display: none;">
                        <!-- Results will be populated here -->
                    </div>
                    
                    <div class="text-center text-sm text-slate-500">
                        or
                    </div>
                    
                    <button onclick="openCustomerModal()" 
                            class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition font-medium flex items-center justify-center">
                        <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                        Add New Customer
                    </button>
                </div>
            </div>

            <!-- Step 3: Payment & Bill Generation -->
            <div class="bg-white rounded-2xl shadow-lg border border-green-200 p-6 hover:shadow-2xl transition-all duration-300">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-slate-900 flex items-center">
                        <div class="w-8 h-8 bg-slate-300 text-white rounded-full flex items-center justify-center font-semibold mr-3">3</div>
                        Payment & Generate Bill
                    </h3>
                </div>
                
                <div class="space-y-4">
                    <!-- Payment Summary -->
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-4 border border-blue-200">
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-slate-600">Total Amount:</span>
                                <span class="font-bold text-blue-600 text-lg" id="totalAmount">Rs.0.00</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600 flex items-center">
                                    <i data-lucide="percent" class="w-4 h-4 mr-1 text-orange-600"></i>
                                    Discount:
                                </span>
                                <input type="number" id="discount" placeholder="0.00" min="0" step="0.01"
                                       class="w-24 px-2 py-1 bg-white border border-slate-300 rounded text-right focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div class="border-t border-blue-200 pt-2">
                                <div class="flex justify-between">
                                    <span class="text-slate-700 font-semibold">Net Payable:</span>
                                    <span class="font-bold text-green-600 text-lg" id="netPayable">Rs.0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2 flex items-center">
                            <i data-lucide="wallet" class="w-4 h-4 mr-1 text-purple-600"></i>
                            Payment Method:
                        </label>
                        <select id="paymentMethod" class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="cash">💵 Cash</option>
                            <option value="card">💳 Card</option>
                            <option value="upi">📱 UPI</option>
                            <option value="bank">🏦 Bank Transfer</option>
                        </select>
                    </div>
                    
                    <!-- Amount Paid -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2 flex items-center">
                            <i data-lucide="banknote" class="w-4 h-4 mr-1 text-green-600"></i>
                            Amount Paid:
                        </label>
                        <div class="flex space-x-2">
                            <input type="number" id="paidAmount" placeholder="0.00" min="0" step="0.01"
                                   class="flex-1 px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <button onclick="setNetPayableAmount()" class="px-4 py-3 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition font-medium">
                                Full Amount
                            </button>
                        </div>
                    </div>
                    
                    <!-- Balance Display -->
                    <div class="bg-slate-50 rounded-lg p-3 border border-slate-200">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-600">Balance:</span>
                            <span class="font-bold text-slate-900 text-lg" id="balance">Rs.0.00</span>
                        </div>
                        <div id="paymentStatus" class="hidden mt-2">
                            <span class="px-3 py-1 rounded-full text-sm font-medium"></span>
                        </div>
                    </div>
                    
                    <!-- Generate Bill Button -->
                    <button id="generateBillBtn" 
                            class="w-full py-4 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white rounded-lg transition font-bold text-lg flex items-center justify-center shadow-lg">
                        <i data-lucide="file-text" class="w-6 h-6 mr-2"></i>
                        Generate Bill & Complete Sale
                    </button>
                    
                    <!-- Simple Working Script -->
                    <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        console.log('Loading working bill button...');
                        
                        var btn = document.getElementById('generateBillBtn');
                        if (btn) {
                            btn.onclick = function() {
                                console.log('Bill button clicked!');
                                
                                var cartTable = document.getElementById('cartTable');
                                if (!cartTable || cartTable.rows.length === 0) {
                                    alert('Cart is empty! Please add products first.');
                                    return;
                                }
                                
                                var cartItems = [];
                                var totalAmount = 0;
                                
                                for (var i = 0; i < cartTable.rows.length; i++) {
                                    var row = cartTable.rows[i];
                                    var name = row.cells[0].textContent.trim();
                                    var code = row.cells[1].textContent.trim();
                                    var price = parseFloat(row.dataset.price);
                                    var quantity = parseInt(row.querySelector('input[type="number"]').value);
                                    var itemTotal = price * quantity;
                                    
                                    cartItems.push({
                                        name: name,
                                        code: code,
                                        price: price,
                                        quantity: quantity,
                                        total: itemTotal
                                    });
                                    
                                    totalAmount += itemTotal;
                                }
                                
                                var customerName = document.getElementById('customerSearch').value || 'Walk-in Customer';
                                var netPayable = document.getElementById('netPayable').textContent;
                                var paidAmount = document.getElementById('paidAmount').value;
                                var balance = document.getElementById('balance').textContent;
                                var paymentMethod = document.getElementById('paymentMethod').value;
                                
                                var invoiceNo = 'INV' + new Date().getFullYear() + 
                                               String(new Date().getMonth() + 1).padStart(2, '0') + 
                                               String(new Date().getDate()).padStart(2, '0') + 
                                               String(new Date().getHours()).padStart(2, '0') + 
                                               String(new Date().getMinutes()).padStart(2, '0');
                                
                                var saleId = 'SALE' + Date.now();
                                
                                console.log('Cart:', cartItems);
                                console.log('Payment:', {customerName, netPayable, paidAmount});
                                
                                var billHTML = '<!DOCTYPE html><html><head><title>Invoice ' + invoiceNo + '</title>';
                                billHTML += '<style>body{font-family:Arial;padding:20px;}.bill-container{max-width:800px;margin:0 auto;border:1px solid #ddd;padding:20px;}.header{text-align:center;margin-bottom:20px;border-bottom:2px solid #333;padding-bottom:15px;}.shop-name{font-size:24px;font-weight:bold;margin:10px 0;}table{width:100%;border-collapse:collapse;margin:20px 0;}th,td{border:1px solid #ddd;padding:8px;text-align:left;}th{background:#f5f5f5;font-weight:bold;}.text-right{text-align:right;}.summary{margin-top:20px;padding:15px;background:#f9f9f9;border:1px solid #eee;}.summary-row{display:flex;justify-content:space-between;margin:5px 0;}.footer{margin-top:30px;text-align:center;font-size:12px;color:#666;}</style></head><body>';
                                billHTML += '<div class="bill-container">';
                                billHTML += '<div class="header">';
                                billHTML += '<div class="shop-name">Manzar Computer</div>';
                                billHTML += '<h3>Invoice #' + invoiceNo + '</h3>';
                                billHTML += '<p>Sale ID: #' + saleId + '</p>';
                                billHTML += '<p>Date: ' + new Date().toLocaleDateString() + '</p>';
                                billHTML += '<p>Customer: ' + customerName + '</p>';
                                billHTML += '<p>Payment: ' + paymentMethod.toUpperCase() + '</p>';
                                billHTML += '</div>';
                                billHTML += '<table>';
                                billHTML += '<tr><th>#</th><th>Item</th><th>Price</th><th>Qty</th><th>Total</th></tr>';
                                
                                for (var i = 0; i < cartItems.length; i++) {
                                    var item = cartItems[i];
                                    billHTML += '<tr>';
                                    billHTML += '<td>' + (i + 1) + '</td>';
                                    billHTML += '<td>' + item.name + '</td>';
                                    billHTML += '<td class="text-right">Rs.' + item.price.toFixed(2) + '</td>';
                                    billHTML += '<td class="text-right">' + item.quantity + '</td>';
                                    billHTML += '<td class="text-right">Rs.' + item.total.toFixed(2) + '</td>';
                                    billHTML += '</tr>';
                                }
                                
                                billHTML += '</table>';
                                billHTML += '<div class="summary">';
                                billHTML += '<div class="summary-row"><span>Total Amount:</span><span>' + netPayable + '</span></div>';
                                billHTML += '<div class="summary-row"><span>Paid Amount:</span><span>Rs.' + parseFloat(paidAmount).toFixed(2) + '</span></div>';
                                billHTML += '<div class="summary-row"><span>Balance:</span><span>' + balance + '</span></div>';
                                billHTML += '</div>';
                                billHTML += '<div class="footer">';
                                billHTML += '<p><strong>Thank you for your business!</strong></p>';
                                billHTML += '<p>Developed by: Devlyx Solution</p>';
                                billHTML += '<p>Contact: +92 339 5129192 | +92 334 5182049</p>';
                                billHTML += '</div>';
                                billHTML += '</div>';
                                billHTML += '<div style="text-align:center;margin:20px;">';
                                billHTML += '<button onclick="window.print()" style="background:#007bff;color:white;padding:10px 20px;border:none;border-radius:4px;margin:5px;">🖨️ Print</button>';
                                billHTML += '<button onclick="window.close()" style="background:#6c757d;color:white;padding:10px 20px;border:none;border-radius:4px;margin:5px;">❌ Close</button>';
                                billHTML += '</div>';
                                billHTML += '</body></html>';
                                
                                var billWindow = window.open('', '_blank', 'width=800,height=600');
                                if (billWindow) {
                                    billWindow.document.write(billHTML);
                                    billWindow.document.close();
                                    alert('Bill generated successfully!');
                                } else {
                                    alert('Please allow popups for this site.');
                                }
                            };
                            console.log('Bill button ready!');
                        } else {
                            console.error('Bill button not found!');
                        }
                    });
                    </script>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Sales Table -->
    <div class="mt-8 bg-white rounded-2xl shadow-lg border border-slate-200 p-6 hover:shadow-2xl transition-all duration-300">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold text-slate-900">Today's Recent Sales</h2>
            <button onclick="loadRecentSales()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">
                🔄 Refresh
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-200">
                        <th class="text-left py-3 text-slate-700 font-semibold">Invoice #</th>
                        <th class="text-left py-3 text-slate-700 font-semibold">Customer</th>
                        <th class="text-right py-3 text-slate-700 font-semibold">Total</th>
                        <th class="text-right py-3 text-slate-700 font-semibold">Paid</th>
                        <th class="text-right py-3 text-slate-700 font-semibold">Balance</th>
                        <th class="text-center py-3 text-slate-700 font-semibold">Status</th>
                        <th class="text-left py-3 text-slate-700 font-semibold">Time</th>
                    </tr>
                </thead>
                <tbody id="recentSalesTable">
                    <?php foreach ($recent_sales as $sale): ?>
                    <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                        <td class="py-3 text-slate-900">#<?php echo $sale['id']; ?></td>
                        <td class="py-3 text-slate-900"><?php echo $sale['customer_name'] ?? 'Walk-in'; ?></td>
                        <td class="py-3 text-right text-slate-900">Rs.<?php echo number_format($sale['total_amount'], 2); ?></td>
                        <td class="py-3 text-right text-slate-900">Rs.<?php echo number_format($sale['paid_amount'], 2); ?></td>
                        <td class="py-3 text-right text-slate-900">Rs.<?php echo number_format($sale['total_amount'] - $sale['paid_amount'], 2); ?></td>
                        <td class="py-3 text-center">
                            <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo $sale['payment_status'] === 'Paid' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                <?php echo $sale['payment_status']; ?>
                            </span>
                        </td>
                        <td class="py-3 text-slate-900"><?php echo date('h:i A', strtotime($sale['created_at'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Customer Modal -->
<div id="customerModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 p-6 w-full max-w-md">
        <h3 class="text-xl font-semibold text-slate-900 mb-4">Add New Customer</h3>
        <form id="customerForm" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Name *</label>
                <input type="text" name="name" required 
                       class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Phone *</label>
                <input type="tel" name="phone" required 
                       class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Address</label>
                <textarea name="address" rows="3" 
                          class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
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

<!-- Receipt Modal -->
<div id="receiptModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl p-6 w-full max-w-md">
        <div id="receiptContent" class="thermal-print text-black">
            <!-- Receipt content will be generated here -->
        </div>
        <div class="mt-4 flex space-x-3">
            <div class="mt-4 flex space-x-3">
            <button onclick="openPrintDialog()" 
                    class="flex-1 px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center justify-center">
                <i data-lucide="printer" class="w-4 h-4 mr-2"></i>
                Print Bill
            </button>
            <button onclick="shareReceiptOnWhatsApp()" 
                    class="flex-1 px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center justify-center">
                <i data-lucide="share-2" class="w-4 h-4 mr-2"></i>
                WhatsApp
            </button>
            <button onclick="closeReceiptModal()" 
                    class="flex-1 px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition flex items-center justify-center">
                <i data-lucide="x" class="w-4 h-4 mr-2"></i>
                Close
            </button>
        </div>
            <button onclick="shareReceiptOnWhatsApp()" 
                    class="flex-1 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center justify-center">
                <i data-lucide="share-2" class="w-4 h-4 mr-2"></i>
                WhatsApp
            </button>
            <button onclick="closeReceiptModal()" 
                    class="flex-1 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition flex items-center justify-center">
                <i data-lucide="x" class="w-4 h-4 mr-2"></i>
                Close
            </button>
        </div>
    </div>
</div>

<script>
// Global variables
let cart = [];
let selectedCustomer = null;
let currentSaleId = null;

// Test database connection
function testConnection() {
    console.log('Testing database connection...');
    fetch('sale_clean.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=test_connection'
    })
    .then(response => response.json())
    .then(data => {
        console.log('Connection test response:', data);
        if (data.success) {
            showNotification('Database connection working! Products: ' + data.product_count, 'Customers: ' + (data.customer_count || 'N/A'), 'success');
        } else {
            showNotification('Database connection failed: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Connection test error:', error);
        showNotification('Connection test failed: ' + error.message, 'error');
    });
}

// Test search functionality
function testSearch() {
    console.log('Testing search functionality...');
    
    // Test product search
    searchProducts('test');
    
    // Test customer search
    searchCustomers('test');
    
    // Test with different queries
    setTimeout(() => {
        searchProducts('laptop');
        setTimeout(() => searchCustomers('john'), 1000);
    }, 500);
}

// Call test function on page load
function testSearch() {
    console.log('=== TESTING SEARCH FUNCTIONALITY ===');
    
    // Test product search with empty query
    console.log('Testing product search with empty query...');
    searchProducts('');
    
    // Test customer search with empty query  
    console.log('Testing customer search with empty query...');
    searchCustomers('');
    
    // Test DOM elements
    console.log('Checking DOM elements...');
    console.log('productSearch element:', document.getElementById('productSearch'));
    console.log('searchResults element:', document.getElementById('searchResults'));
    console.log('customerSearch element:', document.getElementById('customerSearch'));
    console.log('customerResults element:', document.getElementById('customerResults'));
    console.log('cartTable element:', document.getElementById('cartTable'));
    console.log('emptyCart element:', document.getElementById('emptyCart'));
    console.log('cartCount element:', document.getElementById('cartCount'));
    
    console.log('=== END TEST ===');
}

// Call test function on page load
document.addEventListener('DOMContentLoaded', function() {
    // Wait for Lucide to be available
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    setupEventListeners();
    updateCartDisplay();
    triggerPaymentUpdate();
    updateDateTime();
    
    // Run test after 2 seconds
    setTimeout(() => {
        testConnection();
        testSearch();
    }, 2000);
    
    // Update time every second
    setInterval(updateDateTime, 1000);
});

// Update date and time
function updateDateTime() {
    const now = new Date();
    const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit' };
    
    document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', dateOptions);
    document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', timeOptions);
}

// Show notification
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 flex items-center space-x-2 transform transition-all duration-300 translate-x-full`;
    
    // Set color based on type
    const colors = {
        success: 'bg-green-500 text-white',
        error: 'bg-red-500 text-white',
        info: 'bg-blue-500 text-white',
        warning: 'bg-yellow-500 text-white'
    };
    
    notification.className += ` ${colors[type] || colors.info}`;
    
    // Add icon
    const icons = {
        success: 'check-circle',
        error: 'x-circle',
        info: 'info',
        warning: 'alert-triangle'
    };
    
    notification.innerHTML = `
        <i data-lucide="${icons[type] || 'info'}" class="w-5 h-5"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    
    // Animate in
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}

// WORKING SEARCH - SIMPLE VERSION
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('productSearch');
    const resultsDiv = document.getElementById('searchResults');
    
    if (searchInput && resultsDiv) {
        // Add event listener
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            performSearch(query);
        });
        
        // Show all products on load
        performSearch('');
    }
});

function performSearch(query) {
    console.log('Performing search for:', query);
    const resultsDiv = document.getElementById('searchResults');
    
    // Show loading
    resultsDiv.innerHTML = '<div style="padding: 20px; text-align: center;">🔍 Searching...</div>';
    
    // Make AJAX call
    const formData = new FormData();
    formData.append('action', 'search_product');
    formData.append('search', query);
    
    fetch('sale_clean.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        console.log('Search results:', data);
        displayResults(data);
    })
    .catch(error => {
        console.error('Search error:', error);
        resultsDiv.innerHTML = '<div style="padding: 20px; color: red;">❌ Search failed</div>';
    });
}

function displayResults(data) {
    const resultsDiv = document.getElementById('searchResults');
    resultsDiv.innerHTML = '';
    
    if (!data.success) {
        resultsDiv.innerHTML = '<div style="padding: 20px; color: red;">❌ ' + (data.message || 'Search failed') + '</div>';
        return;
    }
    
    if (!data.products || data.products.length === 0) {
        resultsDiv.innerHTML = '<div style="padding: 20px; text-align: center; color: #666;">📦 No products found</div>';
        return;
    }
    
    // Display products
    data.products.forEach(product => {
        const canAdd = product.stock > 0;
        const bgColor = canAdd ? '#f0fdf4' : '#fee2e2';
        const stockColor = canAdd ? '#10b981' : '#ef4444';
        
        const productDiv = document.createElement('div');
        productDiv.style.cssText = `
            padding: 15px; 
            margin: 5px 0; 
            background: ${bgColor}; 
            border: 1px solid #e5e7eb; 
            border-radius: 8px; 
            cursor: ${canAdd ? 'pointer' : 'not-allowed'};
        `;
        
        productDiv.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div style="flex: 1;">
                    <div style="font-weight: 600; color: #1e293b; margin-bottom: 5px;">${product.name}</div>
                    <div style="font-size: 12px; color: #6b7280; margin-bottom: 5px;">Code: ${product.product_code}</div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="background: ${stockColor}; color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px;">
                            ${canAdd ? 'In Stock' : 'Out of Stock'}
                        </span>
                        <span style="font-size: 12px; color: #6b7280;">Stock: ${product.stock}</span>
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-weight: 700; color: #1e293b; font-size: 16px;">Rs.${parseFloat(product.sale_price).toFixed(2)}</div>
                    <div style="font-size: 11px; color: ${stockColor}; margin-top: 3px;">
                        ${canAdd ? 'Click to add' : 'Out of stock'}
                    </div>
                </div>
            </div>
        `;
        
        if (canAdd) {
            productDiv.onclick = function() {
                addToCart(product.id, product.name, product.product_code, product.sale_price, product.stock);
            };
        } else {
            productDiv.onclick = function() {
                alert('Product is out of stock');
            };
        }
        
        resultsDiv.appendChild(productDiv);
    });
}

// Minimal working search customers
function searchCustomers(query) {
    console.log('searchCustomers called with:', query);
    const resultsContainer = document.getElementById('customerResults');
    
    if (!resultsContainer) {
        console.error('customerResults container not found');
        return;
    }
    
    if (query.length < 2) {
        resultsContainer.style.display = 'none';
        return;
    }
    
    resultsContainer.innerHTML = '<div style="padding: 12px; text-align: center; color: #64748b;">Searching...</div>';
    resultsContainer.style.display = 'block';
    
    // Simple working fetch
    const url = 'sale_clean.php?action=get_customers&search=' + encodeURIComponent(query);
    
    fetch(url)
    .then(response => response.json())
    .then(data => {
        console.log('Customer search response:', data);
        resultsContainer.innerHTML = '';
        
        if (data.success && data.customers && data.customers.length > 0) {
            data.customers.forEach(customer => {
                resultsContainer.innerHTML += `
                    <div onclick="selectCustomer(${customer.id}, '${customer.name.replace(/'/g, "\\'") + '\', \'' + customer.phone + '\')'')" 
                         style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; cursor: pointer; margin-bottom: 8px; transition: background-color 0.2s;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div style="flex: 1;">
                                <div style="font-weight: 500; color: #1e293b;">${customer.name}</div>
                                <div style="font-size: 12px; color: #64748b; margin-top: 4px;">${customer.phone}</div>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            resultsContainer.style.display = 'block';
        } else {
            resultsContainer.innerHTML = '<div style="padding: 12px 16px; text-align: center; color: #64748b; font-size: 14px;">No customers found</div>';
        }
    })
    .catch(error => {
        console.error('Customer search error:', error);
        resultsContainer.innerHTML = '<div style="padding: 12px; color: #dc2626;">Search error: ' + error.message + '</div>';
        resultsContainer.style.display = 'block';
    });
}

// Add to cart
function addToCart(productId, name, code, price, stock) {
    console.log('🛒 addToCart called with:', {productId, name, code, price, stock});
    console.log('Current cart before adding:', cart);
    
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('productSearch').value = '';
    
    const existingItem = cart.find(item => item.product_id == productId);
    console.log('Existing item found:', existingItem);
    
    if (existingItem) {
        if (existingItem.quantity < stock) {
            existingItem.quantity++;
            console.log('Updated existing item quantity to:', existingItem.quantity);
            showNotification('Product quantity updated', 'success');
        } else {
            console.log('Insufficient stock');
            showNotification('Insufficient stock', 'error');
            return;
        }
    } else {
        const newItem = {
            product_id: productId,
            name: name,
            code: code,
            unit_price: price,
            quantity: 1,
            available_stock: stock
        };
        cart.push(newItem);
        console.log('Added new item to cart:', newItem);
        console.log('Cart after adding:', cart);
        showNotification('Product added to cart', 'success');
    }
    
    console.log('Calling updateCartDisplay...');
    updateCartDisplay();
    triggerPaymentUpdate();
}

// Update cart display
function updateCartDisplay() {
    const tbody = document.getElementById('cartTable');
    const emptyCart = document.getElementById('emptyCart');
    const cartCount = document.getElementById('cartCount');
    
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
        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
            <td class="py-3 text-slate-900">
                <div class="flex items-center">
                    <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                        <i data-lucide="package" class="w-4 h-4 text-blue-600"></i>
                    </div>
                    <div class="font-medium">${item.name}</div>
                </div>
            </td>
            <td class="py-3 text-slate-900 font-mono text-sm">${item.code}</td>
            <td class="py-3 text-right text-slate-900 font-medium">Rs.${item.unit_price.toFixed(2)}</td>
            <td class="py-3 text-center">
                <div class="flex items-center justify-center space-x-1">
                    <button onclick="updateQuantity(${index}, ${item.quantity - 1})" 
                            class="p-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-md transition-colors duration-200"
                            ${item.quantity <= 1 ? 'disabled' : ''}>
                        <i data-lucide="minus" class="w-4 h-4"></i>
                    </button>
                    <input type="number" value="${item.quantity}" min="1" max="${item.available_stock}" 
                           onchange="updateQuantity(${index}, this.value)"
                           onkeydown="if(event.key === 'ArrowUp') { event.preventDefault(); updateQuantity(${index}, Math.min(${item.quantity + 1}, ${item.available_stock})); } else if(event.key === 'ArrowDown') { event.preventDefault(); updateQuantity(${index}, Math.max(${item.quantity - 1}, 1)); }"
                           class="w-16 px-2 py-1 bg-slate-50 border border-slate-300 rounded text-center text-slate-900 font-medium">
                    <button onclick="updateQuantity(${index}, Math.min(${item.quantity + 1}, ${item.available_stock}))" 
                            class="p-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-md transition-colors duration-200"
                            ${item.quantity >= item.available_stock ? 'disabled' : ''}>
                        <i data-lucide="plus" class="w-4 h-4"></i>
                    </button>
                </div>
            </td>
            <td class="py-3 text-right text-slate-900 font-semibold subtotal-cell">Rs.${subtotal.toFixed(2)}</td>
            <td class="py-3 text-center">
                <button onclick="removeFromCart(${index})" 
                        class="bg-red-100 hover:bg-red-200 text-red-600 border border-red-300 rounded-lg p-2 transition-all duration-200 group"
                        title="Remove from cart">
                    <i data-lucide="trash-2" class="w-5 h-5 group-hover:scale-110 transition-transform"></i>
                </button>
            </td>
        </tr>
    `;
    }).join('');
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Update quantity with validation
function updateQuantity(index, newQuantity) {
    const quantity = parseInt(newQuantity);
    if (quantity <= 0 || quantity > cart[index].available_stock) {
        showNotification('Invalid quantity', 'error');
        updateCartDisplay();
        triggerPaymentUpdate();
        return;
    }
    cart[index].quantity = quantity;
    updateCartDisplay();
    triggerPaymentUpdate();
}

// Remove from cart
function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
    triggerPaymentUpdate();
}

// Clear cart
function clearCart() {
    cart = [];
    selectedCustomer = null;
    updateCartDisplay();
    triggerPaymentUpdate();
    document.getElementById('customerSearch').value = '';
    document.getElementById('selectedCustomerId').value = '';
}

// Trigger payment update
function triggerPaymentUpdate() {
    const subtotal = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const total = subtotal - discount;
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const balance = paidAmount - total;
    
    document.getElementById('totalAmount').textContent = `Rs.${subtotal.toFixed(2)}`;
    document.getElementById('netPayable').textContent = `Rs.${total.toFixed(2)}`;
    document.getElementById('balance').textContent = `Rs.${balance.toFixed(2)}`;
    
    // Update balance color
    const balanceElement = document.getElementById('balance');
    if (balance >= 0) {
        balanceElement.style.color = '#16a34a';
    } else {
        balanceElement.style.color = '#dc2626';
    }
    
    // Update payment status
    const statusDiv = document.getElementById('paymentStatus');
    const statusSpan = statusDiv.querySelector('span');
    
    if (cart.length > 0) {
        statusDiv.classList.remove('hidden');
        if (balance >= 0) {
            statusSpan.textContent = 'Paid';
            statusSpan.className = 'px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-700';
        } else {
            statusSpan.textContent = 'Pending';
            statusSpan.className = 'px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-700';
        }
    } else {
        statusDiv.classList.add('hidden');
    }
}

// Set net payable amount
function setNetPayableAmount() {
    const netPayableText = document.getElementById('netPayable').textContent;
    const netPayable = parseFloat(netPayableText.replace('Rs.', ''));
    document.getElementById('paidAmount').value = netPayable.toFixed(2);
    triggerPaymentUpdate();
}


// Display customer results
function displayCustomerResults(customers) {
    const container = document.getElementById('customerResults');
    if (customers.length === 0) {
        container.innerHTML = '<div style="padding: 12px 16px; text-align: center; color: #64748b; font-size: 14px;">No customers found</div>';
        container.style.display = 'block';
        return;
    }

    container.innerHTML = customers.map(customer => `
        <div onclick="selectCustomer(${customer.id}, '${customer.name.replace(/'/g, "\\'")}', '${customer.phone}')" 
             style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; transition: background-color 0.2s; cursor: pointer;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div style="flex: 1;">
                    <div style="font-weight: 500; color: #1e293b;">${customer.name}</div>
                    <div style="font-size: 14px; color: #64748b; margin-top: 4px;">${customer.phone}</div>
                </div>
            </div>
        </div>
    `).join('');
    container.style.display = 'block';
}

// Select customer and store ID in hidden field
function selectCustomer(id, name, phone) {
    selectedCustomer = { id, name, phone };
    
    // Hide dropdown after selection
    document.getElementById('customerResults').style.display = 'none';
    
    // Fill search input with selected customer name
    document.getElementById('customerSearch').value = name;
    
    // Store customer ID in hidden field for final checkout
    document.getElementById('selectedCustomerId').value = id;
    
    // Update UI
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
    
    fetch('sale_clean.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            selectCustomer(data.customer_id, data.name, data.phone);
            closeCustomerModal();
            showNotification('Customer added successfully', 'success');
            
            // Automatic contact saving
            if (data.auto_save_contact && data.vcard_url) {
                // Show contact saving options
                showContactSavingOptions(data.name, data.phone, data.vcard_url);
            }
        } else {
            showNotification(data.message, 'error');
        }
    });
}

// Show contact saving options
function showContactSavingOptions(customerName, customerPhone, vcardUrl) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4 text-center">Save Customer Contact</h3>
            <div class="text-center mb-4">
                <p class="text-gray-700 mb-2">Customer: <strong>${customerName}</strong></p>
                <p class="text-gray-700 mb-4">Phone: <strong>${customerPhone}</strong></p>
                <p class="text-sm text-gray-600">Choose how to save this contact to your phone:</p>
            </div>
            
            <div class="space-y-3">
                <button onclick="downloadContactFile('${vcardUrl}', '${customerName}')" 
                        class="w-full px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center justify-center">
                    <i class="fas fa-download mr-2"></i>
                    Download Contact File
                </button>
                
                <button onclick="showContactQR('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition flex items-center justify-center">
                    <i class="fas fa-qrcode mr-2"></i>
                    Show QR Code
                </button>
                
                <button onclick="openWhatsAppDirect('${customerPhone}')" 
                        class="w-full px-4 py-3 bg-green-500 text-white rounded-lg hover:bg-green-600 transition flex items-center justify-center">
                    <i class="fab fa-whatsapp mr-2"></i>
                    Open WhatsApp
                </button>
                
                <button onclick="this.closest('.fixed').remove()" 
                        class="w-full px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                    Skip for Now
                </button>
            </div>
            
            <p class="text-xs text-gray-500 text-center mt-4">
                💡 Save contact now to easily reach customer later
            </p>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Download contact file
function downloadContactFile(vcardUrl, customerName) {
    const link = document.createElement('a');
    link.href = vcardUrl;
    link.download = `contact_${customerName.replace(/[^a-zA-Z0-9]/g, '_')}.vcf`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    showNotification('Contact file downloaded! Open it to save to your phone.', 'success');
}

// Show QR code for contact
function showContactQR(customerName, customerPhone) {
    // Generate vCard content for QR code
    const vcardContent = `BEGIN:VCARD
VERSION:3.0
FN:${customerName}
TEL;TYPE=CELL:${customerPhone}
ORG:MANZAR COMPUTER
TITLE:Customer
END:VCARD`;
    
    // Create QR code modal
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4 text-center">Scan to Save Contact</h3>
            <div class="text-center mb-4">
                <img src="https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=${encodeURIComponent(vcardContent)}&choe=UTF-8" 
                     alt="Contact QR Code" class="mx-auto border border-gray-300 rounded">
            </div>
            <p class="text-sm text-gray-600 text-center mb-4">
                Scan this QR code with your phone camera to automatically save the contact
            </p>
            <button onclick="this.closest('.fixed').remove()" 
                    class="w-full px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                Close
            </button>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Open WhatsApp directly
function openWhatsAppDirect(customerPhone) {
    // Format phone for WhatsApp
    let formattedPhone = customerPhone.replace(/[^0-9]/g, '');
    if (formattedPhone.startsWith('0') && formattedPhone.length === 11) {
        formattedPhone = '92' + formattedPhone.substring(1);
    }
    
    const whatsappUrl = `https://wa.me/${formattedPhone}`;
    window.open(whatsappUrl, '_blank');
    
    showNotification('WhatsApp opened! You can save the contact from there.', 'success');
}

// Finalize sale
function finalizeAndGenerateBill() {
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

    const formData = new FormData();
    formData.append('action', 'finalize_sale');
    formData.append('customer_id', selectedCustomer ? selectedCustomer.id : '');
    formData.append('total_amount', total);
    formData.append('discount', discount);
    formData.append('paid_amount', paid);
    formData.append('payment_method', getPaymentMethod());
    formData.append('cart_items', JSON.stringify(cart));
    
    fetch('sale_clean.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentSaleId = data.sale_id;
            
            // Show success toast notification
            showNotification(`✅ Sale completed successfully! Invoice #${data.sale_id}`, 'success');
            
            // Generate and open receipt
            generateReceipt(data.sale_id, total, paid, discount, data.balance, data.payment_status);
            
            // Refresh today's sales table
            fetchTodaySales();
            
            // Reset everything after successful sale
            resetAfterSale();
            
        } else {
            showNotification(`❌ ${data.message}`, 'error');
        }
    })
    .catch(error => {
        console.error('Sale error:', error);
        showNotification('Network error occurred during sale', 'error');
    });
}

// Get payment method
function getPaymentMethod() {
    return document.getElementById('paymentMethod').value;
}

// Reset everything after successful sale
function resetAfterSale() {
    // Clear cart
    cart = [];
    
    // Clear customer selection
    selectedCustomer = null;
    document.getElementById('selectedCustomerId').value = '';
    document.getElementById('customerSearch').value = '';
    document.getElementById('customerResults').innerHTML = '';
    
    // Reset payment fields
    document.getElementById('paidAmount').value = '';
    document.getElementById('discount').value = '0';
    
    // Clear product search
    document.getElementById('productSearch').value = '';
    document.getElementById('searchResults').innerHTML = '';
    
    // Update displays
    updateCartDisplay();
    triggerPaymentUpdate();
    
    showNotification('🔄 System reset - Ready for next sale', 'info');
}

// Generate printable bill function with WhatsApp sharing
window.generatePrintableBillWithData = function(saleId, invoiceNo, cartItems, paymentInfo) {
    console.log('🧾 generatePrintableBillWithData called with:', {
        saleId, 
        invoiceNo, 
        cartItemsCount: cartItems.length,
        paymentInfo
    });
    
    if (!cartItems || cartItems.length === 0) {
        console.error('❌ No cart items provided for bill generation');
        alert('❌ No items in cart for bill generation');
        return;
    }
    
    // Create bill HTML with WhatsApp sharing
    const billHTML = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Invoice ${invoiceNo}</title>
            <style>
                @media print {
                    body { margin: 0; padding: 10px; }
                    .no-print { display: none !important; }
                }
                
                body {
                    font-family: Arial, sans-serif;
                    color: #000;
                    background: #fff;
                    margin: 0;
                    padding: 20px;
                    line-height: 1.4;
                }
                
                .bill-container {
                    max-width: 800px;
                    margin: 0 auto;
                    background: white;
                    border: 1px solid #ddd;
                    padding: 20px;
                }
                
                .header {
                    text-align: center;
                    margin-bottom: 20px;
                    border-bottom: 2px solid #333;
                    padding-bottom: 15px;
                }
                
                .logo {
                    max-width: 120px;
                    height: auto;
                    margin-bottom: 10px;
                }
                
                .shop-name {
                    font-size: 24px;
                    font-weight: bold;
                    margin: 5px 0;
                }
                
                .shop-info {
                    font-size: 12px;
                    color: #666;
                    margin: 2px 0;
                }
                
                .invoice-info {
                    display: flex;
                    justify-content: space-between;
                    margin: 20px 0;
                    padding: 10px;
                    background: #f9f9f9;
                    border: 1px solid #eee;
                }
                
                .invoice-details h3 {
                    margin: 0 0 10px 0;
                    font-size: 18px;
                }
                
                .invoice-details p {
                    margin: 3px 0;
                    font-size: 12px;
                }
                
                .customer-details h3 {
                    margin: 0 0 10px 0;
                    font-size: 18px;
                }
                
                .customer-details p {
                    margin: 3px 0;
                    font-size: 12px;
                }
                
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 20px 0;
                }
                
                th, td {
                    border: 1px solid #ddd;
                    padding: 8px;
                    text-align: left;
                    font-size: 12px;
                }
                
                th {
                    background: #f5f5f5;
                    font-weight: bold;
                }
                
                .text-right {
                    text-align: right;
                }
                
                .text-center {
                    text-align: center;
                }
                
                .summary {
                    margin-top: 20px;
                    padding: 15px;
                    background: #f9f9f9;
                    border: 1px solid #eee;
                }
                
                .summary-row {
                    display: flex;
                    justify-content: space-between;
                    margin: 5px 0;
                    font-size: 12px;
                }
                
                .summary-row.total {
                    font-weight: bold;
                    font-size: 14px;
                    border-top: 1px solid #ddd;
                    padding-top: 10px;
                    margin-top: 10px;
                }
                
                .footer {
                    margin-top: 30px;
                    padding-top: 15px;
                    border-top: 1px solid #ddd;
                    text-align: center;
                    font-size: 10px;
                    color: #666;
                }
                
                .developer-info {
                    font-size: 10px;
                    color: #999;
                    margin-top: 10px;
                }
                
                .print-btn {
                    background: #007bff;
                    color: white;
                    padding: 10px 20px;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                    margin: 10px;
                }
                
                .whatsapp-btn {
                    background: #25D366;
                    color: white;
                    padding: 10px 20px;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                    margin: 10px;
                }
                
                @media (max-width: 600px) {
                    .bill-container {
                        padding: 10px;
                    }
                    
                    .invoice-info {
                        flex-direction: column;
                    }
                    
                    th, td {
                        font-size: 10px;
                        padding: 5px;
                    }
                    
                    .shop-name {
                        font-size: 20px;
                    }
                }
            </style>
        </head>
        <body>
            <div class="bill-container">
                <div class="header">
                    <img src="logo-01.png" alt="Shop Logo" class="logo">
                    <div class="shop-name">Manzar Computer</div>
                    <div class="shop-info">Your Trusted Computer & Accessories Store</div>
                    <div class="shop-info">📍 Your Shop Address Here</div>
                    <div class="shop-info">📞 +92 XXXXXXXXXX</div>
                </div>
                
                <div class="invoice-info">
                    <div class="invoice-details">
                        <h3>Invoice Details</h3>
                        <p><strong>Invoice #:</strong> ${invoiceNo}</p>
                        <p><strong>Sale ID:</strong> #${saleId}</p>
                        <p><strong>Date:</strong> ${new Date().toLocaleDateString()}</p>
                        <p><strong>Time:</strong> ${new Date().toLocaleTimeString()}</p>
                        <p><strong>Payment:</strong> ${paymentInfo.paymentMethod.toUpperCase()}</p>
                    </div>
                    <div class="customer-details">
                        <h3>Customer Info</h3>
                        <p><strong>Name:</strong> ${paymentInfo.customerName}</p>
                        ${paymentInfo.customerId ? `<p><strong>ID:</strong> ${paymentInfo.customerId}</p>` : ''}
                        <p><strong>Type:</strong> ${paymentInfo.customerId ? 'Registered' : 'Walk-in'}</p>
                    </div>
                </div>
                
                <table>
                    <thead>
                        <tr>
                                <th>#</th>
                                <th>Item Name</th>
                                <th>Code</th>
                                <th class="text-right">Price</th>
                                <th class="text-center">Qty</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${cartItems.map((item, index) => `
                                <tr>
                                        <td>${index + 1}</td>
                                        <td>${item.name}</td>
                                        <td>${item.code}</td>
                                        <td class="text-right">Rs.${item.price.toFixed(2)}</td>
                                        <td class="text-center">${item.quantity}</td>
                                        <td class="text-right">Rs.${item.total.toFixed(2)}</td>
                                    </tr>
                            `).join('')}
                        </tbody>
                    </table>
                
                <div class="summary">
                    <div class="summary-row">
                        <span><strong>Total Amount:</strong></span>
                        <span>${paymentInfo.totalAmount}</span>
                    </div>
                    <div class="summary-row">
                        <span><strong>Discount:</strong></span>
                        <span>Rs.${parseFloat(paymentInfo.discount).toFixed(2)}</span>
                    </div>
                    <div class="summary-row">
                        <span><strong>Net Payable:</strong></span>
                        <span>${paymentInfo.netPayable}</span>
                    </div>
                    <div class="summary-row">
                        <span><strong>Paid Amount:</strong></span>
                        <span>Rs.${parseFloat(paymentInfo.paidAmount).toFixed(2)}</span>
                    </div>
                    <div class="summary-row">
                        <span><strong>Balance:</strong></span>
                        <span>${paymentInfo.balance}</span>
                    </div>
                    <div class="summary-row total">
                        <span><strong>Payment Status:</strong></span>
                        <span>${parseFloat(paymentInfo.paidAmount) >= parseFloat(paymentInfo.netPayable.replace('Rs.', '')) ? '✅ PAID' : '⚠️ PENDING'}</span>
                    </div>
                </div>
                
                <div class="footer">
                    <div><strong>Thank you for your business!</strong></div>
                    <div>Please visit again</div>
                    <div class="developer-info">
                        <hr>
                        <div><strong>Developed by:</strong> Devlyx Solution</div>
                        <div>Contact: +92 339 5129192 | +92 334 5182049</div>
                    </div>
                </div>
            </div>
            
            <div class="no-print" style="text-align: center; margin: 20px;">
                <button onclick="window.print()" class="print-btn">🖨️ Print Invoice</button>
                <button onclick="shareViaWhatsApp()" class="whatsapp-btn">📱 Share via WhatsApp</button>
                <button onclick="window.close()" class="print-btn">❌ Close</button>
            </div>
            
            <script>
                function shareViaWhatsApp() {
                    const message = \`*Invoice ${invoiceNo}*\\n\\n*Customer:* ${paymentInfo.customerName}\\n*Date:* ${new Date().toLocaleDateString()}\\n*Total:* ${paymentInfo.totalAmount}\\n\\n*Items:*\\n${cartItems.map((item, index) => \`\${index + 1}. ${item.name} - Rs.${item.total.toFixed(2)}\`).join('\\n')}\`;
                    
                    const whatsappUrl = \`https://wa.me/?text=\${encodeURIComponent(message)}\`;
                    window.open(whatsappUrl, '_blank');
                }
            </script>
        </body>
        </html>
    `;
    
    console.log('🧾 Opening bill window...');
    
    // Open bill in new window
    try {
        const billWindow = window.open('', '_blank');
        if (!billWindow) {
            console.error('❌ Failed to open bill window - popup blocked');
            alert('❌ Bill popup blocked. Please allow popups for this site.');
            return;
        }
        
        billWindow.document.write(billHTML);
        billWindow.document.close();
        console.log('✅ Bill window opened successfully');
    } catch (error) {
        console.error('❌ Error opening bill window:', error);
        alert('❌ Error generating bill: ' + error.message);
    }
};

// Generate receipt
function generateReceipt(saleId, total, paid, discount = 0, balance = 0, paymentStatus = 'Paid') {
    const customerName = selectedCustomer ? selectedCustomer.name : 'Walk-in Customer';
    const customerPhone = selectedCustomer ? selectedCustomer.phone : 'N/A';
    const date = new Date().toLocaleDateString();
    const time = new Date().toLocaleTimeString();
    
    const receiptContent = `
        <div class="receipt-container" style="background: white; color: #000000; padding: 20px; font-family: 'Courier New', monospace; width: 100%; max-width: 400px; margin: 0 auto; border: 2px solid #000000; box-sizing: border-box; min-height: 600px;">
            <!-- Logo Section -->
            <div style="text-align: center; margin-bottom: 20px;">
                <img src="logo-01.png" alt="MANZAR COMPUTER Logo" 
                     style="max-width: 180px; height: auto; margin-bottom: 10px; display: block; margin-left: auto; margin-right: auto;"
                     onerror="this.style.display='none';">
                <h1 style="margin: 0; font-size: 20px; font-weight: bold; color: #000000; line-height: 1.3;">MANZAR COMPUTER</h1>
                <p style="margin: 5px 0; font-size: 14px; color: #000000;">Computer & Electronics Shop</p>
                <p style="margin: 3px 0; font-size: 12px; color: #000000;">Phone: +92 XXXXX XXXXX</p>
                <p style="margin: 3px 0; font-size: 12px; color: #000000;">GST: XXXXXXXXXX</p>
            </div>
            
            <!-- Invoice Details -->
            <div style="border-top: 2px solid #000000; border-bottom: 2px solid #000000; padding: 12px 0; margin: 15px 0;">
                <div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 13px;">
                    <span style="font-weight: bold; color: #000000;">Invoice:</span>
                    <span style="color: #000000;">#${saleId}</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 13px;">
                    <span style="font-weight: bold; color: #000000;">Date:</span>
                    <span style="color: #000000;">${date}</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 13px;">
                    <span style="font-weight: bold; color: #000000;">Time:</span>
                    <span style="color: #000000;">${time}</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 13px;">
                    <span style="font-weight: bold; color: #000000;">Customer:</span>
                    <span style="color: #000000; max-width: 150px; word-wrap: break-word; text-align: right;">${customerName}</span>
                </div>
                ${customerPhone !== 'N/A' ? `
                <div style="display: flex; justify-content: space-between; margin: 3px 0; font-size: 11px;">
                    <span style="font-weight: bold; color: #000000;">Phone:</span>
                    <span style="color: #000000;">${customerPhone}</span>
                </div>
                ` : ''}
            </div>
            
            <!-- Items Table -->
            <div style="margin: 15px 0;">
                <div style="border-bottom: 2px solid #000000; padding: 8px 0; font-size: 12px; font-weight: bold; color: #000000;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="flex: 3; color: #000000;">Item</span>
                        <span style="width: 40px; text-align: center; color: #000000;">Qty</span>
                        <span style="width: 50px; text-align: right; color: #000000;">Price</span>
                        <span style="width: 50px; text-align: right; color: #000000;">Total</span>
                    </div>
                </div>
                ${cart.map(item => `
                    <div style="border-bottom: 1px solid #cccccc; padding: 6px 0; font-size: 11px; color: #000000;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <span style="flex: 3; color: #000000; word-wrap: break-word; line-height: 1.3;">${item.name}</span>
                            <span style="width: 40px; text-align: center; color: #000000;">${item.quantity}</span>
                            <span style="width: 50px; text-align: right; color: #000000;">Rs.${item.unit_price.toFixed(2)}</span>
                            <span style="width: 50px; text-align: right; font-weight: bold; color: #000000;">Rs.${(item.unit_price * item.quantity).toFixed(2)}</span>
                        </div>
                    </div>
                `).join('')}
            </div>
            
            <!-- Payment Summary -->
            <div style="border-top: 2px solid #000000; padding-top: 12px; margin-top: 15px; font-size: 13px;">
                <div style="display: flex; justify-content: space-between; margin: 8px 0;">
                    <span style="font-weight: bold; color: #000000;">Total:</span>
                    <span style="font-weight: bold; color: #000000;">Rs.${total.toFixed(2)}</span>
                </div>
                ${discount > 0 ? `
                <div style="display: flex; justify-content: space-between; margin: 8px 0;">
                    <span style="font-weight: bold; color: #000000;">Discount:</span>
                    <span style="font-weight: bold; color: #000000;">-Rs.${discount.toFixed(2)}</span>
                </div>
                ` : ''}
                <div style="display: flex; justify-content: space-between; margin: 8px 0;">
                    <span style="font-weight: bold; color: #000000;">Paid:</span>
                    <span style="font-weight: bold; color: #000000;">Rs.${paid.toFixed(2)}</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin: 10px 0; padding-top: 8px; border-top: 2px solid #000000; font-size: 14px;">
                    <span style="font-weight: bold; color: #000000;">Balance:</span>
                    <span style="font-weight: bold; color: #000000;">Rs.${balance.toFixed(2)}</span>
                </div>
                <div style="text-align: center; margin-top: 12px;">
                    <span style="padding: 5px 12px; font-size: 12px; font-weight: bold; border: 2px solid #000000; background: white; color: #000000;">
                        ${paymentStatus}
                    </span>
                </div>
            </div>
            
            <!-- Footer -->
            <div style="text-align: center; margin-top: 20px; padding-top: 15px; border-top: 2px solid #000000; font-size: 12px;">
                <p style="margin: 8px 0; font-weight: bold; color: #000000; font-size: 14px;">Thank you for your purchase!</p>
                <p style="margin: 5px 0; color: #000000; font-size: 12px;">Visit Again</p>
                <p style="margin: 10px 0 0 0; font-style: italic; color: #000000; font-size: 11px;">** Computer Generated **</p>
            </div>
        </div>
    `;
    
    document.getElementById('receiptContent').innerHTML = receiptContent;
    document.getElementById('receiptModal').classList.remove('hidden');
    
    // Auto-print after 1 second (optional)
    setTimeout(() => {
        // Uncomment next line to auto-print receipts
        // window.print();
    }, 1000);
}

// Open print dialog with options
function openPrintDialog() {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <h3 class="text-xl font-semibold mb-6 text-center">🖨️ Print Settings</h3>
            
            <!-- Paper Size Selection -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-3">📄 Select Paper Size:</label>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <button onclick="setPaperSize('A4')" data-paper="A4"
                            class="paper-size-btn px-4 py-3 bg-blue-100 border-2 border-blue-500 text-blue-700 rounded-lg hover:bg-blue-200 transition flex items-center justify-center">
                        <span class="font-medium">A4</span>
                        <span class="text-xs text-gray-600 ml-2">(210×297mm)</span>
                    </button>
                    
                    <button onclick="setPaperSize('A3')" data-paper="A3"
                            class="paper-size-btn px-4 py-3 bg-gray-100 border-2 border-gray-300 text-gray-700 rounded-lg hover:bg-gray-200 transition flex items-center justify-center">
                        <span class="font-medium">A3</span>
                        <span class="text-xs text-gray-600 ml-2">(297×420mm)</span>
                    </button>
                    
                    <button onclick="setPaperSize('A5')" data-paper="A5"
                            class="paper-size-btn px-4 py-3 bg-gray-100 border-2 border-gray-300 text-gray-700 rounded-lg hover:bg-gray-200 transition flex items-center justify-center">
                        <span class="font-medium">A5</span>
                        <span class="text-xs text-gray-600 ml-2">(148×210mm)</span>
                    </button>
                    
                    <button onclick="setPaperSize('A2')" data-paper="A2"
                            class="paper-size-btn px-4 py-3 bg-gray-100 border-2 border-gray-300 text-gray-700 rounded-lg hover:bg-gray-200 transition flex items-center justify-center">
                        <span class="font-medium">A2</span>
                        <span class="text-xs text-gray-600 ml-2">(420×594mm)</span>
                    </button>
                    
                    <button onclick="setPaperSize('A1')" data-paper="A1"
                            class="paper-size-btn px-4 py-3 bg-gray-100 border-2 border-gray-300 text-gray-700 rounded-lg hover:bg-gray-200 transition flex items-center justify-center">
                        <span class="font-medium">A1</span>
                        <span class="text-xs text-gray-600 ml-2">(594×841mm)</span>
                    </button>
                    
                    <button onclick="setPaperSize('Letter')" data-paper="Letter"
                            class="paper-size-btn px-4 py-3 bg-gray-100 border-2 border-gray-300 text-gray-700 rounded-lg hover:bg-gray-200 transition flex items-center justify-center">
                        <span class="font-medium">Letter</span>
                        <span class="text-xs text-gray-600 ml-2">(8.5×11in)</span>
                    </button>
                    
                    <button onclick="setPaperSize('Legal')" data-paper="Legal"
                            class="paper-size-btn px-4 py-3 bg-gray-100 border-2 border-gray-300 text-gray-700 rounded-lg hover:bg-gray-200 transition flex items-center justify-center">
                        <span class="font-medium">Legal</span>
                        <span class="text-xs text-gray-600 ml-2">(8.5×14in)</span>
                    </button>
                    
                    <button onclick="setPaperSize('Tabloid')" data-paper="Tabloid"
                            class="paper-size-btn px-4 py-3 bg-gray-100 border-2 border-gray-300 text-gray-700 rounded-lg hover:bg-gray-200 transition flex items-center justify-center">
                        <span class="font-medium">Tabloid</span>
                        <span class="text-xs text-gray-600 ml-2">(11×17in)</span>
                    </button>
                    
                    <button onclick="setPaperSize('Thermal')" data-paper="Thermal"
                            class="paper-size-btn px-4 py-3 bg-gray-100 border-2 border-gray-300 text-gray-700 rounded-lg hover:bg-gray-200 transition flex items-center justify-center">
                        <span class="font-medium">Thermal</span>
                        <span class="text-xs text-gray-600 ml-2">(80mm)</span>
                    </button>
                </div>
            </div>
            
            <!-- Print Options -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-3">⚙️ Print Options:</label>
                <div class="space-y-3">
                    <div class="flex items-center">
                        <input type="checkbox" id="printHeader" checked class="mr-3 h-4 w-4 text-blue-600">
                        <label for="printHeader" class="text-sm text-gray-700">Include Header (Logo & Shop Info)</label>
                    </div>
                    <div class="flex items-center">
                        <input type="checkbox" id="printFooter" checked class="mr-3 h-4 w-4 text-blue-600">
                        <label for="printFooter" class="text-sm text-gray-700">Include Footer (Thank you message)</label>
                    </div>
                    <div class="flex items-center">
                        <input type="checkbox" id="printBorders" checked class="mr-3 h-4 w-4 text-blue-600">
                        <label for="printBorders" class="text-sm text-gray-700">Include Borders</label>
                    </div>
                </div>
            </div>
            
            <!-- Print Quality -->
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-3">🎨 Print Quality:</label>
                <div class="flex space-x-3">
                    <button onclick="setPrintQuality('draft')" data-quality="draft"
                            class="quality-btn px-4 py-2 bg-gray-100 border-2 border-gray-300 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                        Draft
                    </button>
                    <button onclick="setPrintQuality('normal')" data-quality="normal"
                            class="quality-btn px-4 py-2 bg-blue-100 border-2 border-blue-500 text-blue-700 rounded-lg hover:bg-blue-200 transition">
                        Normal
                    </button>
                    <button onclick="setPrintQuality('high')" data-quality="high"
                            class="quality-btn px-4 py-2 bg-gray-100 border-2 border-gray-300 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                        High
                    </button>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex space-x-3">
                <button onclick="printWithSettings()" 
                        class="flex-1 px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center justify-center">
                    <i class="fas fa-print mr-2"></i>
                    Print Now
                </button>
                
                <button onclick="printPreviewWithSettings()" 
                        class="flex-1 px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center justify-center">
                    <i class="fas fa-eye mr-2"></i>
                    Preview
                </button>
                
                <button onclick="this.closest('.fixed').remove()" 
                        class="px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                    Cancel
                </button>
            </div>
            
            <!-- Info Section -->
            <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                <p class="text-sm text-blue-800">
                    <strong>💡 Tip:</strong> Select your paper size above. The system will automatically adjust the layout for optimal printing.
                </p>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Global print settings
let printSettings = {
    paperSize: 'A4',
    quality: 'normal',
    includeHeader: true,
    includeFooter: true,
    includeBorders: true
};

// Set paper size
function setPaperSize(size) {
    printSettings.paperSize = size;
    
    // Update button styles
    document.querySelectorAll('.paper-size-btn').forEach(btn => {
        btn.classList.remove('bg-blue-100', 'border-blue-500', 'text-blue-700');
        btn.classList.add('bg-gray-100', 'border-gray-300', 'text-gray-700');
    });
    
    // Highlight selected button
    const selectedBtn = document.querySelector(`[data-paper="${size}"]`);
    if (selectedBtn) {
        selectedBtn.classList.remove('bg-gray-100', 'border-gray-300', 'text-gray-700');
        selectedBtn.classList.add('bg-blue-100', 'border-blue-500', 'text-blue-700');
    }
}

// Set print quality
function setPrintQuality(quality) {
    printSettings.quality = quality;
    
    // Update button styles
    document.querySelectorAll('.quality-btn').forEach(btn => {
        btn.classList.remove('bg-blue-100', 'border-blue-500', 'text-blue-700');
        btn.classList.add('bg-gray-100', 'border-gray-300', 'text-gray-700');
    });
    
    // Highlight selected button
    const selectedBtn = document.querySelector(`[data-quality="${quality}"]`);
    if (selectedBtn) {
        selectedBtn.classList.remove('bg-gray-100', 'border-gray-300', 'text-gray-700');
        selectedBtn.classList.add('bg-blue-100', 'border-blue-500', 'text-blue-700');
    }
}

// Print with current settings
function printWithSettings() {
    // Update settings from checkboxes
    printSettings.includeHeader = document.getElementById('printHeader').checked;
    printSettings.includeFooter = document.getElementById('printFooter').checked;
    printSettings.includeBorders = document.getElementById('printBorders').checked;
    
    // Apply settings to receipt
    applyPrintSettings();
    
    // Close dialog and print
    document.querySelectorAll('.fixed').forEach(modal => modal.remove());
    
    showNotification(`Printing on ${printSettings.paperSize} paper...`, 'info');
    
    setTimeout(() => {
        window.print();
        showNotification('Print dialog opened', 'success');
    }, 500);
}

// Print preview with settings
function printPreviewWithSettings() {
    // Update settings from checkboxes
    printSettings.includeHeader = document.getElementById('printHeader').checked;
    printSettings.includeFooter = document.getElementById('printFooter').checked;
    printSettings.includeBorders = document.getElementById('printBorders').checked;
    
    // Apply settings to receipt
    applyPrintSettings();
    
    // Close dialog
    document.querySelectorAll('.fixed').forEach(modal => modal.remove());
    
    showNotification('Preview mode activated', 'info');
}

// Apply print settings to receipt
function applyPrintSettings() {
    const receiptContainer = document.querySelector('.receipt-container');
    if (!receiptContainer) return;
    
    // Remove all existing print classes
    receiptContainer.className = 'receipt-container';
    
    // Add paper size class
    receiptContainer.classList.add(`print-${printSettings.paperSize.toLowerCase()}`);
    
    // Add quality class
    receiptContainer.classList.add(`quality-${printSettings.quality}`);
    
    // Apply header/footer visibility
    const headerSection = receiptContainer.querySelector('div[style*="text-align: center; margin-bottom"]');
    const footerSection = receiptContainer.querySelector('div[style*="text-align: center; margin-top"]');
    
    if (headerSection) {
        headerSection.style.display = printSettings.includeHeader ? 'block' : 'none';
    }
    
    if (footerSection) {
        footerSection.style.display = printSettings.includeFooter ? 'block' : 'none';
    }
    
    // Apply borders
    if (!printSettings.includeBorders) {
        receiptContainer.style.border = 'none';
        const borders = receiptContainer.querySelectorAll('[style*="border"]');
        borders.forEach(el => {
            el.style.border = 'none';
        });
    }
}

// Simple print function - goes directly to browser print
function printReceipt() {
    // Show loading message
    showNotification('Preparing receipt for printing...', 'info');
    
    // Wait a moment for styles to apply, then print
    setTimeout(() => {
        window.print();
        showNotification('Print dialog opened', 'success');
    }, 500);
}

// Close receipt modal
function closeReceiptModal() {
    document.getElementById('receiptModal').classList.add('hidden');
}

// Share receipt on WhatsApp
function shareReceiptOnWhatsApp() {
    if (!currentSaleId) {
        showNotification('No receipt to share', 'error');
        return;
    }
    
    const customerName = selectedCustomer ? selectedCustomer.name : 'Walk-in Customer';
    const customerPhone = selectedCustomer ? selectedCustomer.phone : null;
    
    // If no customer phone, just share receipt image
    if (!customerPhone || customerPhone === 'N/A') {
        shareReceiptImage();
        return;
    }
    
    // Show enhanced WhatsApp sharing options
    showWhatsAppSharingOptions(customerName, customerPhone);
}

// Show enhanced WhatsApp sharing options
function showWhatsAppSharingOptions(customerName, customerPhone) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4 text-center">Share Bill on WhatsApp</h3>
            <div class="text-center mb-4">
                <p class="text-gray-700 mb-2">Customer: <strong>${customerName}</strong></p>
                <p class="text-gray-700 mb-4">Phone: <strong>${customerPhone}</strong></p>
                <p class="text-sm text-gray-600">Choose sharing option:</p>
            </div>
            
            <div class="space-y-3">
                <button onclick="saveContactAndShare('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center justify-center">
                    <i class="fas fa-user-plus mr-2"></i>
                    Save Contact & Send Bill
                </button>
                
                <button onclick="sendBillOnly('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center justify-center">
                    <i class="fas fa-paper-plane mr-2"></i>
                    Send Bill Only
                </button>
                
                <button onclick="shareReceiptImage()" 
                        class="w-full px-4 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition flex items-center justify-center">
                    <i class="fas fa-image mr-2"></i>
                    Share Receipt Image
                </button>
                
                <button onclick="this.closest('.fixed').remove()" 
                        class="w-full px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                    Cancel
                </button>
            </div>
            
            <p class="text-xs text-gray-500 text-center mt-4">
                💡 "Save Contact & Send Bill" recommended for first-time customers
            </p>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Save contact to WhatsApp and then send bill
function saveContactAndShare(customerName, customerPhone) {
    // Direct WhatsApp contact saving method
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4 text-center">Save Contact & Send Bill</h3>
            <div class="text-center mb-4">
                <p class="text-gray-700 mb-2">Customer: <strong>${customerName}</strong></p>
                <p class="text-gray-700 mb-4">Phone: <strong>${customerPhone}</strong></p>
                <p class="text-sm text-gray-600">Choose saving method:</p>
            </div>
            
            <div class="space-y-3">
                <button onclick="downloadContactVCard('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center justify-center">
                    <i class="fas fa-download mr-2"></i>
                    Download Contact File
                </button>
                
                <button onclick="openWhatsAppAndSave('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center justify-center">
                    <i class="fab fa-whatsapp mr-2"></i>
                    Open WhatsApp & Save
                </button>
                
                <button onclick="sendBillMessage('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition flex items-center justify-center">
                    <i class="fas fa-paper-plane mr-2"></i>
                    Send Bill Only
                </button>
                
                <button onclick="this.closest('.fixed').remove()" 
                        class="w-full px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                    Cancel
                </button>
            </div>
            
            <p class="text-xs text-gray-500 text-center mt-4">
                💡 "Download Contact File" automatically saves to your phone
            </p>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Download vCard contact file (instant method)
function downloadContactVCard(customerName, customerPhone) {
    // Generate vCard content
    const vcardContent = `BEGIN:VCARD
VERSION:3.0
FN:${customerName}
TEL;TYPE=CELL,MAIN:${customerPhone}
TEL;TYPE=VOICE:${customerPhone}
ORG:MANZAR COMPUTER
TITLE:Customer
NOTE:Customer from MANZAR COMPUTER POS System - Added on ${new Date().toLocaleString()}
REV:${new Date().toISOString().replace(/[-:]/g, '').replace(/\..+/, '')}Z
END:VCARD`;
    
    // Create and download vCard file
    const blob = new Blob([vcardContent], { type: 'text/vcard' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `contact_${customerName.replace(/[^a-zA-Z0-9]/g, '_')}.vcf`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    window.URL.revokeObjectURL(url);
    
    // Show next step
    setTimeout(() => {
        const nextModal = document.createElement('div');
        nextModal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
        nextModal.innerHTML = `
            <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
                <h3 class="text-lg font-semibold mb-4 text-center">✅ Contact File Downloaded!</h3>
                <div class="text-center mb-4">
                    <p class="text-gray-700 mb-2">File: <strong>contact_${customerName}.vcf</strong></p>
                    <p class="text-sm text-gray-600 mb-4">Open this file on your phone to automatically save the contact</p>
                    <div class="bg-green-50 border border-green-200 rounded p-3 mb-4">
                        <p class="text-sm text-green-800">📱 On phone: Open file → Contact automatically saved</p>
                    </div>
                </div>
                
                <div class="flex space-x-3">
                    <button onclick="this.closest('.fixed').remove(); sendBillMessage('${customerName}', '${customerPhone}')" 
                            class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        Contact Saved → Send Bill
                    </button>
                    <button onclick="this.closest('.fixed').remove()" 
                            class="flex-1 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                        Close
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(nextModal);
        
        // Close modal when clicking outside
        nextModal.addEventListener('click', function(e) {
            if (e.target === nextModal) {
                nextModal.remove();
            }
        });
    }, 1000);
    
    showNotification('Contact file downloaded! Open it to save to your phone.', 'success');
}

// Open WhatsApp and save contact from there
function openWhatsAppAndSave(customerName, customerPhone) {
    // Format phone for WhatsApp
    let formattedPhone = customerPhone.replace(/[^0-9]/g, '');
    if (formattedPhone.startsWith('0') && formattedPhone.length === 11) {
        formattedPhone = '92' + formattedPhone.substring(1);
    }
    
    // Open WhatsApp with a simple message first
    const message = `Hi ${customerName}! This is ${customerName} from MANZAR COMPUTER. I'm saving your contact for future orders. Thank you! 😊`;
    const whatsappUrl = `https://wa.me/${formattedPhone}?text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank');
    
    // Show instructions
    setTimeout(() => {
        const instructionModal = document.createElement('div');
        instructionModal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
        instructionModal.innerHTML = `
            <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
                <h3 class="text-lg font-semibold mb-4 text-center">📱 WhatsApp Opened!</h3>
                <div class="text-center mb-4">
                    <p class="text-gray-700 mb-3">To save ${customerName} to your contacts:</p>
                    <div class="text-left bg-blue-50 border border-blue-200 rounded p-3 mb-4">
                        <p class="text-sm text-blue-800 mb-2">1. In WhatsApp, tap <strong>${customerName}</strong> at the top</p>
                        <p class="text-sm text-blue-800 mb-2">2. Tap <strong>"Add to Contacts"</strong></p>
                        <p class="text-sm text-blue-800">3. Save as <strong>"${customerName}"</strong></p>
                    </div>
                </div>
                
                <div class="flex space-x-3">
                    <button onclick="this.closest('.fixed').remove(); sendBillMessage('${customerName}', '${customerPhone}')" 
                            class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        Contact Saved → Send Bill
                    </button>
                    <button onclick="this.closest('.fixed').remove()" 
                            class="flex-1 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                        Close
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(instructionModal);
        
        // Close modal when clicking outside
        instructionModal.addEventListener('click', function(e) {
            if (e.target === instructionModal) {
                instructionModal.remove();
            }
        });
    }, 2000);
    
    showNotification('WhatsApp opened! Follow instructions to save contact.', 'success');
}

// Send bill message only (no contact saving)
function sendBillOnly(customerName, customerPhone) {
    sendBillMessage(customerName, customerPhone);
}

// Send bill message via WhatsApp
function sendBillMessage(customerName, customerPhone) {
    // Calculate bill details
    const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    const balance = paid - (total - discount);
    const paymentStatus = balance >= 0 ? 'Paid' : 'Pending';
    
    // Format phone for WhatsApp
    let formattedPhone = customerPhone.replace(/[^0-9]/g, '');
    if (formattedPhone.startsWith('0') && formattedPhone.length === 11) {
        formattedPhone = '92' + formattedPhone.substring(1);
    }
    
    // First, save contact to your WhatsApp contacts
    saveContactToWhatsApp(customerName, customerPhone, () => {
        // Then open WhatsApp to send bill
        sendBillToSavedContact(customerName, customerPhone, total, discount, paid, balance, paymentStatus);
    });
}

// Save contact to your WhatsApp contacts first
function saveContactToWhatsApp(customerName, customerPhone, callback) {
    // Create super simple modal
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4 text-center">📱 Send Bill to ${customerName}</h3>
            <div class="text-center mb-4">
                <p class="text-gray-700 mb-2">Customer: <strong>${customerName}</strong></p>
                <p class="text-gray-700 mb-4">Phone: <strong>${customerPhone}</strong></p>
            </div>
            
            <div class="space-y-3">
                <button onclick="sendBillNow('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-4 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center justify-center text-lg">
                    <i class="fab fa-whatsapp mr-3"></i>
                    Send Bill Now
                    <span class="text-xs ml-auto">⭐ Easiest</span>
                </button>
                
                <button onclick="saveContactFirst('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center justify-center">
                    <i class="fas fa-user-plus mr-2"></i>
                    Save Contact First
                </button>
                
                <button onclick="this.closest('.fixed').remove()" 
                        class="w-full px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                    Cancel
                </button>
            </div>
            
            <p class="text-xs text-gray-500 text-center mt-4">
                💡 Click "Send Bill Now" - WhatsApp will handle everything automatically
            </p>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Send bill now - super simple
function sendBillNow(customerName, customerPhone) {
    // Calculate bill details
    const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    const balance = paid - (total - discount);
    const paymentStatus = balance >= 0 ? 'Paid' : 'Pending';
    
    // Format phone for WhatsApp
    let formattedPhone = customerPhone.replace(/[^0-9]/g, '');
    if (formattedPhone.startsWith('0') && formattedPhone.length === 11) {
        formattedPhone = '92' + formattedPhone.substring(1);
    }
    
    // Create simple message
    const message = `Hello ${customerName}! 🧾
    
Your invoice from MANZAR COMPUTER:
📱 Invoice: #${currentSaleId}
💰 Total: Rs.${total.toFixed(2)}
💳 Paid: Rs${paid.toFixed(2)}
📊 Status: ${paymentStatus}
${balance < 0 ? `⚠️ Balance: Rs${Math.abs(balance).toFixed(2)}` : '✅ Fully Paid'}

Thank you! 😊
📍 MANZAR COMPUTER`;
    
    // Open WhatsApp directly
    const whatsappUrl = `https://wa.me/${formattedPhone}?text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank');
    
    // Show success message
    showSuccessMessage(customerName);
    
    // Close modal
    document.querySelectorAll('.fixed').forEach(modal => modal.remove());
}

// Show success message
function showSuccessMessage(customerName) {
    const successModal = document.createElement('div');
    successModal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    successModal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4 text-center">
            <div class="text-6xl mb-4">✅</div>
            <h3 class="text-xl font-semibold mb-2">Bill Sent!</h3>
            <p class="text-gray-700 mb-4">WhatsApp opened with bill for <strong>${customerName}</strong></p>
            
            <div class="bg-green-50 border border-green-200 rounded p-3 mb-4">
                <p class="text-sm text-green-800">💡 <strong>Tip:</strong> In WhatsApp, tap "Create New Contact" to save ${customerName} for future messages</p>
            </div>
            
            <button onclick="this.closest('.fixed').remove()" 
                    class="w-full px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                Got It!
            </button>
        </div>
    `;
    document.body.appendChild(successModal);
    
    // Auto-close after 3 seconds
    setTimeout(() => {
        if (successModal.parentNode) {
            successModal.remove();
        }
    }, 3000);
    
    // Close modal when clicking outside
    successModal.addEventListener('click', function(e) {
        if (e.target === successModal) {
            successModal.remove();
        }
    });
}

// Save contact first (if user really wants to)
function saveContactFirst(customerName, customerPhone) {
    // Create simple contact saving
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4 text-center">📱 Save ${customerName} Contact</h3>
            <div class="text-center mb-4">
                <p class="text-gray-700 mb-4">Choose how to save contact:</p>
            </div>
            
            <div class="space-y-3">
                <button onclick="quickSaveContact('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center justify-center">
                    <i class="fas fa-mobile-alt mr-2"></i>
                    Send to My Phone
                </button>
                
                <button onclick="copyContactInfo('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center justify-center">
                    <i class="fas fa-copy mr-2"></i>
                    Copy Contact Info
                </button>
                
                <button onclick="this.closest('.fixed').remove(); sendBillNow('${customerName}', '${customerPhone}')" 
                        class="w-full px-4 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition flex items-center justify-center">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Send Bill
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Quick save contact - send to phone
function quickSaveContact(customerName, customerPhone) {
    // Create WhatsApp message to yourself with contact info
    const message = `📱 NEW CONTACT TO SAVE:

Name: ${customerName}
Phone: ${customerPhone}
Business: MANZAR COMPUTER

💾 Save this contact:
1. Copy the info above
2. Open your phone's Contacts app
3. Create New Contact
4. Paste the info
5. Save

Then you can message ${customerName} anytime! 😊`;
    
    // Open WhatsApp with your own number (you'll need to set your number)
    window.open(`https://wa.me/923001234567?text=${encodeURIComponent(message)}`, '_blank');
    
    showNotification('Contact info sent to your WhatsApp! Save it from there.', 'success');
}

// Copy contact info
function copyContactInfo(customerName, customerPhone) {
    const contactText = `Name: ${customerName}\nPhone: ${customerPhone}\nBusiness: MANZAR COMPUTER`;
    
    // Copy to clipboard
    navigator.clipboard.writeText(contactText).then(() => {
        showNotification('Contact info copied! Paste in your phone contacts.', 'success');
        
        // Show instructions
        setTimeout(() => {
            const modal = document.createElement('div');
            modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
            modal.innerHTML = `
                <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
                    <h3 class="text-lg font-semibold mb-4 text-center">✅ Copied!</h3>
                    <div class="text-center mb-4">
                        <p class="text-gray-700 mb-2">Contact info copied to clipboard</p>
                        <div class="bg-blue-50 border border-blue-200 rounded p-3">
                            <p class="text-sm text-blue-800">📱 On your phone:<br>Open Contacts → New Contact → Paste → Save</p>
                        </div>
                    </div>
                    
                    <button onclick="this.closest('.fixed').remove(); sendBillNow('${customerName}', '${customerPhone}')" 
                            class="w-full px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        Send Bill Now
                    </button>
                </div>
            `;
            document.body.appendChild(modal);
            
            // Close modal when clicking outside
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        }, 1000);
    }).catch(() => {
        showNotification('Failed to copy. Try manual method.', 'error');
    });
}

// Send bill to saved contact
function sendBillToSavedContact(customerName, customerPhone, total, discount, paid, balance, paymentStatus) {
    // Format phone for WhatsApp
    let formattedPhone = customerPhone.replace(/[^0-9]/g, '');
    if (formattedPhone.startsWith('0') && formattedPhone.length === 11) {
        formattedPhone = '92' + formattedPhone.substring(1);
    }
    
    // Create message
    const message = `Hello ${customerName}! 🧾
    
Your invoice from MANZAR COMPUTER is ready:
📱 Invoice: #${currentSaleId}
💰 Total Amount: Rs.${total.toFixed(2)}
💳 Paid: Rs${paid.toFixed(2)}
📊 Status: ${paymentStatus}
${balance < 0 ? `⚠️ Balance: Rs${Math.abs(balance).toFixed(2)}` : '✅ Fully Paid'}

Thank you for your business! 😊
📍 MANZAR COMPUTER`;
    
    // Open WhatsApp with message
    const whatsappUrl = `https://wa.me/${formattedPhone}?text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank');
    
    showNotification('WhatsApp opened! Contact should now appear in your contacts.', 'success');
    
    // Close any open modals
    document.querySelectorAll('.fixed').forEach(modal => modal.remove());
}

// Share receipt image function
function shareReceiptImage() {
    if (!currentSaleId) {
        showNotification('No receipt to share', 'error');
        return;
    }
    
    // Show loading notification
    showNotification('Preparing receipt image...', 'info');
    
    // Use html2canvas to convert receipt to image
    const receiptElement = document.getElementById('receiptContent');
    
    // Import html2canvas library dynamically
    const script = document.createElement('script');
    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js';
    script.onload = function() {
        html2canvas(receiptElement, {
            backgroundColor: '#ffffff',
            scale: 2, // Higher quality
            logging: false
        }).then(canvas => {
            // Convert canvas to blob
            canvas.toBlob(function(blob) {
                // Create file object
                const file = new File([blob], 'receipt_${currentSaleId}.png', { type: 'image/png' });
                
                // Create WhatsApp Web API URL for image sharing
                const whatsappUrl = `https://web.whatsapp.com/send?text=Receipt%20from%20MANZAR%20COMPUTER&app_absent=0`;
                
                // Try to share using Web Share API first (for mobile)
                if (navigator.share && navigator.canShare && navigator.canShare({ files: [file] })) {
                    navigator.share({
                        title: `Receipt #${currentSaleId}`,
                        text: `Receipt from MANZAR COMPUTER - Invoice #${currentSaleId}`,
                        files: [file]
                    }).then(() => {
                        showNotification('Receipt shared successfully', 'success');
                    }).catch(() => {
                        // Fallback to WhatsApp Web
                        uploadAndShareImage(file, whatsappUrl);
                    });
                } else {
                    // Fallback: Upload image and share via WhatsApp Web
                    uploadAndShareImage(file, whatsappUrl);
                }
            }, 'image/png', 0.95);
        });
    };
    document.head.appendChild(script);
}

// Upload image to temporary service and share
function uploadAndShareImage(file, whatsappUrl) {
    // Create FormData for upload
    const formData = new FormData();
    formData.append('file', file);
    formData.append('receipt_id', currentSaleId);
    
    // Upload to a free image hosting service (you can replace with your own)
    fetch('https://tmpfiles.org/api/v1/upload', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data && data.data && data.data.url) {
            // Create WhatsApp message with image
            const message = ` *MANZAR COMPUTER*\n *Invoice: #${currentSaleId}\n * ${new Date().toLocaleDateString()}\n\n *Items Purchased*\n${cart.map(item => `• ${item.name} x${item.quantity} = Rs.${(item.unit_price * item.quantity).toFixed(2)}`).join('\n')}\n\n *Total: Rs.${(cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0) - (parseFloat(document.getElementById('discount').value) || 0)).toFixed(2)}*\n\n Thank you for shopping with us!\n\n *Receipt Image:* ${data.data.url}`;
            
            const encodedMessage = encodeURIComponent(message);
            const finalWhatsappUrl = `https://web.whatsapp.com/send?text=${encodedMessage}`;
            
            window.open(finalWhatsappUrl, '_blank');
            showNotification('Receipt image shared on WhatsApp', 'success');
        } else {
            // Fallback: Try to share as base64
            shareAsBase64(file);
        }
    })
    .catch(() => {
        // Final fallback: Share as base64
        shareAsBase64(file);
    });
}

// Share as base64 (direct method)
function shareAsBase64(file) {
    const reader = new FileReader();
    reader.onload = function() {
        const base64 = reader.result;
        const message = `🧾 *MANZAR COMPUTER*\n📋 Invoice: #${currentSaleId}\n📅 ${new Date().toLocaleDateString()}\n\n🛍 *Items Purchased*\n${cart.map(item => `• ${item.name} x${item.quantity} = Rs.${(item.unit_price * item.quantity).toFixed(2)}`).join('\n')}\n\n💰 *Total: Rs.${(cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0) - (parseFloat(document.getElementById('discount').value) || 0)).toFixed(2)}*\n\n🙏 Thank you for shopping with us!\n\n📎 *Receipt attached*`;
        
        const encodedMessage = encodeURIComponent(message);
        const whatsappUrl = `https://web.whatsapp.com/send?text=${encodedMessage}`;
        
        window.open(whatsappUrl, '_blank');
        showNotification('Receipt shared on WhatsApp (text format)', 'success');
    };
    reader.readAsDataURL(file);
}

// Fetch today's sales
function fetchTodaySales() {
    fetch('sale_clean.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=get_recent_sales&filter=all'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayRecentSales(data.sales);
        } else {
            console.error('Failed to fetch today\'s sales:', data.message);
        }
    })
    .catch(error => {
        console.error('Error fetching today\'s sales:', error);
    });
}

// Load recent sales (always show all since pending filter is removed)
function loadRecentSales(filter = 'all') {
    fetchTodaySales();
}

// Display recent sales
function displayRecentSales(sales) {
    const tbody = document.getElementById('recentSalesTable');
    
    if (sales.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-8 text-gray-400">No sales found</td></tr>';
        return;
    }
    
    tbody.innerHTML = sales.map(sale => `
        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
            <td class="py-3 text-slate-900">#${sale.id}</td>
            <td class="py-3 text-slate-900">${sale.customer_name || 'Walk-in'}</td>
            <td class="py-3 text-right text-slate-900">Rs.${parseFloat(sale.total_amount).toFixed(2)}</td>
            <td class="py-3 text-right text-slate-900">Rs.${parseFloat(sale.paid_amount).toFixed(2)}</td>
            <td class="py-3 text-right text-slate-900">Rs.${(parseFloat(sale.total_amount) - parseFloat(sale.paid_amount)).toFixed(2)}</td>
            <td class="py-3 text-center">
                <span class="px-2 py-1 rounded-full text-xs font-medium ${sale.payment_status === 'Paid' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'}">
                    ${sale.payment_status}
                </span>
            </td>
            <td class="py-3 text-slate-900">${sale.created_at}</td>
        </tr>
    `).join('');
}

// Show out of stock warning
function showOutOfStockWarning() {
    showNotification('This product is out of stock and cannot be added to cart', 'error');
}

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

// Simple Bill Generation - Direct and Working
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔧 Loading simple bill generation...');
    
    var generateBtn = document.getElementById('generateBillBtn');
    if (generateBtn) {
        generateBtn.addEventListener('click', function() {
            console.log('🧾 Bill button clicked!');
            
            // Get cart table
            var cartTable = document.getElementById('cartTable');
            if (!cartTable || cartTable.rows.length === 0) {
                alert('Cart is empty! Please add products first.');
                return;
            }
            
            // Collect cart items
            var cartItems = [];
            var totalAmount = 0;
            
            for (var i = 0; i < cartTable.rows.length; i++) {
                var row = cartTable.rows[i];
                var name = row.cells[0].textContent.trim();
                var code = row.cells[1].textContent.trim();
                var price = parseFloat(row.dataset.price);
                var quantity = parseInt(row.querySelector('input[type="number"]').value);
                var itemTotal = price * quantity;
                
                cartItems.push({
                    name: name,
                    code: code,
                    price: price,
                    quantity: quantity,
                    total: itemTotal
                });
                
                totalAmount += itemTotal;
            }
            
            // Get payment info
            var customerName = document.getElementById('customerSearch').value || 'Walk-in Customer';
            var netPayable = document.getElementById('netPayable').textContent;
            var paidAmount = document.getElementById('paidAmount').value;
            var balance = document.getElementById('balance').textContent;
            var paymentMethod = document.getElementById('paymentMethod').value;
            
            // Generate invoice number
            var invoiceNo = 'INV' + new Date().getFullYear() + 
                           String(new Date().getMonth() + 1).padStart(2, '0') + 
                           String(new Date().getDate()).padStart(2, '0') + 
                           String(new Date().getHours()).padStart(2, '0') + 
                           String(new Date().getMinutes()).padStart(2, '0');
            
            var saleId = 'SALE' + Date.now();
            
            console.log('🛒 Cart:', cartItems);
            console.log('💰 Payment:', {customerName, netPayable, paidAmount});
            
            // Generate bill HTML
            var billHTML = createBillHTML(saleId, invoiceNo, cartItems, {
                customerName: customerName,
                totalAmount: 'Rs.' + totalAmount.toFixed(2),
                netPayable: netPayable,
                paidAmount: paidAmount,
                balance: balance,
                paymentMethod: paymentMethod
            });
            
            // Open bill window
            var billWindow = window.open('', '_blank', 'width=800,height=600');
            if (billWindow) {
                billWindow.document.write(billHTML);
                billWindow.document.close();
                console.log('✅ Bill generated successfully!');
                alert('Bill generated successfully!');
            } else {
                alert('Please allow popups for this site.');
            }
        });
        
        console.log('✅ Bill generation loaded!');
    }
});

function createBillHTML(saleId, invoiceNo, cartItems, paymentInfo) {
    var html = '<!DOCTYPE html><html><head><title>Invoice ' + invoiceNo + '</title>';
    html += '<style>';
    html += 'body { font-family: Arial, sans-serif; padding: 20px; line-height: 1.4; }';
    html += '.bill-container { max-width: 800px; margin: 0 auto; border: 1px solid #ddd; padding: 20px; }';
    html += '.header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 15px; }';
    html += '.shop-name { font-size: 24px; font-weight: bold; margin: 10px 0; }';
    html += 'table { width: 100%; border-collapse: collapse; margin: 20px 0; }';
    html += 'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }';
    html += 'th { background: #f5f5f5; font-weight: bold; }';
    html += '.text-right { text-align: right; }';
    html += '.summary { margin-top: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #eee; }';
    html += '.summary-row { display: flex; justify-content: space-between; margin: 5px 0; }';
    html += '.footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }';
    html += '</style></head><body>';
    
    html += '<div class="bill-container">';
    html += '<div class="header">';
    html += '<div class="shop-name">Manzar Computer</div>';
    html += '<h3>Invoice #' + invoiceNo + '</h3>';
    html += '<p>Sale ID: #' + saleId + '</p>';
    html += '<p>Date: ' + new Date().toLocaleDateString() + '</p>';
    html += '<p>Customer: ' + paymentInfo.customerName + '</p>';
    html += '<p>Payment: ' + paymentInfo.paymentMethod.toUpperCase() + '</p>';
    html += '</div>';
    
    html += '<table>';
    html += '<tr><th>#</th><th>Item</th><th>Price</th><th>Qty</th><th>Total</th></tr>';
    
    for (var i = 0; i < cartItems.length; i++) {
        var item = cartItems[i];
        html += '<tr>';
        html += '<td>' + (i + 1) + '</td>';
        html += '<td>' + item.name + '</td>';
        html += '<td class="text-right">Rs.' + item.price.toFixed(2) + '</td>';
        html += '<td class="text-right">' + item.quantity + '</td>';
        html += '<td class="text-right">Rs.' + item.total.toFixed(2) + '</td>';
        html += '</tr>';
    }
    
    html += '</table>';
    
    html += '<div class="summary">';
    html += '<div class="summary-row"><span>Total Amount:</span><span>' + paymentInfo.totalAmount + '</span></div>';
    html += '<div class="summary-row"><span>Net Payable:</span><span>' + paymentInfo.netPayable + '</span></div>';
    html += '<div class="summary-row"><span>Paid Amount:</span><span>Rs.' + parseFloat(paymentInfo.paidAmount).toFixed(2) + '</span></div>';
    html += '<div class="summary-row"><span>Balance:</span><span>' + paymentInfo.balance + '</span></div>';
    html += '</div>';
    
    html += '<div class="footer">';
    html += '<p><strong>Thank you for your business!</strong></p>';
    html += '<p>Developed by: Devlyx Solution</p>';
    html += '<p>Contact: +92 339 5129192 | +92 334 5182049</p>';
    html += '</div>';
    
    html += '</div>';
    
    html += '<div style="text-align: center; margin: 20px;">';
    html += '<button onclick="window.print()" style="background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; margin: 5px;">🖨️ Print</button>';
    html += '<button onclick="window.close()" style="background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 4px; margin: 5px;">❌ Close</button>';
    html += '</div>';
    
    html += '</body></html>';
    
    return html;
}

console.log('🔧 Simple bill generation ready!');
</script>

<style>
/* Enhanced Print Styles - Responsive for All Paper Sizes */
@media print {
    body * {
        visibility: hidden;
    }
    
    #receiptModal, #receiptModal * {
        visibility: visible;
    }
    
    #receiptModal {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: white;
        display: flex !important;
        align-items: center;
        justify-content: center;
        padding: 20px;
        box-sizing: border-box;
    }
    
    .receipt-container {
        /* Remove fixed constraints for better scaling */
        width: auto !important;
        max-width: none !important;
        min-height: auto !important;
        
        /* Better print sizing */
        font-size: 12pt !important;
        line-height: 1.4 !important;
        
        /* Ensure borders print properly */
        border: 2px solid #000000 !important;
        
        /* Remove shadows for cleaner print */
        box-shadow: none !important;
        
        /* Proper margins for printing */
        margin: 0 auto !important;
        padding: 15mm !important;
        
        /* Page break handling */
        page-break-inside: avoid;
        page-break-after: auto;
    }
    
    /* A4 Paper (210mm × 297mm) - Default */
    @page {
        size: A4;
        margin: 15mm;
    }
    
    /* Letter Paper (8.5in × 11in) */
    @media print and (width: 8.5in) and (height: 11in) {
        @page {
            size: Letter;
            margin: 0.5in;
        }
        
        .receipt-container {
            max-width: 6in !important;
            font-size: 11pt !important;
        }
    }
    
    /* Thermal Printer (80mm width) */
    @media print and (max-width: 100mm) {
        .receipt-container {
            width: 80mm !important;
            max-width: 80mm !important;
            padding: 5mm !important;
            font-size: 10pt !important;
            line-height: 1.2 !important;
        }
    }
    
    /* Small receipt printers */
    @media print and (max-width: 72mm) {
        .receipt-container {
            width: 72mm !important;
            max-width: 72mm !important;
            padding: 3mm !important;
            font-size: 9pt !important;
        }
    }
    
    /* Force high quality printing */
    .receipt-container * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color-adjust: exact !important;
    }
    
    /* Hide modal buttons when printing */
    #receiptModal > div:not(.receipt-container) {
        display: none !important;
    }
}

/* Mobile responsive print preview */
@media screen and (max-width: 768px) {
    #receiptModal {
        padding: 10px;
    }
    
    /* Letter Paper (8.5in × 11in) */
    .print-letter {
        width: 7.5in !important;
        max-width: 7.5in !important;
        margin: 0.5in auto !important;
        padding: 0.5in !important;
        font-size: 11pt !important;
    }
    
    /* Legal Paper (8.5in × 14in) */
    .print-legal {
        width: 7.5in !important;
        max-width: 7.5in !important;
        margin: 0.5in auto !important;
        padding: 0.5in !important;
        font-size: 10pt !important;
    }
    
    /* Thermal Printer (80mm width) */
    .print-thermal {
        width: 80mm !important;
        max-width: 80mm !important;
        margin: 0 auto !important;
        padding: 5mm !important;
        font-size: 9pt !important;
        line-height: 1.2 !important;
    }
    
    /* Quality Settings */
    .quality-draft {
        color: #666666 !important;
        font-weight: normal !important;
    }
    
    .quality-normal {
        color: #000000 !important;
        font-weight: normal !important;
    }
    
    .quality-high {
        color: #000000 !important;
        font-weight: bold !important;
        text-shadow: 0.5px 0.5px 0.5px rgba(0,0,0,0.1) !important;
    }
    
    /* Page size rules */
    @page {
        size: A4;
        margin: 10mm;
    }
    
    .print-a3 {
        @page {
            size: A3;
            margin: 10mm;
        }
    }
    
    .print-a2 {
        @page {
            size: A2;
            margin: 10mm;
        }
    }
    
    .print-a1 {
        @page {
            size: A1;
            margin: 10mm;
        }
    }
    
    .print-tabloid {
        @page {
            size: Tabloid;
            margin: 10mm;
        }
    }
    
    .print-a5 {
        @page {
            size: A5;
            margin: 10mm;
        }
    }
    
    .print-letter {
        @page {
            size: Letter;
            margin: 0.5in;
        }
    }
    
    .print-legal {
        @page {
            size: Legal;
            margin: 0.5in;
        }
    }
    
    .print-thermal {
        @page {
            size: 80mm 200mm;
            margin: 5mm 0;
        }
    }
}
.print-auto {
    /* Auto mode - best for most printers */
    transform: scale(1);
    transform-origin: top center;
}

.print-preview {
    /* Preview mode - larger for screen viewing */
    transform: scale(1.2);
    transform-origin: top center;
    max-width: 500px !important;
    margin: 0 auto !important;
}

.print-thermal {
    /* Thermal printer mode - optimized for 80mm width */
    width: 80mm !important;
    max-width: 80mm !important;
    font-size: 10pt !important;
    padding: 5mm !important;
    line-height: 1.2 !important;
}

/* Additional print optimizations */
@media print {
    .print-auto {
        transform: scale(0.95);
        max-width: 100% !important;
    }
    
    .print-preview {
        transform: scale(0.85);
        max-width: 90% !important;
    }
    
    .print-thermal {
        transform: scale(1);
        width: 80mm !important;
        max-width: 80mm !important;
        margin: 0 auto !important;
    }
    
    /* Force high quality printing */
    .receipt-container {
        image-rendering: crisp-edges;
        text-rendering: geometricPrecision;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
    }
}

/* Mobile responsive */
@media (max-width: 1024px) {
    .lg\\:col-span-2 {
        grid-column: span 1;
    }
    
    aside {
        position: fixed;
        left: -100%;
        top: 0;
        height: 100vh;
        z-index: 40;
        transition: left 0.3s ease;
    }
    
    aside.show {
        left: 0;
    }
}

/* Glass card enhancement */
.glass-card {
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 
        0 0 20px rgba(6, 182, 212, 0.2),
        0 8px 32px rgba(0, 0, 0, 0.4);
}

/* Neon glow effect */
.neon-glow {
    box-shadow: 0 0 20px rgba(139, 92, 246, 0.3);
}

/* QR scanner animation */
.qr-scanner {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}

/* Clock container styling */
.clock-container {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 8px 16px;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(6, 182, 212, 0.3);
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
}

.clock-time {
    font-family: 'JetBrains Mono', 'Courier New', monospace;
    font-size: 0.9rem;
    font-weight: 600;
    color: #FFFFFF;
    letter-spacing: 1px;
}

/* Theme toggle styling */
.theme-toggle {
    display: flex;
    align-items: center;
    padding: 8px 12px;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.theme-toggle:hover {
    background: rgba(6, 182, 212, 0.2);
    border-color: rgba(6, 182, 212, 0.5);
    box-shadow: 0 0 15px rgba(6, 182, 212, 0.4);
    transform: translateY(-2px);
}
</style>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
