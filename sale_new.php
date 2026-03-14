<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    switch ($action) {
        case 'search_product':
            $search = $_POST['search'] ?? '';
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
            echo json_encode(['success' => true, 'products' => $products]);
            exit;
            
        case 'finalize_sale':
            $customer_id = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
            $total_amount = floatval($_POST['total_amount']);
            $discount = floatval($_POST['discount'] ?? 0);
            $paid_amount = floatval($_POST['paid_amount']);
            $payment_method = $_POST['payment_method'] ?? 'Cash';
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
                
                $sale_query = "INSERT INTO sales (customer_id, total_amount, discount, paid_amount, balance, payment_status, payment_method, created_at) 
                              VALUES (:customer_id, :total_amount, :discount, :paid_amount, :balance, :payment_status, :payment_method, NOW())";
                $sale_stmt = $conn->prepare($sale_query);
                $sale_stmt->bindParam(':customer_id', $customer_id);
                $sale_stmt->bindParam(':total_amount', $total_amount);
                $sale_stmt->bindParam(':discount', $discount);
                $sale_stmt->bindParam(':paid_amount', $paid_amount);
                $sale_stmt->bindParam(':balance', $balance);
                $sale_stmt->bindParam(':payment_status', $payment_status);
                $sale_stmt->bindParam(':payment_method', $payment_method);
                $sale_stmt->execute();
                $sale_id = $conn->lastInsertId();
                
                foreach ($cart_items as $item) {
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
                    
                    $update_query = "UPDATE products SET stock = stock - :quantity WHERE id = :product_id";
                    $update_stmt = $conn->prepare($update_query);
                    $update_stmt->bindParam(':quantity', $item['quantity']);
                    $update_stmt->bindParam(':product_id', $item['product_id']);
                    $update_stmt->execute();
                }
                
                if ($customer_id) {
                    $update_customer_query = "UPDATE customers SET total_spent = total_spent + :net_payable WHERE id = :customer_id";
                    $update_customer_stmt = $conn->prepare($update_customer_query);
                    $update_customer_stmt->bindParam(':net_payable', $net_payable);
                    $update_customer_stmt->bindParam(':customer_id', $customer_id);
                    $update_customer_stmt->execute();
                }
                
                $conn->commit();
                echo json_encode([
                    'success' => true, 
                    'sale_id' => $sale_id,
                    'message' => 'Sale completed successfully',
                    'net_payable' => $net_payable,
                    'balance' => $balance,
                    'payment_status' => $payment_status,
                    'payment_method' => $payment_method
                ]);
                
            } catch (Exception $e) {
                $conn->rollback();
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            }
            exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manzar POS - Professional Point of Sale</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card-shadow { box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        .scanner-active { animation: pulse 2s infinite; }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.5; } 100% { opacity: 1; } }
        .receipt-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 1000; }
        .receipt-content { background: white; color: black; max-width: 400px; margin: 50px auto; padding: 20px; border-radius: 10px; font-family: 'Courier New', monospace; }
        @media print { body * { visibility: hidden; } .receipt-content, .receipt-content * { visibility: visible; } .receipt-content { position: absolute; left: 0; top: 0; } }
    </style>
