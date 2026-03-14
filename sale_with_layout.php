<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

// Database connection
try {
    $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'];
        
        switch ($action) {
            case 'search_product':
                $search = $_POST['search'] ?? '';
                if (empty($search)) {
                    $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock FROM products ORDER BY id DESC LIMIT 10");
                    $stmt->execute();
                } else {
                    $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock FROM products WHERE (name LIKE ? OR product_code LIKE ?) ORDER BY name ASC LIMIT 20");
                    $searchParam = "%$search%";
                    $stmt->execute([$searchParam, $searchParam]);
                }
                $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'products' => $products]);
                break;
                
            case 'add_customer':
                $name = trim($_POST['name']);
                $phone = trim($_POST['phone']);
                $address = trim($_POST['address']);
                
                if (empty($name) || empty($phone)) {
                    echo json_encode(['success' => false, 'message' => 'Name and phone are required']);
                    break;
                }
                
                $stmt = $conn->prepare("INSERT INTO customers (name, phone, address) VALUES (?, ?, ?)");
                if ($stmt->execute([$name, $phone, $address])) {
                    $customer_id = $conn->lastInsertId();
                    echo json_encode(['success' => true, 'customer_id' => $customer_id, 'name' => $name, 'phone' => $phone]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to add customer']);
                }
                break;
                
            case 'get_customers':
                $search = $_POST['search'] ?? '';
                if (empty($search)) {
                    $stmt = $conn->prepare("SELECT id, name, phone FROM customers ORDER BY id DESC LIMIT 10");
                    $stmt->execute();
                } else {
                    $stmt = $conn->prepare("SELECT id, name, phone FROM customers WHERE name LIKE ? OR phone LIKE ? ORDER BY name ASC LIMIT 10");
                    $searchParam = "%$search%";
                    $stmt->execute([$searchParam, $searchParam]);
                }
                $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['success' => true, 'customers' => $customers]);
                break;
                
            case 'complete_sale':
                $saleData = json_decode($_POST['sale_data'] ?? '{}', true);
                if (empty($saleData)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid sale data']);
                    break;
                }
                
                $conn->beginTransaction();
                
                // Insert sale
                $stmt = $conn->prepare("INSERT INTO sales (customer_id, total_amount, paid_amount, payment_status, created_at) VALUES (?, ?, ?, ?, NOW())");
                $paymentStatus = (floatval($saleData['paid_amount']) >= floatval($saleData['net_payable'])) ? 'Paid' : 'Pending';
                $stmt->execute([
                    $saleData['customer_id'],
                    $saleData['net_payable'],
                    $saleData['paid_amount'],
                    $paymentStatus
                ]);
                $sale_id = $conn->lastInsertId();
                
                // Insert sale items
                foreach ($saleData['items'] as $item) {
                    $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $sale_id,
                        $item['product_id'],
                        $item['quantity'],
                        $item['price'],
                        $item['total']
                    ]);
                    
                    // Update product stock
                    $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }
                
                $conn->commit();
                $invoice_no = 'INV' . date('YmdHis') . $sale_id;
                echo json_encode(['success' => true, 'sale_id' => $sale_id, 'invoice_no' => $invoice_no, 'message' => 'Sale completed successfully']);
                break;
                
            case 'get_recent_sales':
                $date = date('Y-m-d');
                $stmt = $conn->prepare("SELECT s.*, c.name as customer_name FROM sales s LEFT JOIN customers c ON s.customer_id = c.id WHERE DATE(s.created_at) = ? ORDER BY s.created_at DESC LIMIT 20");
                $stmt->execute([$date]);
                $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($sales as &$sale) {
                    $sale['created_at'] = date('h:i A', strtotime($sale['created_at']));
                }
                
                echo json_encode(['success' => true, 'sales' => $sales]);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Unknown action']);
        }
    } catch (Exception $e) {
        if (isset($conn) && $conn->inTransaction()) {
            $conn->rollback();
        }
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    exit;
}

// Get recent sales for display
$recent_sales = [];
try {
    $stmt = $conn->prepare("SELECT s.*, c.name as customer_name FROM sales s LEFT JOIN customers c ON s.customer_id = c.id WHERE DATE(s.created_at) = CURDATE() ORDER BY s.created_at DESC LIMIT 10");
    $stmt->execute();
    $recent_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Handle error silently
}

