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
    <div class="p-4 bg-gradient-to-br from-blue-50 to-indigo-50 min-h-screen">
        <div class="mb-6">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900 mb-2 flex items-center">
                        <img src="logo-01.png" alt="Manzar Computer Logo" class="w-12 h-12 rounded-lg shadow-lg mr-3 object-contain">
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
            <!-- Left Column: Product Search (2 columns wide) -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-lg border border-blue-200 p-6">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">🔍 Search Products</h3>
                    <input type="text" id="productSearch" class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Type to search products..." />
                    <div id="searchResults" class="max-h-96 overflow-y-auto mt-4"></div>
                </div>
            </div>
            
            <!-- Right Column: Cart, Customer, Payment (1 column) -->
            <div class="space-y-6">
                <!-- Cart Section -->
                <div class="bg-white rounded-xl shadow-lg border border-slate-200 p-6">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">🛒 Shopping Cart</h3>
                    <div id="cartItems" class="space-y-2 mb-4">
                        <div class="text-center text-slate-500 py-8">
                            <i class="fas fa-shopping-basket text-4xl mb-2"></i>
                            <p>Your cart is empty</p>
                        </div>
                    </div>
                </div>
                
                <!-- Customer Section -->
                <div class="bg-white rounded-xl shadow-lg border border-slate-200 p-6">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">👤 Customer Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <input type="text" id="customerSearch" placeholder="Search customer (optional)..." class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg pl-10 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <i data-lucide="users" class="w-5 h-5 absolute left-3 top-3.5 text-slate-400"></i>
                        </div>
                        <div>
                            <div class="text-sm text-slate-600 mb-2">Selected Customer</div>
                            <div id="selectedCustomerInfo" class="p-3 bg-slate-50 rounded-lg border border-slate-200">
                                <div class="text-center text-slate-500">
                                    <i class="fas fa-user text-2xl mb-2"></i>
                                    <p>No customer selected</p>
                                </div>
                            </div>
                            <input type="hidden" id="selectedCustomerId" />
                        </div>
                    </div>
                    <div class="text-center mt-4">
                        <button onclick="openCustomerModal()" class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition font-medium">+ Add New Customer</button>
                    </div>
                </div>

                <!-- Payment Section -->
                <div class="bg-white rounded-xl shadow-lg border border-green-200 p-6">
                    <h3 class="text-lg font-semibold text-slate-900 mb-4">💳 Payment & Generate Bill</h3>
                    <div class="space-y-4">
                        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-lg p-4 border border-blue-200">
                            <div class="space-y-2">
                                <div class="flex justify-between"><span class="text-slate-600">Total Amount:</span><span class="font-bold text-blue-600" id="totalAmount">Rs.0.00</span></div>
                                <div class="flex items-center justify-between"><span class="text-slate-600">Discount:</span><input type="number" id="discount" placeholder="0.00" min="0" step="0.01" class="w-20 px-2 py-1 bg-white border border-slate-300 rounded text-right focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
                                <div class="flex justify-between"><span class="text-slate-700 font-semibold">Net Payable:</span><span class="font-bold text-green-600" id="netPayable">Rs.0.00</span></div>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-2">Payment Method:</label>
                            <select id="paymentMethod" class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="cash">💵 Cash</option>
                                <option value="card">💳 Card</option>
                                <option value="upi">📱 UPI</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-2">Paid Amount:</label>
                            <input type="number" id="paidAmount" placeholder="0.00" min="0" step="0.01" class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="flex justify-between items-center p-3 bg-slate-50 rounded-lg">
                            <span class="text-slate-700 font-semibold">Balance:</span>
                            <span class="font-bold text-lg" id="balance">Rs.0.00</span>
                        </div>
                        <button onclick="finalizeSale()" class="w-full py-3 bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white rounded-lg font-semibold transition-all duration-200 shadow-lg">
                            <i class="fas fa-check-circle mr-2"></i>
                            Complete Sale
                        </button>
                    </div>
                </div>
            </div>
        </div>
                    
        <div class="mt-8 bg-white rounded-xl shadow-lg border border-slate-200 p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-semibold text-slate-900">Today's Recent Sales</h2>
                <button onclick="loadRecentSales()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition font-medium">🔄 Refresh</button>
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
                        <?php if (empty($recent_sales)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400">No sales found today</td>
                        </tr>
                        <?php else: ?>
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
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="customerModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-2xl border border-slate-200 p-6 w-full max-w-md">
            <h3 class="text-xl font-semibold text-slate-900 mb-4">Add New Customer</h3>
            <form id="customerForm" class="space-y-4">
                <div><label class="block text-sm font-medium text-slate-700 mb-2">Name *</label><input type="text" name="name" required class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
                <div><label class="block text-sm font-medium text-slate-700 mb-2">Phone *</label><input type="tel" name="phone" required class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></div>
                <div><label class="block text-sm font-medium text-slate-700 mb-2">Address</label><textarea name="address" rows="3" class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea></div>
                <div class="flex space-x-3">
                    <button type="submit" class="flex-1 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition font-medium">Save Customer</button>
                    <button type="button" onclick="closeCustomerModal()" class="flex-1 py-3 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg transition font-medium">Cancel</button>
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
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Setup event listeners
        setupEventListeners();
        
        // Initialize displays
        updateCartDisplay();
        updateDateTime();
        performSearch('');
        loadRecentSales();
        
        // Update time every second
        setInterval(updateDateTime, 1000);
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

    function updateDateTime() {
        var now = new Date();
        var currentDateEl = document.getElementById('currentDate');
        var currentTimeEl = document.getElementById('currentTime');
        
        if (currentDateEl) {
            currentDateEl.textContent = now.toLocaleDateString('en-US', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
        }
        
        if (currentTimeEl) {
            currentTimeEl.textContent = now.toLocaleTimeString('en-US', { 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit' 
            });
        }
    }

    function performSearch(query) {
        var resultsDiv = document.getElementById('searchResults');
        if (!resultsDiv) return;
        
        resultsDiv.innerHTML = '<div class="p-4 text-center text-slate-500">🔍 Searching...</div>';
        
        var formData = new FormData();
        formData.append('action', 'search_product');
        formData.append('search', query);
        
        fetch('sale_clean_new.php', { 
            method: 'POST', 
            body: formData 
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            displaySearchResults(data);
        })
        .catch(function(error) {
            console.error('Search error:', error);
            resultsDiv.innerHTML = '<div class="p-4 text-red-500">❌ Search failed</div>';
        });
    }

    function displaySearchResults(data) {
        var resultsDiv = document.getElementById('searchResults');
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
        
        data.products.forEach(function(product) {
            var canAdd = product.stock > 0;
            var productDiv = document.createElement('div');
            productDiv.className = 'p-4 mb-2 border rounded-lg cursor-pointer transition-all ' + (canAdd ? 'bg-green-50 hover:bg-green-100 border-green-200' : 'bg-red-50 border-red-200 opacity-60');
            
            productDiv.innerHTML = 
                '<div class="flex justify-between items-center">' +
                    '<div class="flex-1">' +
                        '<div class="font-semibold text-slate-900">' + product.name + '</div>' +
                        '<div class="text-sm text-slate-600">Code: ' + product.product_code + '</div>' +
                        '<div class="text-sm ' + (canAdd ? 'text-green-600' : 'text-red-600') + '">Stock: ' + product.stock + ' ' + (canAdd ? '✅' : '❌') + '</div>' +
                    '</div>' +
                    '<div class="text-right">' +
                        '<div class="font-bold text-slate-900">Rs.' + parseFloat(product.sale_price).toFixed(2) + '</div>' +
                        '<div class="text-sm ' + (canAdd ? 'text-green-600' : 'text-red-600') + '">' + (canAdd ? 'Click to add' : 'Out of stock') + '</div>' +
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
                '<tr class="border-b border-slate-100">' +
                    '<td class="py-2">' +
                        '<div class="font-medium text-slate-900">' + item.name + '</div>' +
                        '<div class="text-xs text-slate-600">' + item.code + '</div>' +
                    '</td>' +
                    '<td class="py-2 text-right text-slate-900">Rs.' + item.unit_price.toFixed(2) + '</td>' +
                    '<td class="py-2 text-center">' +
                        '<div class="flex items-center justify-center space-x-1">' +
                            '<button onclick="updateQuantity(' + i + ', ' + (item.quantity - 1) + ')" class="p-1 bg-slate-100 hover:bg-slate-200 rounded" ' + (item.quantity <= 1 ? 'disabled' : '') + '>' +
                                '<i data-lucide="minus" class="w-3 h-3"></i>' +
                            '</button>' +
                            '<span class="w-8 text-center">' + item.quantity + '</span>' +
                            '<button onclick="updateQuantity(' + i + ', ' + (item.quantity + 1) + ')" class="p-1 bg-slate-100 hover:bg-slate-200 rounded" ' + (item.quantity >= item.available_stock ? 'disabled' : '') + '>' +
                                '<i data-lucide="plus" class="w-3 h-3"></i>' +
                            '</button>' +
                        '</div>' +
                    '</td>' +
                    '<td class="py-2 text-right font-semibold text-slate-900">Rs.' + subtotal.toFixed(2) + '</td>' +
                    '<td class="py-2 text-center">' +
                        '<button onclick="removeFromCart(' + i + ')" class="p-1 bg-red-100 hover:bg-red-200 text-red-600 rounded">' +
                            '<i data-lucide="trash-2" class="w-4 h-4"></i>' +
                        '</button>' +
                    '</td>' +
                '</tr>';
        }
        tbody.innerHTML = cartHTML;
        
        // Re-initialize Lucide icons
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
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
            balanceEl.style.color = balance >= 0 ? '#16a34a' : '#dc2626';
        }
        
        // Update payment status
        var paymentStatus = document.getElementById('paymentStatus');
        if (paymentStatus && cart.length > 0) {
            paymentStatus.classList.remove('hidden');
            var statusSpan = paymentStatus.querySelector('span');
            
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
        
        resultsContainer.innerHTML = '<div class="p-3 text-center text-slate-500">Searching...</div>';
        resultsContainer.style.display = 'block';
        
        var formData = new FormData();
        formData.append('action', 'get_customers');
        formData.append('search', query);
        
        fetch('sale_clean_new.php', { 
            method: 'POST', 
            body: formData 
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            displayCustomerResults(data);
        })
        .catch(function(error) {
            console.error('Customer search error:', error);
            resultsContainer.innerHTML = '<div class="p-3 text-red-500">Search error</div>';
        });
    }

    function displayCustomerResults(data) {
        var container = document.getElementById('customerResults');
        if (!container) return;
        
        container.innerHTML = '';
        
        if (!data.success || !data.customers || data.customers.length === 0) {
            container.innerHTML = '<div class="p-3 text-center text-slate-500">No customers found</div>';
            return;
        }
        
        data.customers.forEach(function(customer) {
            var customerDiv = document.createElement('div');
            customerDiv.className = 'p-3 hover:bg-slate-50 cursor-pointer border-b';
            customerDiv.innerHTML = 
                '<div class="flex justify-between items-center">' +
                    '<div>' +
                        '<div class="font-medium text-slate-900">' + customer.name + '</div>' +
                        '<div class="text-sm text-slate-600">' + customer.phone + '</div>' +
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
        
        fetch('sale_clean_new.php', { 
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
        
        fetch('sale_clean_new.php', { 
            method: 'POST', 
            body: formData 
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.success) {
                showNotification('✅ Sale completed! Invoice #' + data.sale_id, 'success');
                showBillPreview(data.sale_id, data.invoice_no);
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
                    'body { font-family: Arial, sans-serif; padding: 20px; line-height: 1.4; }' +
                    '.bill-container { max-width: 800px; margin: 0 auto; border: 1px solid #ddd; padding: 20px; }' +
                    '.header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 15px; }' +
                    '.logo { max-width: 120px; margin-bottom: 10px; }' +
                    '.shop-name { font-size: 24px; font-weight: bold; margin: 10px 0; }' +
                    'table { width: 100%; border-collapse: collapse; margin: 20px 0; }' +
                    'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }' +
                    'th { background: #f5f5f5; font-weight: bold; }' +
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
        
        // Create a clean, formatted bill text for WhatsApp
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
        
        // Open WhatsApp in a new window
        window.open(whatsappUrl, '_blank');
        
        // Show success notification
        showNotification('📱 Opening WhatsApp to share bill...', 'success');
    }

    function showBillPreview(saleId, invoiceNo) {
        var total = cart.reduce(function(sum, item) { return sum + (item.unit_price * item.quantity); }, 0);
        var discount = parseFloat(document.getElementById('discount').value) || 0;
        var paid = parseFloat(document.getElementById('paidAmount').value) || 0;
        var balance = paid - (total - discount);
        
        // Create bill HTML for preview
        var billHTML = 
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
        
        for (var i = 0; i < cart.length; i++) {
            var item = cart[i];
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
                    '<div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url(\'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="white" opacity="0.1"/><circle cx="75" cy="75" r="1" fill="white" opacity="0.1"/><circle cx="50" cy="10" r="0.5" fill="white" opacity="0.1"/><circle cx="10" cy="50" r="0.5" fill="white" opacity="0.1"/><circle cx="90" cy="50" r="0.5" fill="white" opacity="0.1"/><circle cx="50" cy="90" r="0.5" fill="white" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>\'); opacity: 0.3;"></div>' +
                    '<div style="position: relative; z-index: 1;">' +
                        '<div style="font-size: 24px; font-weight: bold; margin-bottom: 10px;">🙏 THANK YOU FOR YOUR BUSINESS!</div>' +
                        '<div style="font-size: 16px; margin-bottom: 15px; opacity: 0.9;">We appreciate your trust in Manzar Computer</div>' +
                        '<div style="font-size: 14px; opacity: 0.8; margin-bottom: 8px;">📞 +92 XXXXXXXXXX | 🌐 www.manzarcomputer.com</div>' +
                        '<div style="font-size: 12px; opacity: 0.7;">📍 Your Location, City | 📧 info@manzarcomputer.com</div>' +
                        '<div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.2); font-size: 12px; opacity: 0.6;">Developed by: Devlyx Solution | Invoice System v2.0</div>' +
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
            balance: balance
        };
    }
    
    function closeBillPreview() {
        document.getElementById('billPreviewModal').classList.add('hidden');
    }
    
    function shareBillImage() {
        if (!window.currentBillData) return;
        
        showNotification('📸 Generating bill image...', 'info');
        
        var billElement = document.getElementById('billContent');
        if (!billElement) {
            showNotification('❌ Bill content not found', 'error');
            return;
        }
        
        html2canvas(billElement, {
            backgroundColor: '#ffffff',
            scale: 2,
            logging: false,
            useCORS: true
        }).then(function(canvas) {
            canvas.toBlob(function(blob) {
                var file = new File([blob], 'invoice_' + window.currentBillData.invoiceNo + '.png', { type: 'image/png' });
                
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
        });
    }
    
    function shareViaWhatsAppImage(file) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var dataUrl = e.target.result;
            
            // Create download link
            var downloadLink = document.createElement('a');
            downloadLink.href = dataUrl;
            downloadLink.download = 'invoice_' + window.currentBillData.invoiceNo + '.png';
            downloadLink.click();
            
            showNotification('📱 Image downloaded! Opening WhatsApp...', 'info');
            
            // Open WhatsApp with message
            setTimeout(function() {
                var message = '🧾 *Invoice #' + window.currentBillData.invoiceNo + '*\n\n🏪 *Manzar Computer*\n📅 Date: ' + new Date().toLocaleDateString() + '\n👤 Customer: ' + (selectedCustomer ? selectedCustomer.name : 'Walk-in Customer') + '\n💰 Total: Rs.' + window.currentBillData.total.toFixed(2) + '\n\nPlease find the invoice image attached.';
                
                var whatsappUrl = 'https://wa.me/?text=' + encodeURIComponent(message);
                if (selectedCustomer && selectedCustomer.phone) {
                    var cleanPhone = selectedCustomer.phone.replace(/\D/g, '');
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
    
    function downloadBillImage() {
        if (!window.currentBillData) return;
        
        var billElement = document.getElementById('billContent');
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
                var url = URL.createObjectURL(blob);
                var downloadLink = document.createElement('a');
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
        var billElement = document.getElementById('billContent');
        if (!billElement) {
            showNotification('❌ Bill content not found', 'error');
            return;
        }
        
        var printWindow = window.open('', '_blank');
        printWindow.document.write('<!DOCTYPE html><html><head><title>Invoice #' + window.currentBillData.invoiceNo + '</title><style>body{margin:0;padding:20px;font-family:Arial,sans-serif;}</style></head><body>');
        printWindow.document.write(billElement.outerHTML);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.print();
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
        
        fetch('sale_clean_new.php', { 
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
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-8 text-slate-400">No sales found</td></tr>';
            return;
        }
        
        var salesHTML = '';
        for (var i = 0; i < sales.length; i++) {
            var sale = sales[i];
            salesHTML += 
                '<tr class="border-b border-slate-100 hover:bg-slate-50 transition">' +
                    '<td class="py-2 text-slate-900">#' + sale.id + '</td>' +
                    '<td class="py-2 text-slate-900">' + (sale.customer_name || 'Walk-in') + '</td>' +
                    '<td class="py-2 text-right text-slate-900">Rs.' + parseFloat(sale.total_amount).toFixed(2) + '</td>' +
                    '<td class="py-2 text-right text-slate-900">Rs.' + parseFloat(sale.paid_amount).toFixed(2) + '</td>' +
                    '<td class="py-2 text-right text-slate-900">Rs.' + (parseFloat(sale.total_amount) - parseFloat(sale.paid_amount)).toFixed(2) + '</td>' +
                    '<td class="py-2 text-center">' +
                        '<span class="px-2 py-1 rounded-full text-xs font-medium ' + (sale.payment_status === 'Paid' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700') + '">' +
                            sale.payment_status +
                        '</span>' +
                    '</td>' +
                    '<td class="py-2 text-slate-900">' + sale.created_at + '</td>' +
                '</tr>';
        }
        tbody.innerHTML = salesHTML;
    }

    function showNotification(message, type) {
        type = type || 'info';
        var notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 flex items-center space-x-2 transform transition-all duration-300 translate-x-full';
        
        var colors = {
            success: 'bg-green-500 text-white',
            error: 'bg-red-500 text-white',
            info: 'bg-blue-500 text-white',
            warning: 'bg-yellow-500 text-white'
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

<!-- Bill Preview Modal -->
<div id="billPreviewModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl p-6 w-full max-w-4xl max-h-screen overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-2xl font-bold text-gray-800">🧾 Bill Preview</h3>
            <button onclick="closeBillPreview()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>
        
        <div id="billPreviewContent" class="mb-6">
            <!-- Bill content will be inserted here -->
        </div>
        
        <div class="flex justify-center space-x-4">
            <button onclick="shareBillImage()" class="px-6 py-3 bg-green-500 hover:bg-green-600 text-white rounded-lg font-medium flex items-center">
                <i class="fab fa-whatsapp mr-2"></i>Share via WhatsApp
            </button>
            <button onclick="downloadBillImage()" class="px-6 py-3 bg-blue-500 hover:bg-blue-600 text-white rounded-lg font-medium flex items-center">
                <i class="fas fa-download mr-2"></i>Download Image
            </button>
            <button onclick="printBill()" class="px-6 py-3 bg-gray-500 hover:bg-gray-600 text-white rounded-lg font-medium flex items-center">
                <i class="fas fa-print mr-2"></i>Print
            </button>
            <button onclick="closeBillPreview()" class="px-6 py-3 bg-red-500 hover:bg-red-600 text-white rounded-lg font-medium flex items-center">
                <i class="fas fa-times mr-2"></i>Close
            </button>
        </div>
    </div>
</div>

</body>
</html>