</head>
<body class="bg-gray-100">
    <header class="gradient-bg text-white shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold">🏪 Manzar Computer POS</h1>
                    <p class="text-sm opacity-90">Professional Point of Sale System</p>
                </div>
                <div class="text-right">
                    <div id="liveClock" class="text-xl font-mono"></div>
                    <div id="currentDate" class="text-sm"></div>
                </div>
            </div>
        </div>
    </header>

    <main class="container mx-auto px-4 py-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <!-- Scanner Section -->
                <div class="bg-white rounded-xl card-shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xl font-bold text-gray-800 flex items-center">
                            <i data-lucide="camera" class="w-6 h-6 mr-2 text-green-600"></i>
                            QR/Barcode Scanner
                        </h2>
                        <div class="flex items-center">
                            <div id="scannerStatus" class="w-3 h-3 bg-green-500 rounded-full scanner-active mr-2"></div>
                            <span class="text-sm text-green-600 font-medium">Active</span>
                        </div>
                    </div>
                    <div class="bg-gradient-to-r from-blue-50 to-green-50 rounded-lg p-6 text-center border-2 border-dashed border-blue-300">
                        <i data-lucide="scan" class="w-20 h-20 mx-auto mb-4 text-blue-600"></i>
                        <p class="text-lg font-medium text-gray-700 mb-2">Scanner Ready</p>
                        <p class="text-sm text-gray-600">Scan QR codes or barcodes to add products</p>
                        <p class="text-xs text-gray-500 mt-2">Press Ctrl+Q to test scan</p>
                    </div>
                </div>

                <!-- Manual Search -->
                <div class="bg-white rounded-xl card-shadow p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i data-lucide="search" class="w-6 h-6 mr-2 text-blue-600"></i>
                        Manual Product Search
                    </h2>
                    <div class="relative mb-4">
                        <input type="text" id="productSearch" placeholder="Search products by name or code..." 
                               class="w-full px-4 py-3 pr-12 border-2 border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-lg">
                        <i data-lucide="search" class="w-6 h-6 absolute right-4 top-3.5 text-gray-400"></i>
                    </div>
                    <div id="searchResults" class="space-y-2 max-h-60 overflow-y-auto"></div>
                </div>

                <!-- Shopping Cart -->
                <div class="bg-white rounded-xl card-shadow p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-bold text-gray-800 flex items-center">
                            <i data-lucide="shopping-cart" class="w-6 h-6 mr-2 text-purple-600"></i>
                            Shopping Cart
                        </h2>
                        <span id="cartCount" class="bg-purple-600 text-white px-3 py-1 rounded-full text-sm font-bold">0</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="text-left py-3 px-4 text-gray-700 font-semibold">Product</th>
                                    <th class="text-left py-3 px-4 text-gray-700 font-semibold">Code</th>
                                    <th class="text-right py-3 px-4 text-gray-700 font-semibold">Price</th>
                                    <th class="text-center py-3 px-4 text-gray-700 font-semibold">Qty</th>
                                    <th class="text-right py-3 px-4 text-gray-700 font-semibold">Subtotal</th>
                                    <th class="text-center py-3 px-4 text-gray-700 font-semibold">Action</th>
                                </tr>
                            </thead>
                            <tbody id="cartTable"></tbody>
                        </table>
                        <div id="emptyCart" class="text-center py-12 text-gray-400">
                            <i data-lucide="shopping-cart" class="w-16 h-16 mx-auto mb-4"></i>
                            <p class="text-lg">Your cart is empty</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Section -->
            <div class="space-y-6">
                <!-- Customer Info -->
                <div class="bg-white rounded-xl card-shadow p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i data-lucide="users" class="w-6 h-6 mr-2 text-indigo-600"></i>
                        Customer Information
                    </h2>
                    <div class="space-y-4">
                        <input type="hidden" id="selectedCustomerId" value="">
                        <div class="relative">
                            <input type="text" id="customerSearch" placeholder="Search customer..." 
                                   class="w-full px-4 py-3 pr-12 border-2 border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <i data-lucide="users" class="w-6 h-6 absolute right-4 top-3.5 text-gray-400"></i>
                        </div>
                        <div id="customerResults" class="space-y-2 max-h-40 overflow-y-auto"></div>
                        <div id="selectedCustomerInfo" class="hidden bg-indigo-50 p-4 rounded-lg">
                            <p class="font-semibold text-indigo-800">Selected: <span id="selectedCustomerName"></span></p>
                        </div>
                    </div>
                </div>

                <!-- Payment Summary -->
                <div class="bg-white rounded-xl card-shadow p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i data-lucide="credit-card" class="w-6 h-6 mr-2 text-green-600"></i>
                        Payment Summary
                    </h2>
                    <div class="space-y-4">
                        <div class="flex justify-between">
                            <span class="text-gray-700">Total:</span>
                            <span id="total" class="text-xl font-bold text-green-600">₹0.00</span>
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-2">Payment Method:</label>
                            <select id="paymentMethod" class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg">
                                <option value="Cash">Cash</option>
                                <option value="Card">Card</option>
                                <option value="UPI">UPI</option>
                            </select>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-700">Amount Paid:</span>
                            <input type="number" id="paidAmount" class="w-32 px-3 py-2 border-2 border-gray-300 rounded-lg text-right text-lg" value="0">
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-700">Balance:</span>
                            <span id="balance" class="text-xl font-bold text-red-600">₹0.00</span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="space-y-3">
                    <button onclick="confirmSale()" class="w-full py-4 bg-green-600 hover:bg-green-700 text-white rounded-lg font-bold text-lg">
                        <i data-lucide="check-circle" class="w-6 h-6 inline mr-2"></i>
                        Confirm Sale
                    </button>
                    <button onclick="clearCart()" class="w-full py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg">
                        <i data-lucide="trash-2" class="w-5 h-5 inline mr-2"></i>
                        Clear Cart
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- Receipt Modal -->
    <div id="receiptModal" class="receipt-modal">
        <div class="receipt-content" id="receiptContent"></div>
        <div class="text-center mt-3">
            <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg mr-2">
                <i data-lucide="printer" class="w-5 h-5 inline mr-2"></i>
                Print
            </button>
            <button onclick="shareWhatsApp()" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg">
                <i data-lucide="message-circle" class="w-5 h-5 inline mr-2"></i>
                WhatsApp
            </button>
        </div>
    </div>