$title = 'Sale';
$pageTitle = 'Sale - Manzar POS';
ob_start();
?>
<!-- Sale Page Content -->
<div class="aurora-bg min-h-screen">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="glass-card rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-primary mb-4 flex items-center">
                    <i class="fas fa-search mr-2"></i>Search Products
                </h3>
                <input type="text" id="productSearch" class="w-full px-4 py-3 bg-slate-800/50 border border-cyan-500/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 text-white placeholder-gray-400" placeholder="Type to search products..." />
                <div id="searchResults" class="max-h-96 overflow-y-auto mt-4"></div>
            </div>

            <div class="glass-card rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-primary flex items-center">
                        <i class="fas fa-shopping-cart mr-2"></i>Shopping Cart
                    </h3>
                    <span id="cartCount" class="px-3 py-1 bg-cyan-500/20 text-cyan-400 rounded-full text-sm font-medium">0</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-cyan-500/30">
                                <th class="text-left py-2 text-primary font-semibold">Product</th>
                                <th class="text-right py-2 text-primary font-semibold">Price</th>
                                <th class="text-center py-2 text-primary font-semibold">Qty</th>
                                <th class="text-right py-2 text-primary font-semibold">Total</th>
                                <th class="text-center py-2 text-primary font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody id="cartTable"></tbody>
                    </table>
                    <div id="emptyCart" class="text-center py-8 text-gray-400">
                        <p class="font-medium">Cart is empty</p>
                        <p class="text-sm mt-1">Search and add products to get started</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="glass-card rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-primary mb-4 flex items-center">
                    <i class="fas fa-users mr-2"></i>Customer Information
                </h3>
                <input type="hidden" id="selectedCustomerId" value="">
                <div class="space-y-4">
                    <div class="relative">
                        <input type="text" id="customerSearch" placeholder="Search customer (optional)..." class="w-full px-4 py-3 bg-slate-800/50 border border-cyan-500/30 rounded-lg pl-10 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-white placeholder-gray-400">
                        <i class="fas fa-users absolute left-3 top-3.5 text-gray-400"></i>
                    </div>
                    <div id="customerResults" class="absolute z-10 w-full bg-slate-800 border border-cyan-500/30 rounded-lg shadow-lg max-h-48 overflow-y-auto hidden"></div>
                    <button onclick="openCustomerModal()" class="w-full py-2 bg-gradient-to-r from-cyan-500 to-blue-500 hover:from-cyan-600 hover:to-blue-600 text-white rounded-lg transition font-medium flex items-center justify-center">
                        <i class="fas fa-plus mr-2"></i>Add New Customer
                    </button>
                </div>
            </div>

            <div class="glass-card rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-semibold text-primary mb-4 flex items-center">
                    <i class="fas fa-credit-card mr-2"></i>Payment & Generate Bill
                </h3>
                <div class="space-y-4">
                    <div class="bg-gradient-to-r from-cyan-500/10 to-blue-500/10 rounded-lg p-4 border border-cyan-500/30">
                        <div class="space-y-2">
                            <div class="flex justify-between"><span class="text-gray-300">Total Amount:</span><span class="font-bold text-cyan-400" id="totalAmount">Rs.0.00</span></div>
                            <div class="flex items-center justify-between"><span class="text-gray-300">Discount:</span><input type="number" id="discount" placeholder="0.00" min="0" step="0.01" class="w-20 px-2 py-1 bg-slate-800/50 border border-cyan-500/30 rounded text-right focus:outline-none focus:ring-2 focus:ring-cyan-500 text-white"></div>
                            <div class="flex justify-between"><span class="text-primary font-semibold">Net Payable:</span><span class="font-bold text-green-400" id="netPayable">Rs.0.00</span></div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-primary mb-2">Payment Method:</label>
                        <select id="paymentMethod" class="w-full px-4 py-3 bg-slate-800/50 border border-cyan-500/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 text-white">
                            <option value="cash">💵 Cash</option>
                            <option value="card">💳 Card</option>
                            <option value="upi">📱 UPI</option>
                            <option value="bank">🏦 Bank Transfer</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-primary mb-2">Amount Paid:</label>
                        <div class="flex space-x-2">
                            <input type="number" id="paidAmount" placeholder="0.00" min="0" step="0.01" class="flex-1 px-4 py-3 bg-slate-800/50 border border-cyan-500/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 text-white">
                            <button onclick="setNetPayableAmount()" class="px-4 py-3 bg-green-500/20 text-green-400 rounded-lg hover:bg-green-500/30 transition font-medium">Full Amount</button>
                        </div>
                    </div>
                    <div class="bg-slate-800/50 rounded-lg p-3 border border-cyan-500/30">
                        <div class="flex justify-between items-center"><span class="text-gray-300">Balance:</span><span class="font-bold text-primary" id="balance">Rs.0.00</span></div>
                        <div id="paymentStatus" class="hidden mt-2"><span class="px-3 py-1 rounded-full text-sm font-medium"></span></div>
                    </div>
                    <button id="generateBillBtn" class="w-full py-3 bg-gradient-to-r from-green-500 to-emerald-500 hover:from-green-600 hover:to-emerald-600 text-white rounded-lg transition font-bold flex items-center justify-center">
                        <i class="fas fa-file-invoice mr-2"></i>Generate Bill & Complete Sale
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-8 glass-card rounded-xl shadow-lg p-6">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-semibold text-primary flex items-center">
                <i class="fas fa-chart-line mr-2"></i>Today's Recent Sales
            </h2>
            <button onclick="loadRecentSales()" class="px-4 py-2 bg-gradient-to-r from-cyan-500 to-blue-500 text-white rounded-lg hover:from-cyan-600 hover:to-blue-600 transition font-medium flex items-center">
                <i class="fas fa-sync-alt mr-2"></i>Refresh
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-cyan-500/30">
                        <th class="text-left py-2 text-primary font-semibold">Invoice #</th>
                        <th class="text-left py-2 text-primary font-semibold">Customer</th>
                        <th class="text-right py-2 text-primary font-semibold">Total</th>
                        <th class="text-right py-2 text-primary font-semibold">Paid</th>
                        <th class="text-right py-2 text-primary font-semibold">Balance</th>
                        <th class="text-center py-2 text-primary font-semibold">Status</th>
                        <th class="text-left py-2 text-primary font-semibold">Time</th>
                    </tr>
                </thead>
                <tbody id="recentSalesTable">
                    <?php if (empty($recent_sales)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-8 text-gray-400">No sales found today</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($recent_sales as $sale): ?>
                        <tr class="border-b border-cyan-500/20 hover:bg-cyan-500/10 transition">
                            <td class="py-2 text-primary"><?php echo $sale['id']; ?></td>
                            <td class="py-2 text-primary"><?php echo $sale['customer_name'] ?? 'Walk-in'; ?></td>
                            <td class="py-2 text-right text-primary">Rs.<?php echo number_format($sale['total_amount'], 2); ?></td>
                            <td class="py-2 text-right text-primary">Rs.<?php echo number_format($sale['paid_amount'], 2); ?></td>
                            <td class="py-2 text-right text-primary">Rs.<?php echo number_format($sale['total_amount'] - $sale['paid_amount'], 2); ?></td>
                            <td class="py-2 text-center">
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo $sale['payment_status'] === 'Paid' ? 'bg-green-500/20 text-green-400' : 'bg-red-500/20 text-red-400'; ?>">
                                    <?php echo $sale['payment_status']; ?>
                                </span>
                            </td>
                            <td class="py-2 text-primary"><?php echo date('h:i A', strtotime($sale['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Customer Modal -->
<div id="customerModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden z-50 flex items-center justify-center">
    <div class="glass-card rounded-xl shadow-2xl p-6 w-full max-w-md border border-cyan-500/30">
        <h3 class="text-xl font-semibold text-primary mb-4 flex items-center">
            <i class="fas fa-user-plus mr-2"></i>Add New Customer
        </h3>
        <form id="customerForm" class="space-y-4">
            <div><label class="block text-sm font-medium text-primary mb-2">Name *</label><input type="text" name="name" required class="w-full px-4 py-3 bg-slate-800/50 border border-cyan-500/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 text-white"></div>
            <div><label class="block text-sm font-medium text-primary mb-2">Phone *</label><input type="tel" name="phone" required class="w-full px-4 py-3 bg-slate-800/50 border border-cyan-500/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 text-white"></div>
            <div><label class="block text-sm font-medium text-primary mb-2">Address</label><textarea name="address" rows="3" class="w-full px-4 py-3 bg-slate-800/50 border border-cyan-500/30 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 text-white"></textarea></div>
            <div class="flex space-x-3">
                <button type="submit" class="flex-1 py-3 bg-gradient-to-r from-cyan-500 to-blue-500 hover:from-cyan-600 hover:to-blue-600 text-white rounded-lg transition font-medium">
                    <i class="fas fa-save mr-2"></i>Save Customer
                </button>
                <button type="button" onclick="closeCustomerModal()" class="flex-1 py-3 bg-slate-600 hover:bg-slate-700 text-white rounded-lg transition font-medium">
                    <i class="fas fa-times mr-2"></i>Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Global variables
var cart = [];
var selectedCustomer = null;

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Setup event listeners
    setupEventListeners();
    
    // Initialize displays
    updateCartDisplay();
    performSearch('');
    loadRecentSales();
});

function setupEventListeners() {
    // Product search
    var productSearch = document.getElementById('productSearch');
    if (productSearch) {
        productSearch.addEventListener('input', function() {
            performSearch(this.value.trim());
        });
    }
    
    // Customer search
    var customerSearch = document.getElementById('customerSearch');
    if (customerSearch) {
        customerSearch.addEventListener('input', function() {
            performCustomerSearch(this.value.trim());
        });
    }
    
    // Customer form
    var customerForm = document.getElementById('customerForm');
    if (customerForm) {
        customerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            addCustomer();
        });
    }
    
    // Generate bill button
    var generateBillBtn = document.getElementById('generateBillBtn');
    if (generateBillBtn) {
        generateBillBtn.addEventListener('click', finalizeSale);
    }
    
    // Payment inputs
    var discountInput = document.getElementById('discount');
    var paidAmountInput = document.getElementById('paidAmount');
    if (discountInput) discountInput.addEventListener('input', triggerPaymentUpdate);
    if (paidAmountInput) paidAmountInput.addEventListener('input', triggerPaymentUpdate);
    
    // Click outside to close dropdowns
    document.addEventListener('click', function(e) {
        var productSearch = document.getElementById('productSearch');
        var productResults = document.getElementById('searchResults');
        var customerSearch = document.getElementById('customerSearch');
        var customerResults = document.getElementById('customerResults');
        
        if (productSearch && productResults && !productSearch.contains(e.target) && !productResults.contains(e.target)) {
            productResults.style.display = 'none';
        }
        if (customerSearch && customerResults && !customerSearch.contains(e.target) && !customerResults.contains(e.target)) {
            customerResults.style.display = 'none';
        }
    });
}

