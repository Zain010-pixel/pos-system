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
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