</body>

<script>
    let cart = [];
    let selectedCustomer = null;
    let currentSaleId = null;

    function initializeClock() {
        function updateClock() {
            const now = new Date();
            document.getElementById('liveClock').textContent = now.toLocaleTimeString();
            document.getElementById('currentDate').textContent = now.toLocaleDateString();
        }
        updateClock();
        setInterval(updateClock, 1000);
    }

    function setupEventListeners() {
        document.getElementById('productSearch').addEventListener('input', function(e) {
            if (e.target.value.length > 1) {
                searchProducts(e.target.value);
            } else {
                document.getElementById('searchResults').innerHTML = '';
            }
        });

        document.getElementById('customerSearch').addEventListener('input', function(e) {
            if (e.target.value.length > 1) {
                searchCustomers(e.target.value);
            } else {
                document.getElementById('customerResults').innerHTML = '';
            }
        });

        document.getElementById('paidAmount').addEventListener('input', updatePaymentSummary);
        
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'q') {
                simulateQRScan();
            }
        });
    }

    function searchProducts(query) {
        fetch('sale.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=search_product&search=${encodeURIComponent(query)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySearchResults(data.products);
            }
        });
    }

    function displaySearchResults(products) {
        const container = document.getElementById('searchResults');
        if (products.length === 0) {
            container.innerHTML = '<p class="text-gray-400 text-center py-4">No products found</p>';
            return;
        }

        container.innerHTML = products.map(product => `
            <div onclick="addToCart(${product.id}, '${product.name.replace(/'/g, "\\'")}', '${product.product_code}', ${product.sale_price}, ${product.stock})" 
                 class="p-4 bg-green-50 border-2 border-green-200 rounded-lg hover:bg-green-100 cursor-pointer mb-2">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="font-semibold text-gray-900">${product.name}</p>
                        <p class="text-sm text-gray-600">${product.product_code}</p>
                        <p class="text-sm text-green-600">Stock: ${product.stock}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold text-lg text-gray-900">₹${product.sale_price}</p>
                    </div>
                </div>
            </div>
        `).join('');
    }

    function addToCart(productId, name, code, price, stock) {
        const existingItem = cart.find(item => item.product_id == productId);
        
        if (existingItem) {
            if (existingItem.quantity < stock) {
                existingItem.quantity++;
            }
        } else {
            cart.push({ product_id: productId, name, code, unit_price: price, quantity: 1, available_stock: stock });
        }
        
        updateCartDisplay();
        updatePaymentSummary();
        
        document.getElementById('searchResults').innerHTML = '';
        document.getElementById('productSearch').value = '';
    }

    function updateCartDisplay() {
        const tbody = document.getElementById('cartTable');
        const emptyCart = document.getElementById('emptyCart');
        
        if (cart.length === 0) {
            tbody.innerHTML = '';
            emptyCart.style.display = 'block';
            document.getElementById('cartCount').textContent = '0';
            return;
        }
        
        emptyCart.style.display = 'none';
        document.getElementById('cartCount').textContent = cart.reduce((sum, item) => sum + item.quantity, 0);
        
        tbody.innerHTML = cart.map((item, index) => {
            const subtotal = item.unit_price * item.quantity;
            return `
                <tr class="border-b hover:bg-gray-50">
                    <td class="py-3 px-4">
                        <div class="font-medium text-gray-900">${item.name}</div>
                        <div class="text-sm text-gray-600">${item.code}</div>
                    </td>
                    <td class="py-3 px-4 text-right">₹${item.unit_price.toFixed(2)}</td>
                    <td class="py-3 px-4 text-center">
                        <input type="number" value="${item.quantity}" min="1" max="${item.available_stock}" 
                               onchange="updateQuantity(${index}, this.value)"
                               class="w-16 px-2 py-1 border-2 border-gray-300 rounded text-center">
                    </td>
                    <td class="py-3 px-4 text-right font-semibold">₹${subtotal.toFixed(2)}</td>
                    <td class="py-3 px-4 text-center">
                        <button onclick="removeFromCart(${index})" class="text-red-600 hover:text-red-800">
                            <i data-lucide="trash-2" class="w-5 h-5"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
        
        lucide.createIcons();
    }

    function updateQuantity(index, newQuantity) {
        const quantity = parseInt(newQuantity);
        if (quantity > 0 && quantity <= cart[index].available_stock) {
            cart[index].quantity = quantity;
            updateCartDisplay();
            updatePaymentSummary();
        }
    }

    function removeFromCart(index) {
        cart.splice(index, 1);
        updateCartDisplay();
        updatePaymentSummary();
    }

    function clearCart() {
        if (confirm('Clear cart?')) {
            cart = [];
            updateCartDisplay();
            updatePaymentSummary();
        }
    }

    function updatePaymentSummary() {
        const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
        const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
        const balance = paid - total;
        
        document.getElementById('total').textContent = `₹${total.toFixed(2)}`;
        document.getElementById('balance').textContent = `₹${Math.abs(balance).toFixed(2)}`;
        
        if (paid === 0) {
            document.getElementById('paidAmount').value = total.toFixed(2);
        }
    }

    function searchCustomers(query) {
        fetch('sale.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=get_customers&search=${encodeURIComponent(query)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayCustomerResults(data.customers);
            }
        });
    }

    function displayCustomerResults(customers) {
        const container = document.getElementById('customerResults');
        if (customers.length === 0) {
            container.innerHTML = '<p class="text-gray-400 text-center py-2">No customers found</p>';
            return;
        }

        container.innerHTML = customers.map(customer => `
            <div onclick="selectCustomer(${customer.id}, '${customer.name}', '${customer.phone}')" 
                 class="p-3 bg-indigo-50 border-2 border-indigo-200 rounded-lg hover:bg-indigo-100 cursor-pointer mb-2">
                <p class="font-medium text-gray-900">${customer.name}</p>
                <p class="text-sm text-gray-600">${customer.phone}</p>
            </div>
        `).join('');
    }

    function selectCustomer(id, name, phone) {
        selectedCustomer = { id, name, phone };
        document.getElementById('selectedCustomerId').value = id;
        document.getElementById('customerSearch').value = name;
        document.getElementById('customerResults').innerHTML = '';
        document.getElementById('selectedCustomerName').textContent = name;
        document.getElementById('selectedCustomerInfo').classList.remove('hidden');
    }

    function confirmSale() {
        if (cart.length === 0) {
            alert('Cart is empty');
            return;
        }

        const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
        const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
        const paymentMethod = document.getElementById('paymentMethod').value;
        
        if (!confirm(`Confirm sale of ₹${total.toFixed(2)}?`)) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'finalize_sale');
        formData.append('customer_id', selectedCustomer ? selectedCustomer.id : '');
        formData.append('total_amount', total);
        formData.append('paid_amount', paid);
        formData.append('payment_method', paymentMethod);
        formData.append('cart_items', JSON.stringify(cart));
        
        fetch('sale.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                currentSaleId = data.sale_id;
                generateReceipt(data.sale_id, total, paid);
                alert(`Sale completed! Invoice #${data.sale_id}`);
                resetAfterSale();
            } else {
                alert('Sale failed: ' + data.message);
            }
        });
    }

    function generateReceipt(saleId, total, paid) {
        const customerName = selectedCustomer ? selectedCustomer.name : 'Walk-in Customer';
        const receiptContent = `
            <div style="text-align: center; margin-bottom: 20px;">
                <h2 style="margin: 0; font-size: 18px; font-weight: bold;">🏪 MANZAR COMPUTER</h2>
                <p style="margin: 5px 0; font-size: 12px;">Professional Point of Sale</p>
            </div>
            <div style="border: 1px dashed #000; padding: 10px; margin-bottom: 15px;">
                <p style="margin: 2px 0; font-size: 12px;"><strong>Invoice #:</strong> ${saleId}</p>
                <p style="margin: 2px 0; font-size: 12px;"><strong>Date:</strong> ${new Date().toLocaleDateString()}</p>
                <p style="margin: 2px 0; font-size: 12px;"><strong>Customer:</strong> ${customerName}</p>
            </div>
            <table style="width: 100%; margin-bottom: 15px; font-size: 11px; border-collapse: collapse;">
                <tbody>
                    ${cart.map(item => `
                        <tr style="border-bottom: 1px dotted #ccc;">
                            <td style="padding: 5px;">${item.name}</td>
                            <td style="text-align: center; padding: 5px;">${item.quantity}</td>
                            <td style="text-align: right; padding: 5px;">₹${(item.unit_price * item.quantity).toFixed(2)}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
            <div style="border-top: 1px solid #000; padding-top: 10px; font-size: 12px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px; font-weight: bold;">
                    <span>Total:</span>
                    <span>₹${total.toFixed(2)}</span>
                </div>
            </div>
        `;
        
        document.getElementById('receiptContent').innerHTML = receiptContent;
        document.getElementById('receiptModal').style.display = 'block';
    }

    function shareWhatsApp() {
        if (!currentSaleId) return;
        
        const total = cart.reduce((sum, item) => sum + (item.unit_price * item.quantity), 0);
        const customerName = selectedCustomer ? selectedCustomer.name : 'Walk-in Customer';
        const message = `*🏪 MANZAR COMPUTER - INVOICE*\nInvoice #: ${currentSaleId}\nCustomer: ${customerName}\nTotal: ₹${total.toFixed(2)}\nThank you!`;
        
        const phoneNumber = selectedCustomer ? selectedCustomer.phone.replace(/\D/g, '') : '';
        const whatsappUrl = phoneNumber ? `https://wa.me/91${phoneNumber}?text=${encodeURIComponent(message)}` : `https://wa.me/?text=${encodeURIComponent(message)}`;
        window.open(whatsappUrl, '_blank');
    }

    function resetAfterSale() {
        cart = [];
        selectedCustomer = null;
        document.getElementById('selectedCustomerId').value = '';
        document.getElementById('customerSearch').value = '';
        document.getElementById('customerResults').innerHTML = '';
        document.getElementById('selectedCustomerInfo').classList.add('hidden');
        document.getElementById('paidAmount').value = '0';
        updateCartDisplay();
        updatePaymentSummary();
    }

    document.addEventListener('DOMContentLoaded', function() {
        setupEventListeners();
        initializeClock();
        updatePaymentSummary();
        updateCartDisplay();
        lucide.createIcons();
    });
</script>
</html>