function performSearch(query) {
    var resultsDiv = document.getElementById('searchResults');
    if (!resultsDiv) return;
    
    resultsDiv.innerHTML = '<div class="p-4 text-center text-gray-400">🔍 Searching...</div>';
    
    var formData = new FormData();
    formData.append('action', 'search_product');
    formData.append('search', query);
    
    fetch('sale_with_layout.php', { 
        method: 'POST', 
        body: formData 
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
        displaySearchResults(data);
    })
    .catch(function(error) {
        console.error('Search error:', error);
        resultsDiv.innerHTML = '<div class="p-4 text-red-400">❌ Search failed</div>';
    });
}

function displaySearchResults(data) {
    var resultsDiv = document.getElementById('searchResults');
    if (!resultsDiv) return;
    
    resultsDiv.innerHTML = '';
    
    if (!data.success) {
        resultsDiv.innerHTML = '<div class="p-4 text-red-400">❌ ' + (data.message || 'Search failed') + '</div>';
        return;
    }
    
    if (!data.products || data.products.length === 0) {
        resultsDiv.innerHTML = '<div class="p-8 text-center text-gray-400">📦 No products found</div>';
        return;
    }
    
    data.products.forEach(function(product) {
        var canAdd = product.stock > 0;
        var productDiv = document.createElement('div');
        productDiv.className = 'p-4 mb-2 border rounded-lg cursor-pointer transition-all ' + (canAdd ? 'bg-green-500/10 hover:bg-green-500/20 border-green-500/30' : 'bg-red-500/10 border-red-500/30 opacity-60');
        
        productDiv.innerHTML = 
            '<div class="flex justify-between items-center">' +
                '<div class="flex-1">' +
                    '<div class="font-semibold text-primary">' + product.name + '</div>' +
                    '<div class="text-sm text-gray-400">Code: ' + product.product_code + '</div>' +
                    '<div class="text-sm ' + (canAdd ? 'text-green-400' : 'text-red-400') + '">Stock: ' + product.stock + ' ' + (canAdd ? '✅' : '❌') + '</div>' +
                '</div>' +
                '<div class="text-right">' +
                    '<div class="font-bold text-primary">Rs.' + parseFloat(product.sale_price).toFixed(2) + '</div>' +
                    '<div class="text-sm ' + (canAdd ? 'text-green-400' : 'text-red-400') + '">' + (canAdd ? 'Click to add' : 'Out of stock') + '</div>' +
                '</div>' +
            '</div>';
        
        if (canAdd) {
            productDiv.onclick = function() { addToCart(product); };
        }
        
        resultsDiv.appendChild(productDiv);
    });
    
    resultsDiv.style.display = 'block';
}

