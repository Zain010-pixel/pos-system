<?php
// Standalone sale.php - no external dependencies

// Start session for login check
session_start();

// Simple login check (bypass for testing)
if (!isset($_SESSION['user_id'])) {
    // For testing, auto-login
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Admin';
}

// Direct PDO connection
try {
    $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    // Create database if it doesn't exist
    try {
        $conn = new PDO("mysql:host=localhost", "root", "");
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $conn->exec("CREATE DATABASE IF NOT EXISTS manzar_pos");
        $conn->exec("USE manzar_pos");
        
        // Create products table
        $conn->exec("CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            product_code VARCHAR(100) NOT NULL,
            sale_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            stock INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Create customers table
        $conn->exec("CREATE TABLE IF NOT EXISTS customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            address TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Create invoices table
        $conn->exec("CREATE TABLE IF NOT EXISTS invoices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT,
            total_amount DECIMAL(10,2) NOT NULL,
            discount DECIMAL(10,2) DEFAULT 0.00,
            paid_amount DECIMAL(10,2) NOT NULL,
            balance DECIMAL(10,2) DEFAULT 0.00,
            payment_status ENUM('Paid', 'Pending') DEFAULT 'Paid',
            payment_method VARCHAR(50) DEFAULT 'Cash',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id)
        )");
        
        // Create invoice_items table
        $conn->exec("CREATE TABLE IF NOT EXISTS invoice_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            total_price DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (invoice_id) REFERENCES invoices(id),
            FOREIGN KEY (product_id) REFERENCES products(id)
        )");
        
        // Insert sample data if needed
        $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
        if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
            $sampleProducts = [
                ['Laptop Pro 15"', 'LP001', 45000.00, 10],
                ['Wireless Mouse', 'WM001', 750.00, 25],
                ['Mechanical Keyboard', 'KB001', 2500.00, 15],
                ['USB-C Hub', 'HB001', 1200.00, 20],
                ['Monitor 24"', 'MN001', 8500.00, 8],
                ['Webcam HD', 'WC001', 1800.00, 12],
                ['Phone Stand', 'PS001', 350.00, 30],
                ['External SSD 1TB', 'SS001', 3500.00, 18]
            ];
            
            foreach ($sampleProducts as $product) {
                $stmt = $conn->prepare("INSERT INTO products (name, product_code, sale_price, stock) VALUES (?, ?, ?, ?)");
                $stmt->execute($product);
            }
        }
        
        // Insert sample customers if needed
        $stmt = $conn->query("SELECT COUNT(*) as count FROM customers");
        if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
            $sampleCustomers = [
                ['Asim Khan', '9876543210', '123 Main Street, City'],
                ['John Doe', '9876543211', '456 Park Avenue, City'],
                ['Jane Smith', '9876543212', '789 Oak Road, City']
            ];
            
            foreach ($sampleCustomers as $customer) {
                $stmt = $conn->prepare("INSERT INTO customers (name, phone, address) VALUES (?, ?, ?)");
                $stmt->execute($customer);
            }
        }
        
    } catch (Exception $e) {
        die("Database setup failed: " . $e->getMessage());
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'search_product':
            $search = $_POST['search'] ?? '';
            
            if (empty($search)) {
                $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock 
                                     FROM products 
                                     WHERE stock > 0 
                                     ORDER BY id DESC LIMIT 10");
                $stmt->execute();
            } else {
                $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock 
                                     FROM products 
                                     WHERE (name LIKE :search OR product_code LIKE :search) 
                                     AND stock > 0 
                                     ORDER BY name LIMIT 10");
                $searchParam = "%$search%";
                $stmt->bindParam(':search', $searchParam);
                $stmt->execute();
            }
            
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'products' => $products]);
            exit;
            
        case 'get_customers':
            $search = $_POST['search'] ?? '';
            
            if (empty($search)) {
                $stmt = $conn->prepare("SELECT id, name, phone FROM customers 
                                     ORDER BY id DESC LIMIT 10");
                $stmt->execute();
            } else {
                $stmt = $conn->prepare("SELECT id, name, phone FROM customers 
                                     WHERE name LIKE :search OR phone LIKE :search 
                                     ORDER BY name LIMIT 10");
                $searchParam = "%$search%";
                $stmt->bindParam(':search', $searchParam);
                $stmt->execute();
            }
            
            $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'customers' => $customers]);
            exit;
            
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
            
            $net_payable = $total_amount - $discount;
            $balance = $paid_amount - $net_payable;
            $payment_status = ($paid_amount >= $net_payable) ? 'Paid' : 'Pending';
            
            $conn->beginTransaction();
            
            try {
                // Create invoice
                $stmt = $conn->prepare("INSERT INTO invoices (customer_id, total_amount, discount, paid_amount, balance, payment_status, payment_method) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$customer_id, $total_amount, $discount, $paid_amount, $balance, $payment_status, $_POST['payment_method'] ?? 'Cash']);
                $invoice_id = $conn->lastInsertId();
                
                // Add invoice items
                foreach ($cart_items as $item) {
                    $total_price = $item['quantity'] * $item['unit_price'];
                    $stmt = $conn->prepare("INSERT INTO invoice_items (invoice_id, product_id, quantity, unit_price, total_price) 
                                          VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$invoice_id, $item['product_id'], $item['quantity'], $item['unit_price'], $total_price]);
                    
                    // Update stock
                    $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                    $stmt->execute([$item['quantity'], $item['product_id']]);
                }
                
                $conn->commit();
                echo json_encode(['success' => true, 'sale_id' => $invoice_id]);
                
            } catch (Exception $e) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
    }
}

