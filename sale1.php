<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

// Direct PDO connection to avoid Database class issues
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
                             WHERE stock > 0 
                             ORDER BY id DESC LIMIT 10";
                    $stmt = $conn->prepare($query);
                    $stmt->execute();
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $query = "SELECT id, name, product_code, sale_price, stock 
                             FROM products 
                             WHERE (name LIKE :search OR product_code LIKE :search) 
                             AND stock > 0 
                             ORDER BY name LIMIT 10";
                    $stmt = $conn->prepare($query);
                    $searchParam = "%$search%";
                    $stmt->bindParam(':search', $searchParam);
                    $stmt->execute();
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                echo json_encode(['success' => true, 'products' => $products]);
                exit;
                
            } catch (Exception $e) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Database error: ' . $e->getMessage()
                ]);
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
                echo json_encode(['success' => true, 'customer_id' => $customer_id, 'name' => $name, 'phone' => $phone]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add customer']);
            }
            exit;
            
        case 'finalize_sale':
            // Alias for process_sale to maintain consistency
            // Fall through to process_sale case
            
        case 'process_sale':
            $customer_id = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
            $total_amount = floatval($_POST['total_amount']);
            $discount = floatval($_POST['discount'] ?? 0);
            $paid_amount = floatval($_POST['paid_amount']);
            $cart_items = json_decode($_POST['cart_items'], true);
            
            if (empty($cart_items)) {
                echo json_encode(['success' => false, 'message' => 'Cart is empty']);
                exit;
            }
            
            // Calculate net payable and balance
            $net_payable = $total_amount - $discount;
            $balance = $paid_amount - $net_payable;
            $payment_status = ($paid_amount >= $net_payable) ? 'Paid' : 'Pending';
            
            // Start transaction
            $conn->beginTransaction();
            
            try {
                // Check stock availability
                foreach ($cart_items as $item) {
                    $check_query = "SELECT stock FROM products WHERE id = :product_id FOR UPDATE";
                    $check_stmt = $conn->prepare($check_query);
                    $check_stmt->bindParam(':product_id', $item['product_id']);
                    $check_stmt->execute();
                    $stock = $check_stmt->fetch(PDO::FETCH_ASSOC)['stock'];
                    
                    if ($stock < $item['quantity']) {
                        throw new Exception("Insufficient stock for product ID: {$item['product_id']}");
                    }
                }
                
                // Insert sale with balance_amount if column exists, otherwise skip it
                $sale_query = "INSERT INTO sales (customer_id, total_amount, paid_amount, payment_status, created_at) 
                              VALUES (:customer_id, :total_amount, :paid_amount, :payment_status, NOW())";
                $sale_stmt = $conn->prepare($sale_query);
                $sale_stmt->bindParam(':customer_id', $customer_id);
                $sale_stmt->bindParam(':total_amount', $total_amount);
                $sale_stmt->bindParam(':paid_amount', $paid_amount);
                $sale_stmt->bindParam(':payment_status', $payment_status);
                $sale_stmt->execute();
                $sale_id = $conn->lastInsertId();
                
                // Insert sale items and update stock
                foreach ($cart_items as $item) {
                    // Insert sale item
                    $subtotal = $item['unit_price'] * $item['quantity'];
                    $item_query = "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) 
                                  VALUES (:sale_id, :product_id, :quantity, :unit_price, :subtotal)";
                    $item_stmt = $conn->prepare($item_query);
                    $item_stmt->bindParam(':sale_id', $sale_id);
                    $item_stmt->bindParam(':product_id', $item['product_id']);
                    $item_stmt->bindParam(':quantity', $item['quantity']);
                    $item_stmt->bindParam(':unit_price', $item['unit_price']);
                    $item_stmt->bindParam(':subtotal', $subtotal);
                    $item_stmt->execute();
                    
                    // Update stock
                    $update_query = "UPDATE products SET stock = stock - :quantity WHERE id = :product_id";
                    $update_stmt = $conn->prepare($update_query);
                    $update_stmt->bindParam(':quantity', $item['quantity']);
                    $update_stmt->bindParam(':product_id', $item['product_id']);
                    $update_stmt->execute();
                    
                    // Add stock log (without description column)
                    $log_query = "INSERT INTO stock_logs (product_id, type, quantity) 
                                 VALUES (:product_id, 'sale', :quantity)";
                    $log_stmt = $conn->prepare($log_query);
                    $log_stmt->bindParam(':product_id', $item['product_id']);
                    $log_stmt->bindParam(':quantity', $item['quantity']);
                    $log_stmt->execute();
                }
                
                // Update customer total_spent if customer exists (skip if column doesn't exist)
                // if ($customer_id) {
                //     $update_customer_query = "UPDATE customers SET total_spent = total_spent + :net_payable WHERE id = :customer_id";
                //     $update_customer_stmt = $conn->prepare($update_customer_query);
                //     $update_customer_stmt->bindParam(':net_payable', $net_payable);
                //     $update_customer_stmt->bindParam(':customer_id', $customer_id);
                //     $update_customer_stmt->execute();
                // }
                
                $conn->commit();
                echo json_encode([
                    'success' => true, 
                    'sale_id' => $sale_id,
                    'message' => 'Sale completed successfully',
                    'net_payable' => $net_payable,
                    'balance' => $balance,
                    'payment_status' => $payment_status
                ]);
                
            } catch (Exception $e) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
            
        case 'get_customers':
            $search = $_POST['search'] ?? '';
            
            // Debug: Log the search term
            error_log("Customer search for: " . $search);
            
            if (empty($search)) {
                // If search is empty, return recent customers
                $query = "SELECT id, name, phone FROM customers 
                         ORDER BY id DESC LIMIT 10";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                // Search customers by name or phone (simplified query)
                $query = "SELECT id, name, phone FROM customers 
                         WHERE name LIKE :search OR phone LIKE :search 
                         ORDER BY name LIMIT 10";
                $stmt = $conn->prepare($query);
                $searchParam = "%$search%";
                $stmt->bindParam(':search', $searchParam);
                $stmt->execute();
                $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
            // Debug: Log results
            error_log("Found customers: " . json_encode($customers));
            
            echo json_encode(['success' => true, 'customers' => $customers]);
            exit;
            
        case 'get_recent_sales':
            $filter = $_POST['filter'] ?? 'all';
            $date = date('Y-m-d');
            
            $query = "SELECT s.*, c.name as customer_name 
                     FROM sales s 
                     LEFT JOIN customers c ON s.customer_id = c.id 
                     WHERE DATE(s.created_at) = :date";
            
            if ($filter === 'pending') {
                $query .= " AND s.payment_status = 'Pending'";
            }
            
            $query .= " ORDER BY s.created_at DESC LIMIT 20";
            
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
                    <!-- Manzar Computer Logo -->
                    <img src="logo-white-01.png" alt="Manzar Computer Logo" class="w-16 h-16 rounded-lg shadow-lg mr-4 object-contain">
                    <span class="mr-3">Manzar Computer</span>
                    <span class="text-slate-400">|</span>
                    <span class="ml-3">Point of Sale</span>
                </h1>
                <p class="text-base text-slate-600">Complete sales in 3 simple steps</p>
            </div>
            <div class="text-right">
                <div class="text-sm text-slate-500">Today's Date</div>
                <div class="text-lg font-semibold text-slate-900" id="currentDate"></div>
                <div class="text-sm text-slate-600" id="currentTime"></div>
            </div>
        </div>
        
        <!-- Progress Steps -->
        <div class="flex items-center justify-center mb-6">
            <div class="flex items-center space-x-4">
                <div class="flex items-center">
                    <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center font-semibold">1</div>
                    <span class="ml-2 text-sm font-medium text-blue-600">Add Products</span>
                </div>
                <div class="w-12 h-0.5 bg-blue-200"></div>
                <div class="flex items-center">
                    <div class="w-8 h-8 bg-slate-300 text-white rounded-full flex items-center justify-center font-semibold">2</div>
                    <span class="ml-2 text-sm font-medium text-slate-500">Customer Info</span>
                </div>
                <div class="w-12 h-0.5 bg-slate-200"></div>
                <div class="flex items-center">
                    <div class="w-8 h-8 bg-slate-300 text-white rounded-full flex items-center justify-center font-semibold">3</div>
                    <span class="ml-2 text-sm font-medium text-slate-500">Payment & Bill</span>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Side - Product Selection (60%) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Step 1: Product Selection -->
            <div class="bg-white rounded-2xl shadow-lg border border-blue-200 p-6 hover:shadow-2xl transition-all duration-300">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-slate-900 flex items-center">
                        <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center font-semibold mr-3">1</div>
                        Add Products to Cart
                    </h3>
                    <div class="flex items-center space-x-2">
                        <span class="text-sm text-slate-500">Cart Items:</span>
                        <span id="cartCount" class="px-2 py-1 bg-blue-100 text-blue-700 rounded-full text-xs font-medium">0</span>
                    </div>
                </div>
                
                <!-- Product Search with Toggle Dropdown -->
                <div class="mb-4">
                    <div style="position: relative;">
                        <input type="text" id="productSearch" placeholder="🔍 Search products by name or code..." 
                               class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg pl-12 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-lg">
                        <i data-lucide="search" class="w-5 h-5 absolute left-4 top-3.5 text-slate-400"></i>
                    </div>
                    <div id="searchResults" style="margin-top: 8px; background: white; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-height: 200px; overflow-y: auto; display: none;">
                        <!-- Results will be populated here -->
                    </div>
                </div>
                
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
                               class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg pl-12 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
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
                                <span class="font-bold text-blue-600 text-lg" id="totalAmount">₹0.00</span>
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
                                    <span class="font-bold text-green-600 text-lg" id="netPayable">₹0.00</span>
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
                            <span class="font-bold text-slate-900 text-lg" id="balance">₹0.00</span>
                        </div>
                        <div id="paymentStatus" class="hidden mt-2">
                            <span class="px-3 py-1 rounded-full text-sm font-medium"></span>
                        </div>
                    </div>
                    
                    <!-- Generate Bill Button -->
                    <button onclick="finalizeAndGenerateBill()" 
                            class="w-full py-4 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white rounded-lg transition font-bold text-lg flex items-center justify-center shadow-lg">
                        <i data-lucide="file-text" class="w-6 h-6 mr-2"></i>
                        Generate Bill & Complete Sale
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Sales Table -->
    <div class="mt-8 bg-white rounded-2xl shadow-lg border border-slate-200 p-6 hover:shadow-2xl transition-all duration-300">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold text-slate-900">Today's Recent Sales</h2>
            <div class="flex space-x-2">
                <button onclick="loadRecentSales('all')" 
                        class="filter-btn px-4 py-2 bg-blue-600 text-white rounded-lg transition">All</button>
                <button onclick="loadRecentSales('pending')" 
                        class="filter-btn px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg transition">Pending</button>
            </div>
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
                        <td class="py-3 text-right text-slate-900">₹<?php echo number_format($sale['total_amount'], 2); ?></td>
                        <td class="py-3 text-right text-slate-900">₹<?php echo number_format($sale['paid_amount'], 2); ?></td>
                        <td class="py-3 text-right text-slate-900">₹<?php echo number_format($sale['total_amount'] - $sale['paid_amount'], 2); ?></td>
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
            <button onclick="window.print()" 
                    class="flex-1 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                Print
            </button>
            <button onclick="closeReceiptModal()" 
                    class="flex-1 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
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

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    // Wait for Lucide to be available
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
    setupEventListeners();
    updateCartDisplay();
    triggerPaymentUpdate();
    updateDateTime();
    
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
            <td class="py-3 text-right text-slate-900 font-medium">₹${item.unit_price.toFixed(2)}</td>
            <td class="py-3 text-center">
                <input type="number" value="${item.quantity}" min="1" max="${item.available_stock}" 
                       onchange="updateQuantity(${index}, this.value)"
                       class="w-16 px-2 py-1 bg-slate-50 border border-slate-300 rounded text-center">
            </td>
            <td class="py-3 text-right text-slate-900 font-semibold subtotal-cell">₹${subtotal.toFixed(2)}</td>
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

// Initialize clock
function initializeClock() {
    function updateClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        document.getElementById('liveClock').textContent = `${hours}:${minutes}:${seconds}`;
    }
    
    updateClock();
    setInterval(updateClock, 1000);
}