function addToCart(product) {
    var existingItem = cart.find(function(item) { return item.product_id == product.id; });
    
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
    
    // Update displays
    updateCartDisplay();
    triggerPaymentUpdate();
}

function updateCartDisplay() {
    var tbody = document.getElementById('cartTable');
    var emptyCart = document.getElementById('emptyCart');
    var cartCount = document.getElementById('cartCount');
    
    if (!tbody || !emptyCart || !cartCount) return;
    
    if (cart.length === 0) {
        tbody.innerHTML = '';
        emptyCart.style.display = 'block';
        cartCount.textContent = '0';
        return;
    }
    
    emptyCart.style.display = 'none';
    cartCount.textContent = cart.length;
    
    var cartHTML = '';
    for (var i = 0; i < cart.length; i++) {
        var item = cart[i];
        var subtotal = item.unit_price * item.quantity;
        cartHTML += 
            '<tr class="border-b border-cyan-500/20">' +
                '<td class="py-2">' +
                    '<div class="font-medium text-primary">' + item.name + '</div>' +
                    '<div class="text-xs text-gray-400">' + item.code + '</div>' +
                '</td>' +
                '<td class="py-2 text-right text-primary">Rs.' + item.unit_price.toFixed(2) + '</td>' +
                '<td class="py-2 text-center">' +
                    '<div class="flex items-center justify-center space-x-1">' +
                        '<button onclick="updateQuantity(' + i + ', ' + (item.quantity - 1) + ')" class="p-1 bg-slate-600 hover:bg-slate-700 rounded text-white" ' + (item.quantity <= 1 ? 'disabled' : '') + '>' +
                            '<i class="fas fa-minus text-xs"></i>' +
                        '</button>' +
                        '<span class="w-8 text-center text-primary">' + item.quantity + '</span>' +
                        '<button onclick="updateQuantity(' + i + ', ' + (item.quantity + 1) + ')" class="p-1 bg-slate-600 hover:bg-slate-700 rounded text-white" ' + (item.quantity >= item.available_stock ? 'disabled' : '') + '>' +
                            '<i class="fas fa-plus text-xs"></i>' +
                        '</button>' +
                    '</div>' +
                '</td>' +
                '<td class="py-2 text-right font-semibold text-primary">Rs.' + subtotal.toFixed(2) + '</td>' +
                '<td class="py-2 text-center">' +
                    '<button onclick="removeFromCart(' + i + ')" class="p-1 bg-red-500/20 hover:bg-red-500/30 text-red-400 rounded">' +
                        '<i class="fas fa-trash text-sm"></i>' +
                    '</button>' +
                '</td>' +
            '</tr>';
    }
    tbody.innerHTML = cartHTML;
}