// Start output buffering
ob_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sale - Manzar Computer POS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        .hover-glow:hover {
            box-shadow: 0 0 20px rgba(59, 130, 246, 0.3);
            border-color: rgba(59, 130, 246, 0.5);
        }
        
        .neon-border {
            position: relative;
            overflow: hidden;
        }
        
        .neon-border::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(45deg, #3b82f6, #06b6d4, #3b82f6);
            border-radius: inherit;
            z-index: -1;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .neon-border:hover::before {
            opacity: 1;
        }
        
        .aurora-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 25%, #f093fb 50%, #f5576c 75%, #4facfe 100%);
            opacity: 0.03;
            z-index: -1;
            pointer-events: none;
        }
        
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6, #06b6d4);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-50 min-h-screen">
    <!-- Aurora Background -->
    <div class="aurora-bg"></div>
    
    <!-- Main Content -->
    <div class="p-4">
        <!-- Page Header -->
        <div class="mb-6">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900 mb-2 flex items-center">
                        <!-- Manzar Computer Logo -->
                        <img src="logo-white-01.png" alt="Manzar Computer Logo" class="w-12 h-12 rounded-lg shadow-lg mr-4 object-contain">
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
        </div>
        
        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column - Product Search & Cart -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Product Search Section -->
                <div class="glass-card p-6">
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
                    
                    <!-- Product Search -->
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
                
                <!-- Customer Information -->
                <div class="glass-card p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-slate-900 flex items-center">
                            <div class="w-8 h-8 bg-green-600 text-white rounded-full flex items-center justify-center font-semibold mr-3">2</div>
                            Customer Information
                        </h3>
                    </div>
                    
                    <div class="mb-4">
                        <div style="position: relative;">
                            <input type="text" id="customerSearch" placeholder="👤 Search customers by name or phone..." 
                                   class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg pl-12 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 text-lg">
                            <i data-lucide="users" class="w-5 h-5 absolute left-4 top-3.5 text-slate-400"></i>
                        </div>
                        <div id="customerResults" style="margin-top: 8px; background: white; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-height: 200px; overflow-y: auto; display: none;">
                            <!-- Results will be populated here -->
                        </div>
                    </div>
                    
                    <input type="hidden" id="selectedCustomerId" value="">
                </div>
            </div>
            
            <!-- Right Column - Payment & Summary -->
            <div class="space-y-6">
                <!-- Payment Summary -->
                <div class="glass-card p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-slate-900 flex items-center">
                            <div class="w-8 h-8 bg-purple-600 text-white rounded-full flex items-center justify-center font-semibold mr-3">3</div>
                            Payment Summary
                        </h3>
                    </div>
                    
                    <div class="space-y-4">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Subtotal:</span>
                            <span id="subtotal" class="font-semibold">₹0.00</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Discount:</span>
                            <input type="number" id="discount" value="0" min="0" step="0.01" class="w-24 px-2 py-1 border border-slate-300 rounded text-right">
                        </div>
                        <div class="flex justify-between text-lg font-bold">
                            <span class="text-slate-900">Net Payable:</span>
                            <span id="netPayable" class="text-blue-600">₹0.00</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Paid Amount:</span>
                            <input type="number" id="paidAmount" value="0" min="0" step="0.01" class="w-24 px-2 py-1 border border-slate-300 rounded text-right">
                        </div>
                        <div class="flex justify-between text-lg font-bold">
                            <span class="text-slate-900">Balance:</span>
                            <span id="balance" class="text-green-600">₹0.00</span>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-slate-700 mb-2">Payment Method</label>
                        <select id="paymentMethod" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
                            <option value="Cash">Cash</option>
                            <option value="Card">Card</option>
                            <option value="UPI">UPI</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                
                <!-- Complete Sale Button -->
                <div class="glass-card p-6">
                    <button onclick="finalizeAndGenerateBill()" 
                            class="w-full py-4 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white rounded-lg transition font-bold text-lg flex items-center justify-center shadow-lg">
                        <i data-lucide="file-text" class="w-6 h-6 mr-2"></i>
                        Generate Bill & Complete Sale
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let cart = [];
        let selectedCustomer = null;
        let currentSaleId = null;

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            lucide.createIcons();
            setupEventListeners();
            updateCartDisplay();
            triggerPaymentUpdate();
            updateDateTime();
            
            // Update time every second
            setInterval(updateDateTime, 1000);
        });

        // Setup event listeners
        function setupEventListeners() {
            // Product search
            const productSearchInput = document.getElementById('productSearch');
            productSearchInput.addEventListener('input', function(e) {
                const query = e.target.value.trim();
                searchProducts(query);
            });
            
            productSearchInput.addEventListener('focus', function() {
                searchProducts(''); // Show recent products
            });
            
            // Customer search
            const customerSearchInput = document.getElementById('customerSearch');
            customerSearchInput.addEventListener('input', function(e) {
                const query = e.target.value.trim();
                if (query.length > 0) {
                    searchCustomersSimple(query);
                } else {
                    document.getElementById('customerResults').style.display = 'none';
                }
            });
            
            customerSearchInput.addEventListener('focus', function() {
                searchCustomersSimple(''); // Show recent customers
            });
            
            // Payment inputs
            document.getElementById('discount').addEventListener('input', triggerPaymentUpdate);
            document.getElementById('paidAmount').addEventListener('input', triggerPaymentUpdate);
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', function(e) {
                const productSearch = document.getElementById('productSearch');
                const productResults = document.getElementById('searchResults');
                const customerSearch = document.getElementById('customerSearch');
                const customerResults = document.getElementById('customerResults');
                
                if (!productSearch.contains(e.target) && !productResults.contains(e.target)) {
                    productResults.style.display = 'none';
                }
                
                if (!customerSearch.contains(e.target) && !customerResults.contains(e.target)) {
                    customerResults.style.display = 'none';
                }
            });
        }

        // Search products
        function searchProducts(query) {
            const resultsContainer = document.getElementById('searchResults');
            
            if (query.length === 0) {
                resultsContainer.style.display = 'none';
                return;
            }
            
            fetch('sale.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=search_product&search=${encodeURIComponent(query)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displaySearchResults(data.products);
                    resultsContainer.style.display = 'block';
                } else {
                    console.error('Product search failed:', data.message);
                }
            })
            .catch(error => {
                console.error('Product search error:', error);
            });
        }

        // Display search results
        function displaySearchResults(products) {
            const container = document.getElementById('searchResults');
            
            if (products.length === 0) {
                container.innerHTML = '<div style="padding: 12px 16px; text-align: center; color: #64748b; font-size: 14px;">No products found</div>';
                return;
            }

            container.innerHTML = products.map(product => `
                <div onclick="addToCart(${product.id}, '${product.name.replace(/'/g, "\\'")}', '${product.product_code}', ${product.sale_price}, ${product.stock})" 
                     style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; cursor: pointer; transition: background-color 0.2s;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div style="flex: 1;">
                            <div style="font-weight: 500; color: #1e293b;">${product.name}</div>
                            <div style="font-size: 14px; color: #64748b; margin-top: 4px;">
                                ${product.product_code} • Stock: ${product.stock}
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-weight: 600; color: #1e293b;">₹${product.sale_price}</div>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        // Simple customer search
        function searchCustomersSimple(query) {
            const resultsContainer = document.getElementById('customerResults');
            
            fetch('sale.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=get_customers&search=${encodeURIComponent(query)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayCustomerResults(data.customers);
                    resultsContainer.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Customer search error:', error);
            });
        }

        // Display customer results
        function displayCustomerResults(customers) {
            const container = document.getElementById('customerResults');
            
            if (customers.length === 0) {
                container.innerHTML = '<div style="padding: 12px 16px; text-align: center; color: #64748b; font-size: 14px;">No customers found</div>';
                return;
            }

            container.innerHTML = customers.map(customer => `
                <div onclick="selectCustomer(${customer.id}, '${customer.name}', '${customer.phone}')" 
                     style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; cursor: pointer; transition: background-color 0.2s;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <div style="font-weight: 500; color: #1e293b;">${customer.name}</div>
                            <div style="font-size: 14px; color: #64748b;">${customer.phone}</div>
                        </div>
                    </div>
                </div>
            `).join('');
        }

        // Select customer
        function selectCustomer(id, name, phone) {
            selectedCustomer = { id, name, phone };
            document.getElementById('selectedCustomerId').value = id;
            document.getElementById('customerSearch').value = name;
            document.getElementById('customerResults').style.display = 'none';
        }

        // Add to cart
        function addToCart(productId, name, code, price, stock) {
            document.getElementById('searchResults').style.display = 'none';
            document.getElementById('productSearch').value = '';
            
            const existingItem = cart.find(item => item.product_id == productId);
            
            if (existingItem) {
                if (existingItem.quantity < stock) {
                    existingItem.quantity++;
                } else {
                    alert('Insufficient stock available');
                }
            } else {
                cart.push({
                    product_id: productId,
                    name: name,
                    code: code,
                    unit_price: price,
                    quantity: 1
                });
            }
            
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
            } else {
                emptyCart.style.display = 'none';
                cartCount.textContent = cart.length;
                
                tbody.innerHTML = cart.map(item => `
                    <tr>
                        <td class="py-3">${item.name}</td>
                        <td class="py-3">${item.code}</td>
                        <td class="py-3 text-right">₹${item.unit_price.toFixed(2)}</td>
                        <td class="py-3 text-center">
                            <input type="number" value="${item.quantity}" min="1" onchange="updateQuantity(${item.product_id}, this.value)" 
                                   class="w-16 px-2 py-1 border border-slate-300 rounded text-center">
                        </td>
                        <td class="py-3 text-right font-semibold">₹${(item.quantity * item.unit_price).toFixed(2)}</td>
                        <td class="py-3 text-center">
                            <button onclick="removeFromCart(${item.product_id})" 
                                    class="bg-red-100 hover:bg-red-200 text-red-600 border border-red-300 rounded-lg p-2 transition-all duration-200">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </td>
                    </tr>
                `).join('');
                
                // Re-initialize icons
                lucide.createIcons();
            }
        }

        // Update quantity
        function updateQuantity(productId, quantity) {
            const item = cart.find(item => item.product_id == productId);
            if (item && quantity > 0) {
                item.quantity = parseInt(quantity);
                updateCartDisplay();
                triggerPaymentUpdate();
            }
        }

        // Remove from cart
        function removeFromCart(productId) {
            cart = cart.filter(item => item.product_id != productId);
            updateCartDisplay();
            triggerPaymentUpdate();
        }

        // Calculate totals
        function calculateCartTotals() {
            return cart.reduce((total, item) => total + (item.quantity * item.unit_price), 0);
        }

        // Trigger payment update
        function triggerPaymentUpdate() {
            const total = calculateCartTotals();
            const discount = parseFloat(document.getElementById('discount').value) || 0;
            const netPayable = total - discount;
            const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
            const balance = paidAmount - netPayable;
            
            document.getElementById('subtotal').textContent = `₹${total.toFixed(2)}`;
            document.getElementById('netPayable').textContent = `₹${netPayable.toFixed(2)}`;
            document.getElementById('balance').textContent = `₹${balance.toFixed(2)}`;
            
            // Update balance color
            const balanceElement = document.getElementById('balance');
            if (balance >= 0) {
                balanceElement.className = 'text-green-600';
            } else {
                balanceElement.className = 'text-red-600';
            }
        }

        // Finalize sale
        function finalizeAndGenerateBill() {
            if (cart.length === 0) {
                alert('Cart is empty');
                return;
            }

            const totalAmount = calculateCartTotals();
            const discount = parseFloat(document.getElementById('discount').value) || 0;
            const netPayable = totalAmount - discount;
            const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
            const paymentMethod = document.getElementById('paymentMethod').value;
            const customerId = document.getElementById('selectedCustomerId').value || null;

            if (paidAmount < 0) {
                alert('Invalid paid amount');
                return;
            }

            const balance = paidAmount - netPayable;
            const paymentStatus = balance >= 0 ? 'Paid' : 'Pending';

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

            fetch('sale.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Sale completed successfully! Invoice #' + data.sale_id);
                    resetAfterSale();
                } else {
                    alert('Sale failed: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Sale error:', error);
                alert('Network error occurred during sale');
            });
        }

        // Reset after sale
        function resetAfterSale() {
            cart = [];
            selectedCustomer = null;
            document.getElementById('selectedCustomerId').value = '';
            document.getElementById('customerSearch').value = '';
            document.getElementById('discount').value = '0';
            document.getElementById('paidAmount').value = '0';
            document.getElementById('productSearch').value = '';
            document.getElementById('searchResults').innerHTML = '';
            
            updateCartDisplay();
            triggerPaymentUpdate();
        }

        // Update date and time
        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit' };
            
            document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', dateOptions);
            document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', timeOptions);
        }
    </script>
</body>
</html>