// Show out of stock warning
function showOutOfStockWarning() {
    showNotification('⚠️ This product is out of stock and cannot be added to cart', 'error');
    }
    
    // Payment fields
    document.getElementById('discount').addEventListener('input', triggerPaymentUpdate);
    document.getElementById('paidAmount').addEventListener('input', triggerPaymentUpdate);
}

// Search products
function searchProducts(query) {
    const resultsContainer = document.getElementById('searchResults');
    
    if (!resultsContainer) {
        return;
    }
    
    resultsContainer.innerHTML = '<div style="padding: 12px; text-align: center; color: #64748b;">Searching...</div>';
    resultsContainer.style.display = 'block';
    
    const formData = new FormData();
    formData.append('action', 'search_product');
    formData.append('search', query);
    
    fetch('sale.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displaySearchResults(data.products);
            resultsContainer.style.display = 'block';
        } else {
            resultsContainer.innerHTML = `<div style="padding: 12px; color: #dc2626;">Error: ${data.message}</div>`;
        }
    })
    .catch(error => {
        resultsContainer.innerHTML = `<div style="padding: 12px; color: #dc2626;">Network error: ${error.message}</div>`;
    });
}

// Display search results
function displaySearchResults(products) {
    const container = document.getElementById('searchResults');
    
    if (products.length === 0) {
        container.innerHTML = '<div style="padding: 12px 16px; text-align: center; color: #64748b; font-size: 14px;">No products found</div>';
        container.style.display = 'block';
        return;
    }
    
    container.innerHTML = products.map(product => {
        const isOutOfStock = product.stock <= 0;
        const stockStatus = isOutOfStock ? 'Out of Stock' : `Stock: ${product.stock}`;
        const stockClass = isOutOfStock ? 'color: #dc2626;' : 'color: #16a34a;';
        const itemStyle = isOutOfStock ? 'background: #f8fafc; cursor: not-allowed; opacity: 0.6;' : 'cursor: pointer;';
        const clickAction = isOutOfStock ? 'showOutOfStockWarning()' : `addToCart(${product.id}, '${product.name.replace(/'/g, "\\'")}', '${product.product_code}', ${product.sale_price}, ${product.stock})`;
        
        return `
            <div onclick="${clickAction}" 
                 style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; transition: background-color 0.2s; ${itemStyle}">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="flex: 1;">
                        <div style="font-weight: 500; color: #1e293b;">${product.name}</div>
                        <div style="font-size: 14px; color: #64748b; margin-top: 4px;">
                            ${product.product_code} • <span style="${stockClass}">${stockStatus}</span>
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-weight: 600; color: #1e293b;">₹${product.sale_price}</div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    container.style.display = 'block';
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Add to cart
function addToCart(productId, name, code, price, stock) {
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('productSearch').value = '';
    
    const existingItem = cart.find(item => item.product_id == productId);
    if (existingItem) {
        if (existingItem.quantity < stock) {
            existingItem.quantity++;
            showNotification('Product quantity updated', 'success');
        } else {
            showNotification('Insufficient stock', 'error');
            return;
        }
    } else {
        cart.push({
            product_id: productId,
            name: name,
            code: code,
            price: price,
            quantity: 1,
            available_stock: stock
        });
        showNotification('Product added to cart', 'success');
    }
    
    updateCartDisplay();
    triggerPaymentUpdate();
}

// Update cart display
function updateCartDisplay() {
    const cartTable = document.getElementById('cartTable');
    const emptyCart = document.getElementById('emptyCart');
    const cartCount = document.getElementById('cartCount');
    
    if (cart.length === 0) {
        cartTable.style.display = 'none';
        emptyCart.style.display = 'block';
        cartCount.textContent = '0';
        return;
    }
    
    cartTable.style.display = 'table-row-group';
    emptyCart.style.display = 'none';
    cartCount.textContent = cart.length;
    
    cartTable.innerHTML = cart.map((item, index) => `
        <tr class="border-b border-slate-100 hover:bg-slate-50">
            <td class="py-3">
                <div class="font-medium text-slate-900">${item.name}</div>
                <div class="text-sm text-slate-600">${item.code}</div>
            </td>
            <td class="py-3 text-slate-600">${item.code}</td>
            <td class="py-3 text-right font-medium">₹${item.price}</td>
            <td class="py-3">
                <input type="number" value="${item.quantity}" min="1" max="${item.available_stock}" 
                       onchange="updateQuantity(${index}, this.value)" 
                       class="w-16 px-2 py-1 border rounded text-center">
            </td>
            <td class="py-3 text-right font-semibold">₹${(item.price * item.quantity).toFixed(2)}</td>
            <td class="py-3 text-center">
                <button onclick="removeFromCart(${index})" 
                        class="text-red-600 hover:text-red-800 p-1">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
            </td>
        </tr>
    `).join('');
    
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
}

// Update quantity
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
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    const total = subtotal - discount;
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const balance = paidAmount - total;
    
    document.getElementById('subtotal').textContent = `₹${subtotal.toFixed(2)}`;
    document.getElementById('discountAmount').textContent = discount.toFixed(2);
    document.getElementById('total').textContent = `₹${total.toFixed(2)}`;
    document.getElementById('balance').textContent = `₹${balance.toFixed(2)}`;
    
    // Update balance color
    const balanceElement = document.getElementById('balance');
    if (balance >= 0) {
        balanceElement.style.color = '#16a34a';
    } else {
        balanceElement.style.color = '#dc2626';
    }
}

// Select customer
function selectCustomer(id, name, phone) {
    selectedCustomer = { id, name, phone };
    document.getElementById('customerResults').style.display = 'none';
    document.getElementById('customerSearch').value = name;
    document.getElementById('selectedCustomerId').value = id;
    showNotification(`Customer selected: ${name}`, 'success');
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 flex items-center space-x-2 transform translate-x-full transition-transform duration-300`;
    
    const colors = {
        success: 'bg-green-500 text-white',
        error: 'bg-red-500 text-white',
        info: 'bg-blue-500 text-white',
        warning: 'bg-yellow-500 text-white'
    };
    
    notification.classList.add(...colors[type].split(' '));
    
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
    
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}

// Complete sale
function completeSale() {
    if (cart.length === 0) {
        showNotification('Cart is empty', 'error');
        return;
    }
        return;
    }

    const balance = paidAmount - netPayable;
    const paymentStatus = balance >= 0 ? 'Paid' : 'Pending';

    // Send sale data to server
    const formData = new FormData();
    formData.append('action', 'process_sale');
    formData.append('customer_id', customerId);
    formData.append('cart_items', JSON.stringify(cart.map(item => ({
        product_id: item.product_id,
        quantity: item.quantity,
        unit_price: item.unit_price
    }))));
    formData.append('total_amount', totalAmount);
    formData.append('discount', discount);
    formData.append('net_payable', netPayable);
    formData.append('paid_amount', paidAmount);
    formData.append('balance', balance);
    formData.append('payment_status', paymentStatus);
    formData.append('payment_method', paymentMethod);

    console.log('Sending sale data to server...');

    fetch('sale.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Server response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Server response data:', data);
        if (data.success) {
            currentSaleId = data.sale_id;
            showNotification(`✅ Sale completed successfully! Invoice #${data.sale_id}`, 'success');
            
            // Generate bill and show share options
            generateBillAndShare(data.sale_id, totalAmount, paidAmount, discount, balance, paymentStatus);
            
            // Reset after successful sale
            setTimeout(() => {
                resetAfterSale();
            }, 2000);
        } else {
            console.error('Sale failed:', data.message);
            showNotification(`❌ ${data.message}`, 'error');
        }
    })
    .catch(error => {
        console.error('Sale error:', error);
        showNotification('Network error occurred during sale', 'error');
function generateBillAndShare(saleId, total, paid, discount, balance, status) {
    const customerName = selectedCustomer ? selectedCustomer.name : 'Walk-in Customer';
    const customerPhone = selectedCustomer ? selectedCustomer.phone : 'N/A';
    const date = new Date().toLocaleDateString();
    const time = new Date().toLocaleTimeString();
    
    // Create professional bill content
    const billContent = `
        <div class="bg-white rounded-lg shadow-xl max-w-2xl mx-auto overflow-hidden">
            <!-- Bill Header -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 p-6 text-white">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <img src="logo-white-01.png" alt="Manzar Computer" class="w-16 h-16 rounded-lg shadow-lg object-contain bg-white p-2">
                        <div>
                            <h1 class="text-2xl font-bold">Manzar Computer</h1>
                            <p class="text-blue-100">Point of Sale System</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm text-blue-100">Invoice #</div>
                        <div class="text-2xl font-bold">${saleId}</div>
                    </div>
                </div>
            </div>
            
            <!-- Customer & Date Info -->
            <div class="p-6 border-b border-gray-200 bg-gray-50">
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-semibold text-gray-700 mb-2">Customer Information</h3>
                        <p class="text-gray-600"><span class="font-medium">Name:</span> ${customerName}</p>
                        <p class="text-gray-600"><span class="font-medium">Phone:</span> ${customerPhone}</p>
                    </div>
                    <div class="text-right">
                        <h3 class="font-semibold text-gray-700 mb-2">Date & Time</h3>
                        <p class="text-gray-600"><span class="font-medium">Date:</span> ${date}</p>
                        <p class="text-gray-600"><span class="font-medium">Time:</span> ${time}</p>
                    </div>
                </div>
            </div>
            
            <!-- Sales Table -->
            <div class="p-6">
                <h3 class="font-semibold text-gray-700 mb-4">Sales Details</h3>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border border-gray-300 px-4 py-3 text-left font-semibold text-gray-700">Product Name</th>
                                <th class="border border-gray-300 px-4 py-3 text-center font-semibold text-gray-700">Quantity</th>
                                <th class="border border-gray-300 px-4 py-3 text-right font-semibold text-gray-700">Unit Price</th>
                                <th class="border border-gray-300 px-4 py-3 text-right font-semibold text-gray-700">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${cart.map(item => `
                                <tr class="hover:bg-gray-50">
                                    <td class="border border-gray-300 px-4 py-3">${item.name}</td>
                                    <td class="border border-gray-300 px-4 py-3 text-center">${item.quantity}</td>
                                    <td class="border border-gray-300 px-4 py-3 text-right">₹${item.unit_price.toFixed(2)}</td>
                                    <td class="border border-gray-300 px-4 py-3 text-right font-semibold">₹${(item.quantity * item.unit_price).toFixed(2)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Summary Section -->
            <div class="p-6 bg-gray-50 border-t border-gray-200">
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <h3 class="font-semibold text-gray-700 mb-3">Payment Summary</h3>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Subtotal:</span>
                                <span class="font-medium">₹${total.toFixed(2)}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Discount:</span>
                                <span class="font-medium text-red-600">-₹${discount.toFixed(2)}</span>
                            </div>
                            <div class="flex justify-between text-lg font-bold">
                                <span class="text-gray-800">Net Payable:</span>
                                <span class="text-blue-600">₹${(total - discount).toFixed(2)}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Paid Amount:</span>
                                <span class="font-medium">₹${paid.toFixed(2)}</span>
                            </div>
                            <div class="flex justify-between text-lg font-bold">
                                <span class="text-gray-800">Balance:</span>
                                <span class="${balance >= 0 ? 'text-green-600' : 'text-red-600'}">₹${balance.toFixed(2)}</span>
                            </div>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="inline-block">
                            <h3 class="font-semibold text-gray-700 mb-3">Payment Status</h3>
                            <div class="mb-4">
                                <span class="px-4 py-2 rounded-full text-sm font-medium ${
                                    status === 'Paid' 
                                    ? 'bg-green-100 text-green-800' 
                                    : 'bg-yellow-100 text-yellow-800'
                                }">
                                    ${status}
                                </span>
                            </div>
                            <div class="text-sm text-gray-500">
                                <p>Thank you for your business!</p>
                                <p>Visit us again soon</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="bg-gray-800 text-white p-4 text-center">
                <p class="text-sm"> 2026 Manzar Computer POS System</p>
                <p class="text-xs text-gray-400">All prices are in Indian Rupees (₹)</p>
            </div>
        </div>
    `;
    
    // Create a modal for bill display and sharing
    const billModal = document.createElement('div');
    billModal.className = 'fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4';
    billModal.innerHTML = `
        <div class="bg-white rounded-xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white p-4 rounded-t-xl flex justify-between items-center">
                <h2 class="text-xl font-bold">Invoice #${saleId}</h2>
                <button onclick="this.closest('.fixed').remove()" class="text-white/80 hover:text-white transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <!-- Bill Content -->
            <div class="p-0">
                ${billContent}
            </div>
            
            <!-- Action Buttons -->
            <div class="bg-gray-50 p-4 rounded-b-xl border-t border-gray-200">
                <div class="flex flex-wrap gap-3 justify-center">
                    <!-- Print Options -->
                    <div class="flex gap-2">
                        <button onclick="printBill('thermal', ${saleId})" 
                                class="px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg transition flex items-center space-x-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17H9m0 0V7m0 10v-10m8 10h-8m8 0V7m0 10l-3-3m3 3l-3-3"></path>
                            </svg>
                            <span>Thermal Print</span>
                        </button>
                        
                        <button onclick="printBill('a4', ${saleId})" 
                                class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg transition flex items-center space-x-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17H9m0 0V7m0 10v-10m8 10h-8m8 0V7m0 10l-3-3m3 3l-3-3"></path>
                            </svg>
                            <span>A4 Print</span>
                        </button>
                        
                        <button onclick="printBill('pos', ${saleId})" 
                                class="px-4 py-2 bg-purple-500 hover:bg-purple-600 text-white rounded-lg transition flex items-center space-x-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17H9m0 0V7m0 10v-10m8 10h-8m8 0V7m0 10l-3-3m3 3l-3-3"></path>
                            </svg>
                            <span>POS Print</span>
                        </button>
                    </div>
                    
                    <!-- Share Options -->
                    <div class="flex gap-2">
                        <button onclick="downloadBill('pdf', ${saleId})" 
                                class="px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded-lg transition flex items-center space-x-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l-3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <span>Download PDF</span>
                        </button>
                        
                        <button onclick="shareBill(${saleId})" 
                                class="px-4 py-2 bg-indigo-500 hover:bg-indigo-600 text-white rounded-lg transition flex items-center space-x-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m9.032 4.026a9.001 9.001 0 01-7.432 0m9.032-4.026A9.001 9.001 0 0112 3c-4.474 0-8.268 3.12-9.032 7.326m0 0A9.001 9.001 0 0012 21c4.474 0 8.268-3.12 9.032-7.326"></path>
                            </svg>
                            <span>Share</span>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }
    
    // Create print window
    const printWindow = window.open('', '_blank', 'width=800,height=600');

// Print bill
function printBill(billContent) {
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>Print Bill</title>
                <style>
                    body { font-family: monospace; margin: 20px; }
                    pre { white-space: pre-wrap; }
                </style>
            </head>
            <body>
                <pre>${billContent}</pre>
            </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

// Share bill on WhatsApp
function shareBillOnWhatsApp(saleId, total, paid, discount, balance, status) {
    const message = `🧾 *MANZAR COMPUTER SYSTEMS* 🧾
        
📋 Invoice #: ${saleId}
📅 Date: ${new Date().toLocaleDateString()}
⏰ Time: ${new Date().toLocaleTimeString()}

💰 Total Amount: ₹${total.toFixed(2)}
🎯 Discount: ₹${discount.toFixed(2)}
💳 Net Payable: ₹${(total - discount).toFixed(2)}
💵 Paid: ₹${paid.toFixed(2)}
⚖️ Balance: ₹${balance.toFixed(2)}
📊 Status: ${status}

Thank you for your purchase! 🙏
Visit Again! 🛍️`;
    
    const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank');
}

// Show out of stock warning
function showOutOfStockWarning() {
    showNotification('This product is out of stock and cannot be added to cart', 'error');
}

// Add to cart with stock validation and dropdown closing
function addToCart(productId, name, code, price, stock) {
    // Hide the dropdown after selection
    document.getElementById('searchResults').style.display = 'none';
    
    // Clear the search input
    document.getElementById('productSearch').value = '';
    
    // Check if product already exists in cart
    const existingItem = cart.find(item => item.product_id == productId);
    
    if (existingItem) {
        // If product exists, increment quantity
        if (existingItem.quantity < stock) {
            existingItem.quantity++;
            showNotification('Product quantity updated', 'success');
        } else {
            showNotification('Insufficient stock available', 'error');
        }
    } else {
        // Add new item to cart
        const newItem = {
            product_id: productId,
            name: name,
            code: code,
            unit_price: price,
            quantity: 1,
            available_stock: stock
        };
        cart.push(newItem);
        showNotification('Product added to cart', 'success');
    }
    
    // Update displays
    updateCartDisplay();
    triggerPaymentUpdate();
}

// Update quantity
function updateQuantity(index, newQuantity) {
    const quantity = parseInt(newQuantity);
    if (quantity <= 0 || quantity > cart[index].available_stock) {
        showNotification('Invalid quantity', 'error');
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
    if (confirm('Are you sure you want to clear the cart?')) {
        cart = [];
        updateCartDisplay();
        triggerPaymentUpdate();
    }
}

// Update payment summary with real-time calculations
function updatePaymentSummary() {
    console.log('🔄 Updating payment summary...');
    console.log('Cart items:', cart);
    
    // Calculate Total Amount (sum of all item subtotals)
    const totalAmount = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    console.log('💰 Total Amount calculated:', totalAmount);
    
    // Get Discount value
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    console.log('🏷️ Discount:', discount);
    
    // Calculate Net Payable (Total Amount - Discount)
    const netPayable = totalAmount - discount;
    console.log('💳 Net Payable:', netPayable);
    
    // Get Amount Paid field
    const paidAmountField = document.getElementById('paidAmount');
    const currentPaidAmount = parseFloat(paidAmountField.value) || 0;
    
    // Auto-fill paid amount with net payable only if:
    // 1. Cart is not empty
    // 2. Paid amount is 0 OR
    // 3. User hasn't manually changed the field (manuallyChanged flag is not set)
    if (cart.length > 0 && (currentPaidAmount === 0 || !paidAmountField.dataset.manuallyChanged)) {
        paidAmountField.value = netPayable.toFixed(2);
        paidAmountField.dataset.previousTotal = netPayable.toFixed(2);
        // Clear manually changed flag when we auto-fill
        delete paidAmountField.dataset.manuallyChanged;
        console.log('✅ Auto-filled paid amount:', netPayable.toFixed(2));
    }
    
    // Get final Amount Paid (after potential auto-fill)
    const finalPaidAmount = parseFloat(paidAmountField.value) || 0;
    
    // Calculate Balance (Amount Paid - Net Payable)
    const balance = finalPaidAmount - netPayable;
    
    console.log('📊 Final values - Total:', totalAmount, 'Net Payable:', netPayable, 'Paid:', finalPaidAmount, 'Balance:', balance);
    
    // Update UI with calculated values
    const totalAmountElement = document.getElementById('totalAmount');
    const netPayableElement = document.getElementById('netPayable');
    const balanceElement = document.getElementById('balance');
    
    console.log('🎯 Elements found:', {
        totalAmountElement: !!totalAmountElement,
        netPayableElement: !!netPayableElement,
        balanceElement: !!balanceElement
    });
    
    if (totalAmountElement) {
        totalAmountElement.textContent = `₹${totalAmount.toFixed(2)}`;
        console.log('✅ Updated totalAmount element to:', `₹${totalAmount.toFixed(2)}`);
    }
    if (netPayableElement) {
        netPayableElement.textContent = `₹${netPayable.toFixed(2)}`;
        console.log('✅ Updated netPayable element to:', `₹${netPayable.toFixed(2)}`);
    }
    if (balanceElement) {
        balanceElement.textContent = `₹${balance.toFixed(2)}`;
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
        // Clear flags when cart is empty
        delete paidAmountField.dataset.manuallyChanged;
        delete paidAmountField.dataset.previousTotal;
    }
}

// Search customers
function searchCustomers(query) {
    console.log('Searching customers for:', query);
    fetch('sale.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=get_customers&search=${encodeURIComponent(query)}`
    })
    .then(response => {
        console.log('Customer search response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Customer search data:', data);
        if (data.success) {
            displayCustomerResults(data.customers);
        } else {
            console.error('Customer search failed:', data.message);
            showNotification('Customer search failed: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Customer search error:', error);
        showNotification('Network error during customer search', 'error');
    });
}

// Display customer results
function displayCustomerResults(customers) {
    const container = document.getElementById('customerResults');
    if (customers.length === 0) {
        container.innerHTML = '<p class="text-slate-400 text-sm">No customers found</p>';
        return;
    }

    container.innerHTML = customers.map(customer => `
        <div onclick="selectCustomer(${customer.id}, '${customer.name}', '${customer.phone}')" 
             class="p-3 bg-slate-50 border border-slate-200 rounded-lg hover:bg-slate-100 cursor-pointer transition">
            <p class="font-medium text-slate-900">${customer.name}</p>
            <p class="text-sm text-slate-500">${customer.phone}</p>
        </div>
    `).join('');
}

// Select customer and store ID in hidden field
function selectCustomer(id, name, phone) {
    selectedCustomer = { id, name, phone };
    
    // Hide the dropdown after selection
    document.getElementById('customerResults').style.display = 'none';
    
    // Fill the search input with selected customer name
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
    
    fetch('sale.php', {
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

    const formData = new FormData();
    formData.append('action', 'finalize_sale');
    formData.append('customer_id', selectedCustomer ? selectedCustomer.id : '');
    formData.append('total_amount', total);
    formData.append('discount', discount);
    formData.append('paid_amount', paid);
    formData.append('payment_method', getPaymentMethod());
    formData.append('cart_items', JSON.stringify(cart));
    
    fetch('sale.php', {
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
            
            // Redirect to invoice page immediately
            window.location.href = `invoices.php`;
            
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

// Generate receipt
function generateReceipt(saleId, total, paid, discount = 0, balance = 0, paymentStatus = 'Paid') {
    const customerName = selectedCustomer ? selectedCustomer.name : 'Walk-in Customer';
    const customerPhone = selectedCustomer ? selectedCustomer.phone : 'N/A';
    const date = new Date().toLocaleDateString();
    const time = new Date().toLocaleTimeString();
    
    const receiptContent = `
        <div class="text-center mb-4">
            <h2 class="text-xl font-bold">MANZAR COMPUTER</h2>
            <p class="text-sm">Computer & Electronics Shop</p>
            <p class="text-xs">Phone: +91 XXXXX XXXXX</p>
            <p class="text-xs">GST: XXXXXXXXXX</p>
        </div>
        
        <div class="border-t border-b border-gray-300 py-2 mb-4">
            <p class="text-sm"><strong>Invoice:</strong> #${saleId}</p>
            <p class="text-sm"><strong>Date:</strong> ${date}</p>
            <p class="text-sm"><strong>Time:</strong> ${time}</p>
            <p class="text-sm"><strong>Customer:</strong> ${customerName}</p>
            ${customerPhone !== 'N/A' ? `<p class="text-sm"><strong>Phone:</strong> ${customerPhone}</p>` : ''}
        </div>
        
        <table class="w-full mb-4">
            <thead>
                <tr class="border-b">
                    <th class="text-left text-sm">Item</th>
                    <th class="text-center text-sm">Qty</th>
                    <th class="text-right text-sm">Price</th>
                    <th class="text-right text-sm">Total</th>
                </tr>
            </thead>
            <tbody>
                ${cart.map(item => `
                    <tr class="border-b">
                        <td class="text-xs py-1">${item.name.substring(0, 20)}</td>
                        <td class="text-center text-xs py-1">${item.quantity}</td>
                        <td class="text-right text-xs py-1">₹${item.unit_price}</td>
                        <td class="text-right text-xs py-1">₹${(item.unit_price * item.quantity).toFixed(2)}</td>
                    </tr>
                `).join('')}
            </tbody>
        </table>
        
        <div class="border-t pt-2">
            <div class="flex justify-between text-sm">
                <span><strong>Total:</strong></span>
                <span>₹${total.toFixed(2)}</span>
            </div>
            ${discount > 0 ? `
            <div class="flex justify-between text-sm">
                <span><strong>Discount:</strong></span>
                <span>-₹${discount.toFixed(2)}</span>
            </div>
            ` : ''}
            <div class="flex justify-between text-sm">
                <span><strong>Paid:</strong></span>
                <span>₹${paid.toFixed(2)}</span>
            </div>
            <div class="flex justify-between text-sm font-bold">
                <span><strong>Balance:</strong></span>
                <span>₹${balance.toFixed(2)}</span>
            </div>
            <div class="text-center mt-3">
                <span class="px-3 py-1 rounded-full text-xs font-medium ${
                    paymentStatus === 'Paid' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
                }">
                    ${paymentStatus}
                </span>
            </div>
        </div>
        
        <div class="text-center mt-4 text-xs">
            <p>Thank you for your purchase!</p>
            <p>Visit Again</p>
            <p class="mt-2 text-xs">** This is a computer generated receipt **</p>
        </div>
    `;
    
    document.getElementById('receiptContent').innerHTML = receiptContent;
    document.getElementById('receiptModal').classList.remove('hidden');
    
    // Auto-print after 1 second (optional)
    setTimeout(() => {
        // Uncomment the next line to auto-print receipts
        // window.print();
    }, 1000);
}

// Print receipt
function printReceipt() {
    window.print();
}

// Close receipt modal
function closeReceiptModal() {
    document.getElementById('receiptModal').classList.add('hidden');
}

// Share via WhatsApp
function shareWhatsApp() {
    if (!currentSaleId) {
        showNotification('No sale to share', 'error');
        return;
    }
    
    const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
    const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    const balance = total - paid;
    const customerName = selectedCustomer ? selectedCustomer.name : 'Walk-in Customer';
    
    const message = `*MANZAR COMPUTER - INVOICE*\n` +
                  `Invoice #: ${currentSaleId}\n` +
                  `Customer: ${customerName}\n` +
                  `Date: ${new Date().toLocaleDateString()}\n\n` +
                  `Total Amount: ₹${total.toFixed(2)}\n` +
                  `Amount Paid: ₹${paid.toFixed(2)}\n` +
                  `Balance: ₹${balance.toFixed(2)}\n\n` +
                  `Thank you for your purchase!`;
    
    const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(message)}`;
    window.open(whatsappUrl, '_blank');
}

// Search customers with live typing
function searchCustomers(query) {
    if (query.length === 0) {
        document.getElementById('customerResults').innerHTML = '';
        return;
    }
    
    console.log('Searching customers for:', query);
    fetch('sale.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=get_customers&search=${encodeURIComponent(query)}`
    })
    .then(response => response.json())
    .then(data => {
        console.log('Customer search data:', data);
        if (data.success) {
            displayCustomerResults(data.customers);
        } else {
            console.error('Customer search failed:', data.message);
        }
    })
    .catch(error => {
        console.error('Customer search error:', error);
    });
}

// Display customer search results with better styling
function displayCustomerResults(customers) {
    const container = document.getElementById('customerResults');
    if (customers.length === 0) {
        container.innerHTML = '<div class="p-3 text-center text-slate-500 text-sm">No customers found</div>';
        return;
    }

    container.innerHTML = customers.map(customer => `
        <div onclick="selectCustomer(${customer.id}, '${customer.name.replace(/'/g, "\\'")}', '${customer.phone}')" 
             class="p-3 bg-white border border-slate-200 hover:bg-blue-50 cursor-pointer rounded-lg transition border mb-2">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                        <i data-lucide="user" class="w-4 h-4 text-blue-600"></i>
                    </div>
                    <div>
                        <div class="font-semibold text-slate-900">${customer.name}</div>
                        <div class="text-sm text-slate-600">${customer.phone}</div>
                    </div>
                </div>
                <button onclick="event.stopPropagation(); selectCustomer(${customer.id}, '${customer.name.replace(/'/g, "\\'")}', '${customer.phone}')" 
                        class="p-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    `).join('');
}

// Fetch today's sales
function fetchTodaySales() {
    fetch('sale.php', {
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

// Load recent sales (alias for fetchTodaySales)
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
            <td class="py-3 text-right text-slate-900">₹${parseFloat(sale.total_amount).toFixed(2)}</td>
            <td class="py-3 text-right text-slate-900">₹${parseFloat(sale.paid_amount).toFixed(2)}</td>
            <td class="py-3 text-right text-slate-900">₹${(parseFloat(sale.total_amount) - parseFloat(sale.paid_amount)).toFixed(2)}</td>
            <td class="py-3 text-center">
                <span class="px-2 py-1 rounded-full text-xs font-medium ${sale.payment_status === 'Paid' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'}">
                    ${sale.payment_status}
                </span>
            </td>
            <td class="py-3 text-slate-900">${sale.created_at}</td>
        </tr>
    `).join('');
}

// Simulate QR scan (for testing)
function simulateQRScan() {
    const mockQRData = {
        id: Math.floor(Math.random() * 100) + 1,
        name: "Mock Product " + Math.floor(Math.random() * 10),
        code: "QR" + Math.floor(Math.random() * 1000),
        price: (Math.random() * 1000 + 100).toFixed(2),
        stock: Math.floor(Math.random() * 50) + 1
    };
    
    addToCart(
        mockQRData.id,
        mockQRData.name,
        mockQRData.code,
        parseFloat(mockQRData.price),
        mockQRData.stock
    );
    
    showNotification('QR Code scanned successfully', 'success');
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-20 right-4 px-6 py-3 rounded-lg shadow-lg z-50 transform transition-all duration-300 ${
        type === 'success' ? 'bg-green-600' : 
        type === 'error' ? 'bg-red-600' : 'bg-blue-600'
    }`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Sidebar toggle for mobile
document.getElementById('sidebarToggle')?.addEventListener('click', function() {
    const sidebar = document.querySelector('aside');
    sidebar.classList.toggle('hidden');
    sidebar.classList.toggle('lg:block');
});

// Update date and time
function updateDateTime() {
    const now = new Date();
    const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit' };
    
    const dateElement = document.getElementById('currentDate');
    const timeElement = document.getElementById('currentTime');
    
    if (dateElement) dateElement.textContent = now.toLocaleDateString('en-US', dateOptions);
    if (timeElement) timeElement.textContent = now.toLocaleTimeString('en-US', timeOptions);
}
</script>

<style>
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
    }
    .thermal-print {
        width: 80mm;
        padding: 5mm;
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