function updateQuantity(index, newQuantity) {
    if (newQuantity <= 0 || newQuantity > cart[index].available_stock) {
        showNotification('Invalid quantity', 'error');
        return;
    }
    
    cart[index].quantity = newQuantity;
    updateCartDisplay();
    triggerPaymentUpdate();
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
    triggerPaymentUpdate();
}

function triggerPaymentUpdate() {
    var subtotal = cart.reduce(function(sum, item) { return sum + (item.unit_price * item.quantity); }, 0);
    var discount = parseFloat(document.getElementById('discount').value) || 0;
    var total = Math.max(0, subtotal - discount);
    var paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    var balance = paidAmount - total;
    
    // Update display
    var totalAmountEl = document.getElementById('totalAmount');
    var netPayableEl = document.getElementById('netPayable');
    var balanceEl = document.getElementById('balance');
    
    if (totalAmountEl) totalAmountEl.textContent = 'Rs.' + subtotal.toFixed(2);
    if (netPayableEl) netPayableEl.textContent = 'Rs.' + total.toFixed(2);
    if (balanceEl) {
        balanceEl.textContent = 'Rs.' + balance.toFixed(2);
        balanceEl.style.color = balance >= 0 ? '#10b981' : '#ef4444';
    }
    
    // Update payment status
    var paymentStatus = document.getElementById('paymentStatus');
    if (paymentStatus && cart.length > 0) {
        paymentStatus.classList.remove('hidden');
        var statusSpan = paymentStatus.querySelector('span');
        
        if (balance >= 0) {
            statusSpan.textContent = '✅ Paid';
            statusSpan.className = 'px-3 py-1 rounded-full text-sm font-medium bg-green-500/20 text-green-400';
        } else {
            statusSpan.textContent = '⚠️ Pending';
            statusSpan.className = 'px-3 py-1 rounded-full text-sm font-medium bg-red-500/20 text-red-400';
        }
    } else if (paymentStatus) {
        paymentStatus.classList.add('hidden');
    }
}

function setNetPayableAmount() {
    var netPayableText = document.getElementById('netPayable').textContent;
    var netPayable = parseFloat(netPayableText.replace('Rs.', ''));
    var paidAmountInput = document.getElementById('paidAmount');
    
    if (paidAmountInput) {
        paidAmountInput.value = netPayable.toFixed(2);
        triggerPaymentUpdate();
    }
}

function performCustomerSearch(query) {
    var resultsContainer = document.getElementById('customerResults');
    if (!resultsContainer || query.length < 2) {
        if (resultsContainer) resultsContainer.style.display = 'none';
        return;
    }
    
    resultsContainer.innerHTML = '<div class="p-3 text-center text-gray-400">Searching...</div>';
    resultsContainer.style.display = 'block';
    
    var formData = new FormData();
    formData.append('action', 'get_customers');
    formData.append('search', query);
    
    fetch('sale_with_layout.php', { 
        method: 'POST', 
        body: formData 
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
        displayCustomerResults(data);
    })
    .catch(function(error) {
        console.error('Customer search error:', error);
        resultsContainer.innerHTML = '<div class="p-3 text-red-400">Search error</div>';
    });
}

function displayCustomerResults(data) {
    var container = document.getElementById('customerResults');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (!data.success || !data.customers || data.customers.length === 0) {
        container.innerHTML = '<div class="p-3 text-center text-gray-400">No customers found</div>';
        return;
    }
    
    data.customers.forEach(function(customer) {
        var customerDiv = document.createElement('div');
        customerDiv.className = 'p-3 hover:bg-cyan-500/10 cursor-pointer border-b border-cyan-500/20';
        customerDiv.innerHTML = 
            '<div class="flex justify-between items-center">' +
                '<div>' +
                    '<div class="font-medium text-primary">' + customer.name + '</div>' +
                    '<div class="text-sm text-gray-400">' + customer.phone + '</div>' +
                '</div>' +
            '</div>';
        customerDiv.onclick = function() { selectCustomer(customer.id, customer.name, customer.phone); };
        container.appendChild(customerDiv);
    });
}

function selectCustomer(id, name, phone) {
    selectedCustomer = { id: id, name: name, phone: phone };
    document.getElementById('customerResults').style.display = 'none';
    document.getElementById('customerSearch').value = name;
    document.getElementById('selectedCustomerId').value = id;
    showNotification('Customer selected: ' + name, 'success');
}

function openCustomerModal() {
    document.getElementById('customerModal').classList.remove('hidden');
}

function closeCustomerModal() {
    document.getElementById('customerModal').classList.add('hidden');
    document.getElementById('customerForm').reset();
}

function addCustomer() {
    var formData = new FormData(document.getElementById('customerForm'));
    formData.append('action', 'add_customer');
    
    fetch('sale_with_layout.php', { 
        method: 'POST', 
        body: formData 
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
        if (data.success) {
            selectCustomer(data.customer_id, data.name, data.phone);
            closeCustomerModal();
            showNotification('Customer added successfully', 'success');
        } else {
            showNotification(data.message, 'error');
        }
    })
    .catch(function(error) {
        console.error('Error adding customer:', error);
        showNotification('Error adding customer', 'error');
    });
}

function finalizeSale() {
    if (cart.length === 0) {
        showNotification('Cart is empty', 'error');
        return;
    }
    
    var total = cart.reduce(function(sum, item) { return sum + (item.unit_price * item.quantity); }, 0);
    var discount = parseFloat(document.getElementById('discount').value) || 0;
    var paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    
    if (paid < 0) {
        showNotification('Invalid payment amount', 'error');
        return;
    }
    
    var saleData = {
        customer_id: selectedCustomer ? selectedCustomer.id : null,
        net_payable: total - discount,
        paid_amount: paid,
        items: cart.map(function(item) {
            return {
                product_id: item.product_id,
                quantity: item.quantity,
                price: item.unit_price,
                total: item.unit_price * item.quantity
            };
        })
    };
    
    var formData = new FormData();
    formData.append('action', 'complete_sale');
    formData.append('sale_data', JSON.stringify(saleData));
    
    fetch('sale_with_layout.php', { 
        method: 'POST', 
        body: formData 
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
        if (data.success) {
            showNotification('✅ Sale completed! Invoice #' + data.sale_id, 'success');
            generateBill(data.sale_id, data.invoice_no);
            resetAfterSale();
            loadRecentSales();
        } else {
            showNotification('❌ ' + data.message, 'error');
        }
    })
    .catch(function(error) {
        console.error('Sale error:', error);
        showNotification('Network error occurred', 'error');
    });
}

function generateBill(saleId, invoiceNo) {
    var total = cart.reduce(function(sum, item) { return sum + (item.unit_price * item.quantity); }, 0);
    var discount = parseFloat(document.getElementById('discount').value) || 0;
    var paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    var balance = paid - (total - discount);
    
    var billHTML = 
        '<!DOCTYPE html>' +
        '<html>' +
        '<head>' +
            '<title>Invoice ' + invoiceNo + '</title>' +
            '<style>' +
                'body { font-family: Arial, sans-serif; padding: 20px; line-height: 1.4; background: #f8fafc; }' +
                '.bill-container { max-width: 800px; margin: 0 auto; border: 1px solid #ddd; padding: 20px; background: white; }' +
                '.header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 15px; }' +
                '.logo { max-width: 120px; margin-bottom: 10px; }' +
                '.shop-name { font-size: 24px; font-weight: bold; margin: 10px 0; color: #1e293b; }' +
                'table { width: 100%; border-collapse: collapse; margin: 20px 0; }' +
                'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }' +
                'th { background: #f5f5f5; font-weight: bold; color: #1e293b; }' +
                '.text-right { text-align: right; }' +
                '.summary { margin-top: 20px; padding: 15px; background: #f9f9f9; border: 1px solid #eee; }' +
                '.summary-row { display: flex; justify-content: space-between; margin: 5px 0; }' +
                '.footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }' +
                '.action-buttons { text-align: center; margin: 20px; }' +
                '.btn { padding: 10px 20px; border: none; border-radius: 4px; margin: 5px; cursor: pointer; font-weight: bold; }' +
                '.btn-print { background: #007bff; color: white; }' +
                '.btn-close { background: #6c757d; color: white; }' +
                '.btn-whatsapp { background: #25D366; color: white; }' +
            '</style>' +
        '</head>' +
        '<body>' +
            '<div class="bill-container">' +
                '<div class="header">' +
                    '<img src="logo-01.png" alt="Manzar Computer Logo" class="logo">' +
                    '<div class="shop-name">Manzar Computer</div>' +
                    '<h3>Invoice #' + invoiceNo + '</h3>' +
                    '<p>Sale ID: #' + saleId + '</p>' +
                    '<p>Date: ' + new Date().toLocaleDateString() + '</p>' +
                    '<p>Customer: ' + (selectedCustomer ? selectedCustomer.name : 'Walk-in Customer') + '</p>' +
                '</div>' +
                '<table>' +
                    '<tr>' +
                        '<th>#</th>' +
                        '<th>Item</th>' +
                        '<th>Price</th>' +
                        '<th>Qty</th>' +
                        '<th>Total</th>' +
                    '</tr>';
    
    for (var i = 0; i < cart.length; i++) {
        var item = cart[i];
        billHTML += 
            '<tr>' +
                '<td>' + (i + 1) + '</td>' +
                '<td>' + item.name + '</td>' +
                '<td class="text-right">Rs.' + item.unit_price.toFixed(2) + '</td>' +
                '<td class="text-right">' + item.quantity + '</td>' +
                '<td class="text-right">Rs.' + (item.unit_price * item.quantity).toFixed(2) + '</td>' +
            '</tr>';
    }
    
    billHTML += 
                '</table>' +
                '<div class="summary">' +
                    '<div class="summary-row"><span>Total Amount:</span><span>Rs.' + total.toFixed(2) + '</span></div>' +
                    '<div class="summary-row"><span>Discount:</span><span>Rs.' + discount.toFixed(2) + '</span></div>' +
                    '<div class="summary-row"><span>Net Payable:</span><span>Rs.' + (total - discount).toFixed(2) + '</span></div>' +
                    '<div class="summary-row"><span>Paid Amount:</span><span>Rs.' + paid.toFixed(2) + '</span></div>' +
                    '<div class="summary-row"><span>Balance:</span><span>Rs.' + balance.toFixed(2) + '</span></div>' +
                '</div>' +
                '<div class="footer">' +
                    '<p><strong>Thank you for your business!</strong></p>' +
                    '<p>Developed by: Devlyx Solution</p>' +
                '</div>' +
            '</div>' +
            '<div class="action-buttons">' +
                '<button onclick="window.print()" class="btn btn-print">🖨️ Print</button>' +
                '<button onclick="shareViaWhatsApp(\'' + invoiceNo + '\', ' + saleId + ')" class="btn btn-whatsapp">📱 Share via WhatsApp</button>' +
                '<button onclick="window.close()" class="btn btn-close">❌ Close</button>' +
            '</div>' +
        '</body>' +
        '</html>';
    
    var billWindow = window.open('', '_blank', 'width=800,height=600');
    if (billWindow) {
        billWindow.document.write(billHTML);
        billWindow.document.close();
    } else {
        showNotification('Please allow popups for this site', 'error');
    }
}

function shareViaWhatsApp(invoiceNo, saleId) {
    var total = cart.reduce(function(sum, item) { return sum + (item.unit_price * item.quantity); }, 0);
    var discount = parseFloat(document.getElementById('discount').value) || 0;
    var paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    var balance = paid - (total - discount);
    
    // Create bill text for WhatsApp
    var billText = '🧾 *INVOICE #' + invoiceNo + '*\n\n';
    billText += '🏪 *Manzar Computer*\n';
    billText += '📅 Date: ' + new Date().toLocaleDateString() + '\n';
    billText += '👤 Customer: ' + (selectedCustomer ? selectedCustomer.name : 'Walk-in Customer') + '\n';
    if (selectedCustomer && selectedCustomer.phone) {
        billText += '📞 Phone: ' + selectedCustomer.phone + '\n';
    }
    billText += '\n📋 *Items:*\n';
    
    for (var i = 0; i < cart.length; i++) {
        var item = cart[i];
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
    
    billText += '\n🙏 *Thank you for your business!*\n';
    billText += '🌐 Developed by: Devlyx Solution';
    
    // Create WhatsApp URL
    var whatsappUrl = 'https://wa.me/?text=' + encodeURIComponent(billText);
    
    // Check if customer has phone number for direct message
    if (selectedCustomer && selectedCustomer.phone) {
        // Clean phone number (remove non-digits, add country code if needed)
        var cleanPhone = selectedCustomer.phone.replace(/\D/g, '');
        if (cleanPhone.length === 10 && !cleanPhone.startsWith('92')) {
            cleanPhone = '92' + cleanPhone; // Add Pakistan country code
        }
        whatsappUrl = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent(billText);
    }
    
    // Open WhatsApp
    window.open(whatsappUrl, '_blank');
    
    showNotification('📱 Opening WhatsApp to share bill...', 'success');
}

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

function loadRecentSales() {
    var formData = new FormData();
    formData.append('action', 'get_recent_sales');
    
    fetch('sale_with_layout.php', { 
        method: 'POST', 
        body: formData 
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
        if (data.success) {
            displayRecentSales(data.sales);
        }
    })
    .catch(function(error) {
        console.error('Error loading recent sales:', error);
    });
}

function displayRecentSales(sales) {
    var tbody = document.getElementById('recentSalesTable');
    if (!tbody) return;
    
    if (sales.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-8 text-gray-400">No sales found</td></tr>';
        return;
    }
    
    var salesHTML = '';
    for (var i = 0; i < sales.length; i++) {
        var sale = sales[i];
        salesHTML += 
            '<tr class="border-b border-cyan-500/20 hover:bg-cyan-500/10 transition">' +
                '<td class="py-2 text-primary">#' + sale.id + '</td>' +
                '<td class="py-2 text-primary">' + (sale.customer_name || 'Walk-in') + '</td>' +
                '<td class="py-2 text-right text-primary">Rs.' + parseFloat(sale.total_amount).toFixed(2) + '</td>' +
                '<td class="py-2 text-right text-primary">Rs.' + parseFloat(sale.paid_amount).toFixed(2) + '</td>' +
                '<td class="py-2 text-right text-primary">Rs.' + (parseFloat(sale.total_amount) - parseFloat(sale.paid_amount)).toFixed(2) + '</td>' +
                '<td class="py-2 text-center">' +
                    '<span class="px-2 py-1 rounded-full text-xs font-medium ' + (sale.payment_status === 'Paid' ? 'bg-green-500/20 text-green-400' : 'bg-red-500/20 text-red-400') + '">' +
                        sale.payment_status +
                    '</span>' +
                '</td>' +
                '<td class="py-2 text-primary">' + sale.created_at + '</td>' +
            '</tr>';
    }
    tbody.innerHTML = salesHTML;
}

function showNotification(message, type) {
    type = type || 'info';
    var notification = document.createElement('div');
    notification.className = 'fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 flex items-center space-x-2 transform transition-all duration-300 translate-x-full';
    
    var colors = {
        success: 'bg-green-500/90 text-white',
        error: 'bg-red-500/90 text-white',
        info: 'bg-cyan-500/90 text-white',
        warning: 'bg-yellow-500/90 text-white'
    };
    
    notification.className += ' ' + (colors[type] || colors.info);
    notification.innerHTML = '<span>' + message + '</span>';
    
    document.body.appendChild(notification);
    
    // Slide in
    setTimeout(function() {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    // Slide out and remove
    setTimeout(function() {
        notification.classList.add('translate-x-full');
        setTimeout(function() {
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
