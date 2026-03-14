<?php
require_once 'includes/auth.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Get recent sales for display
$recent_sales = [];
try {
    $stmt = $pdo->query("
        SELECT s.*, c.name as customer_name, c.phone as customer_phone,
               COUNT(si.id) as item_count
        FROM sales s 
        LEFT JOIN customers c ON s.customer_id = c.id 
        LEFT JOIN sale_items si ON s.id = si.sale_id 
        GROUP BY s.id 
        ORDER BY s.created_at DESC 
        LIMIT 10
    ");
    $recent_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching recent sales: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing - Manzar POS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <style>
        :root {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-tertiary: #334155;
            --accent-blue: #3b82f6;
            --accent-purple: #8b5cf6;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --border-color: #475569;
            --success: #10b981;
            --warning: #f59e0b;
            --error: #ef4444;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, var(--bg-primary) 0%, #1a1f3a 100%);
            color: var(--text-primary);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            min-height: 100vh;
        }

        .glass-card {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent-blue), var(--accent-purple));
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
        }

        .input-field {
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 12px 16px;
            border-radius: 8px;
            width: 100%;
            transition: all 0.3s ease;
        }

        .input-field:focus {
            outline: none;
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .product-item {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 8px;
            transition: all 0.3s ease;
        }

        .product-item:hover {
            border-color: var(--accent-blue);
            transform: translateX(4px);
        }

        .status-paid {
            background: var(--success);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: var(--error);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .scanner-active {
            border-color: var(--success) !important;
            box-shadow: 0 0 20px rgba(16, 185, 129, 0.3) !important;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .scanning {
            animation: pulse 2s infinite;
        }

        .thermal-receipt {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.2;
            max-width: 300px;
            margin: 0 auto;
            background: white;
            color: black;
            padding: 20px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="glass-card mx-4 mt-4 p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <i class="fas fa-cash-register text-2xl text-blue-400"></i>
                <h1 class="text-2xl font-bold bg-gradient-to-r from-blue-400 to-purple-400 bg-clip-text text-transparent">
                    Billing System
                </h1>
            </div>
            <div class="flex items-center space-x-4">
                <div class="text-sm text-gray-400">
                    <i class="fas fa-user mr-2"></i>
                    <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>
                </div>
                <a href="dashboard.php" class="text-gray-400 hover:text-white transition">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="mx-4 mt-6 pb-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Side - Product Entry & Table -->
            <div class="lg:col-span-2 space-y-6">
                <!-- QR Scanner & Search -->
                <div class="glass-card p-6">
                    <h2 class="text-xl font-semibold mb-4 flex items-center">
                        <i class="fas fa-qrcode mr-3 text-blue-400"></i>
                        Product Entry
                    </h2>
                    
                    <!-- QR Scanner Status -->
                    <div class="mb-4">
                        <div class="flex items-center justify-between p-4 bg-gray-800 rounded-lg border-2 border-dashed border-gray-600" id="scannerStatus">
                            <div class="flex items-center">
                                <div class="w-3 h-3 bg-green-500 rounded-full mr-3" id="scannerIndicator"></div>
                                <span class="text-sm" id="scannerText">QR Scanner Ready</span>
                            </div>
                            <button onclick="toggleScanner()" class="text-sm bg-blue-600 px-3 py-1 rounded hover:bg-blue-700 transition">
                                <i class="fas fa-sync-alt mr-1"></i> Reset Scanner
                            </button>
                        </div>
                    </div>

                    <!-- Product Search -->
                    <div class="relative">
                        <input type="text" 
                               id="productSearch" 
                               placeholder="Search products by name or code..." 
                               class="input-field pr-12">
                        <i class="fas fa-search absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        
                        <!-- Search Results Dropdown -->
                        <div id="searchResults" class="absolute z-50 w-full mt-2 bg-gray-800 border border-gray-600 rounded-lg shadow-xl hidden max-h-60 overflow-y-auto">
                        </div>
                    </div>
                </div>

                <!-- Billing Table -->
                <div class="glass-card p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xl font-semibold flex items-center">
                            <i class="fas fa-shopping-cart mr-3 text-purple-400"></i>
                            Billing Items
                        </h2>
                        <button onclick="clearCart()" class="text-sm bg-red-600 px-3 py-1 rounded hover:bg-red-700 transition">
                            <i class="fas fa-trash mr-1"></i> Clear
                        </button>
                    </div>

                    <!-- Cart Items Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-700">
                                    <th class="text-left py-3 px-2">Product</th>
                                    <th class="text-center py-3 px-2">Price</th>
                                    <th class="text-center py-3 px-2">Qty</th>
                                    <th class="text-center py-3 px-2">Total</th>
                                    <th class="text-center py-3 px-2">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="cartItems">
                                <!-- Cart items will be added here dynamically -->
                            </tbody>
                        </table>
                        
                        <div id="emptyCart" class="text-center py-8 text-gray-400">
                            <i class="fas fa-shopping-basket text-4xl mb-3"></i>
                            <p>No items in cart. Scan QR or search products to start billing.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side - Customer Info & Payment -->
            <div class="space-y-6">
                <!-- Customer Information -->
                <div class="glass-card p-6">
                    <h2 class="text-xl font-semibold mb-4 flex items-center">
                        <i class="fas fa-user-friends mr-3 text-green-400"></i>
                        Customer Information
                    </h2>

                    <!-- Customer Search -->
                    <div class="mb-4">
                        <input type="text" 
                               id="customerSearch" 
                               placeholder="Search customer by name or phone..." 
                               class="input-field">
                        
                        <!-- Customer Search Results -->
                        <div id="customerResults" class="mt-2 bg-gray-800 border border-gray-600 rounded-lg shadow-xl hidden max-h-40 overflow-y-auto">
                        </div>
                    </div>

                    <!-- Selected Customer Display -->
                    <div id="selectedCustomer" class="hidden">
                        <div class="bg-gray-800 rounded-lg p-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="font-semibold" id="customerName"></p>
                                    <p class="text-sm text-gray-400" id="customerPhone"></p>
                                </div>
                                <button onclick="clearCustomer()" class="text-red-400 hover:text-red-300">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- New Customer Button -->
                    <button onclick="openNewCustomerModal()" 
                            class="w-full mt-3 bg-gradient-to-r from-green-600 to-green-700 text-white py-2 rounded-lg hover:from-green-700 hover:to-green-800 transition">
                        <i class="fas fa-user-plus mr-2"></i> Add New Customer
                    </button>
                </div>

                <!-- Payment Summary -->
                <div class="glass-card p-6">
                    <h2 class="text-xl font-semibold mb-4 flex items-center">
                        <i class="fas fa-calculator mr-3 text-yellow-400"></i>
                        Payment Summary
                    </h2>

                    <div class="space-y-3">
                        <!-- Subtotal -->
                        <div class="flex justify-between items-center">
                            <span class="text-gray-400">Subtotal:</span>
                            <span class="text-lg font-semibold" id="subtotal">Rs. 0.00</span>
                        </div>

                        <!-- Discount -->
                        <div class="flex justify-between items-center">
                            <span class="text-gray-400">Discount:</span>
                            <div class="flex items-center space-x-2">
                                <input type="number" 
                                       id="discount" 
                                       value="0" 
                                       min="0" 
                                       step="0.01"
                                       class="input-field w-24 text-right">
                                <span class="text-gray-400">%</span>
                            </div>
                        </div>

                        <!-- Total -->
                        <div class="flex justify-between items-center pt-3 border-t border-gray-700">
                            <span class="text-lg font-semibold">Total:</span>
                            <span class="text-xl font-bold text-blue-400" id="total">Rs. 0.00</span>
                        </div>

                        <!-- Amount Paid -->
                        <div class="flex justify-between items-center">
                            <span class="text-gray-400">Amount Paid:</span>
                            <input type="number" 
                                   id="amountPaid" 
                                   value="0" 
                                   min="0" 
                                   step="0.01"
                                   class="input-field w-32 text-right">
                        </div>

                        <!-- Balance -->
                        <div class="flex justify-between items-center">
                            <span class="text-gray-400">Balance:</span>
                            <span class="text-lg font-semibold" id="balance">Rs. 0.00</span>
                        </div>

                        <!-- Payment Status -->
                        <div class="text-center pt-3">
                            <span id="paymentStatus" class="status-pending">Pending Amount</span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="mt-6 space-y-3">
                        <button onclick="completeSale()" 
                                class="w-full btn-primary text-lg py-3">
                            <i class="fas fa-check-circle mr-2"></i>
                            Complete Sale
                        </button>

                        <div class="grid grid-cols-2 gap-3">
                            <button onclick="printReceipt()" 
                                    class="bg-gray-700 text-white py-2 rounded-lg hover:bg-gray-600 transition">
                                <i class="fas fa-print mr-1"></i> Print
                            </button>
                            <button onclick="shareWhatsApp()" 
                                    class="bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 transition">
                                <i class="fab fa-whatsapp mr-1"></i> Share
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Sales Section -->
        <div class="mt-8">
            <div class="glass-card p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold flex items-center">
                        <i class="fas fa-history mr-3 text-orange-400"></i>
                        Recent Sales
                    </h2>
                    
                    <!-- Filter Buttons -->
                    <div class="flex space-x-2">
                        <button onclick="filterSales('all')" 
                                id="filterAll"
                                class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700 transition">
                            All Sales
                        </button>
                        <button onclick="filterSales('pending')" 
                                id="filterPending"
                                class="px-4 py-2 bg-gray-700 text-white rounded-lg text-sm hover:bg-gray-600 transition">
                            Pending Only
                        </button>
                    </div>
                </div>

                <!-- Sales Table -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-700">
                                <th class="text-left py-3 px-2">ID</th>
                                <th class="text-left py-3 px-2">Customer</th>
                                <th class="text-left py-3 px-2">Total</th>
                                <th class="text-left py-3 px-2">Paid</th>
                                <th class="text-left py-3 px-2">Status</th>
                                <th class="text-left py-3 px-2">Items</th>
                                <th class="text-left py-3 px-2">Date</th>
                                <th class="text-center py-3 px-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="salesTable">
                            <?php if (empty($recent_sales)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-8 text-gray-400">
                                        <i class="fas fa-receipt text-4xl mb-3"></i>
                                        <p>No sales found</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_sales as $sale): ?>
                                    <tr class="border-b border-gray-800 hover:bg-gray-800 transition" data-status="<?php echo $sale['payment_status']; ?>">
                                        <td class="py-3 px-2">#<?php echo $sale['id']; ?></td>
                                        <td class="py-3 px-2">
                                            <?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer'); ?>
                                        </td>
                                        <td class="py-3 px-2">Rs. <?php echo number_format($sale['total_amount'], 2); ?></td>
                                        <td class="py-3 px-2">Rs. <?php echo number_format($sale['paid_amount'], 2); ?></td>
                                        <td class="py-3 px-2">
                                            <?php if ($sale['payment_status'] === 'paid'): ?>
                                                <span class="status-paid">Full Paid</span>
                                            <?php else: ?>
                                                <span class="status-pending">Pending Amount</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-2"><?php echo $sale['item_count']; ?></td>
                                        <td class="py-3 px-2 text-sm text-gray-400">
                                            <?php echo date('M j, Y H:i', strtotime($sale['created_at'])); ?>
                                        </td>
                                        <td class="py-3 px-2 text-center">
                                            <button onclick="editSale(<?php echo $sale['id']; ?>)" 
                                                    class="text-blue-400 hover:text-blue-300 mr-2" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button onclick="deleteSale(<?php echo $sale['id']; ?>)" 
                                                    class="text-red-400 hover:text-red-300" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- New Customer Modal -->
    <div id="newCustomerModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="glass-card p-6 max-w-md w-full mx-4">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-xl font-semibold">Add New Customer</h3>
                <button onclick="closeNewCustomerModal()" class="text-gray-400 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="newCustomerForm" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-2">Customer Name *</label>
                    <input type="text" 
                           name="name" 
                           required
                           class="input-field">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Phone Number *</label>
                    <input type="tel" 
                           name="phone" 
                           required
                           class="input-field">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Email (Optional)</label>
                    <input type="email" 
                           name="email" 
                           class="input-field">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Address (Optional)</label>
                    <textarea name="address" 
                              rows="3"
                              class="input-field"></textarea>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" class="flex-1 btn-primary">
                        <i class="fas fa-save mr-2"></i> Save Customer
                    </button>
                    <button type="button" 
                            onclick="closeNewCustomerModal()" 
                            class="flex-1 bg-gray-700 text-white py-2 rounded-lg hover:bg-gray-600 transition">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Sale Modal -->
    <div id="editSaleModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="glass-card p-6 max-w-md w-full mx-4">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-xl font-semibold">Edit Sale Payment</h3>
                <button onclick="closeEditSaleModal()" class="text-gray-400 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="editSaleForm" class="space-y-4">
                <input type="hidden" name="sale_id" id="editSaleId">
                
                <div>
                    <label class="block text-sm font-medium mb-2">Total Amount</label>
                    <input type="number" 
                           name="total_amount" 
                           id="editTotalAmount"
                           readonly
                           class="input-field">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">Amount Paid</label>
                    <input type="number" 
                           name="paid_amount" 
                           id="editPaidAmount"
                           step="0.01"
                           required
                           class="input-field">
                </div>

                <div class="flex space-x-3">
                    <button type="submit" class="flex-1 btn-primary">
                        <i class="fas fa-save mr-2"></i> Update Payment
                    </button>
                    <button type="button" 
                            onclick="closeEditSaleModal()" 
                            class="flex-1 bg-gray-700 text-white py-2 rounded-lg hover:bg-gray-600 transition">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden Receipt for Printing -->
    <div id="thermalReceipt" class="thermal-receipt hidden"></div>

    <script>
        // Global variables
        let cart = [];
        let selectedCustomer = null;
        let scannerActive = true;

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            initializeQRScanner();
            setupEventListeners();
            updateCartDisplay();
            updatePaymentSummary();
        });

        // QR Scanner Listener
        function initializeQRScanner() {
            document.addEventListener('keydown', function(event) {
                if (!scannerActive) return;
                
                // QR scanners typically send data rapidly followed by Enter key
                if (event.key === 'Enter') {
                    return;
                }
                
                // Collect QR data
                setTimeout(() => {
                    const qrData = document.activeElement?.value || '';
                    if (qrData && qrData.includes('{')) {
                        processQRData(qrData);
                        if (document.activeElement?.tagName === 'INPUT') {
                            document.activeElement.value = '';
                        }
                    }
                }, 100);
            });
        }

        // Process QR Data
        function processQRData(qrString) {
            try {
                const qrData = JSON.parse(qrString);
                if (qrData.type === 'PRODUCT') {
                    addProductToCart(qrData);
                    showNotification('Product added via QR scan', 'success');
                }
            } catch (error) {
                console.error('Invalid QR data:', error);
                showNotification('Invalid QR code format', 'error');
            }
        }

        // Add Product to Cart
        function addProductToCart(product) {
            // Check if product already exists in cart
            const existingItem = cart.find(item => item.id === product.id);
            
            if (existingItem) {
                // Check stock availability
                if (existingItem.quantity >= parseInt(product.stock)) {
                    showNotification('Insufficient stock available', 'error');
                    return;
                }
                existingItem.quantity++;
            } else {
                // Check if product has stock
                if (parseInt(product.stock) <= 0) {
                    showNotification('Product is out of stock', 'error');
                    return;
                }
                
                cart.push({
                    id: product.id,
                    name: product.name,
                    code: product.code,
                    price: parseFloat(product.price),
                    stock: parseInt(product.stock),
                    quantity: 1
                });
            }
            
            updateCartDisplay();
            updatePaymentSummary();
        }

        // Update Cart Display
        function updateCartDisplay() {
            const cartItems = document.getElementById('cartItems');
            const emptyCart = document.getElementById('emptyCart');
            
            if (cart.length === 0) {
                cartItems.innerHTML = '';
                emptyCart.style.display = 'block';
                return;
            }
            
            emptyCart.style.display = 'none';
            
            cartItems.innerHTML = cart.map((item, index) => `
                <tr class="border-b border-gray-800">
                    <td class="py-3 px-2">
                        <div>
                            <div class="font-semibold">${item.name}</div>
                            <div class="text-xs text-gray-400">${item.code}</div>
                        </div>
                    </td>
                    <td class="py-3 px-2 text-center">Rs. ${item.price.toFixed(2)}</td>
                    <td class="py-3 px-2 text-center">
                        <div class="flex items-center justify-center space-x-2">
                            <button onclick="updateQuantity(${index}, -1)" 
                                    class="w-6 h-6 bg-red-600 text-white rounded hover:bg-red-700 transition">
                                <i class="fas fa-minus text-xs"></i>
                            </button>
                            <span class="w-8 text-center">${item.quantity}</span>
                            <button onclick="updateQuantity(${index}, 1)" 
                                    class="w-6 h-6 bg-green-600 text-white rounded hover:bg-green-700 transition">
                                <i class="fas fa-plus text-xs"></i>
                            </button>
                        </div>
                    </td>
                    <td class="py-3 px-2 text-center font-semibold">
                        Rs. ${(item.price * item.quantity).toFixed(2)}
                    </td>
                    <td class="py-3 px-2 text-center">
                        <button onclick="removeFromCart(${index})" 
                                class="text-red-400 hover:text-red-300">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        // Update Quantity
        function updateQuantity(index, change) {
            const item = cart[index];
            const newQuantity = item.quantity + change;
            
            if (newQuantity <= 0) {
                removeFromCart(index);
                return;
            }
            
            if (newQuantity > item.stock) {
                showNotification('Insufficient stock available', 'error');
                return;
            }
            
            item.quantity = newQuantity;
            updateCartDisplay();
            updatePaymentSummary();
        }

        // Remove from Cart
        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartDisplay();
            updatePaymentSummary();
        }

        // Clear Cart
        function clearCart() {
            if (cart.length === 0) return;
            
            if (confirm('Are you sure you want to clear all items from cart?')) {
                cart = [];
                updateCartDisplay();
                updatePaymentSummary();
            }
        }

        // Update Payment Summary
        function updatePaymentSummary() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const discountPercentage = parseFloat(document.getElementById('discount').value) || 0;
            const discountAmount = subtotal * (discountPercentage / 100);
            const total = subtotal - discountAmount;
            const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
            const balance = total - amountPaid;
            
            document.getElementById('subtotal').textContent = `Rs. ${subtotal.toFixed(2)}`;
            document.getElementById('total').textContent = `Rs. ${total.toFixed(2)}`;
            document.getElementById('amountPaid').value = total.toFixed(2); // Auto-fill with total
            document.getElementById('balance').textContent = `Rs. ${balance.toFixed(2)}`;
            
            // Update payment status
            const statusElement = document.getElementById('paymentStatus');
            if (balance <= 0) {
                statusElement.textContent = 'Full Paid';
                statusElement.className = 'status-paid';
            } else {
                statusElement.textContent = 'Pending Amount';
                statusElement.className = 'status-pending';
            }
        }

        // Setup Event Listeners
        function setupEventListeners() {
            // Product Search
            const productSearch = document.getElementById('productSearch');
            productSearch.addEventListener('input', debounce(searchProducts, 300));
            
            // Customer Search
            const customerSearch = document.getElementById('customerSearch');
            customerSearch.addEventListener('input', debounce(searchCustomers, 300));
            
            // Discount and Amount Paid changes
            document.getElementById('discount').addEventListener('input', updatePaymentSummary);
            document.getElementById('amountPaid').addEventListener('input', updatePaymentSummary);
            
            // New Customer Form
            document.getElementById('newCustomerForm').addEventListener('submit', handleNewCustomer);
            
            // Edit Sale Form
            document.getElementById('editSaleForm').addEventListener('submit', handleEditSale);
            
            // Close modals on outside click
            document.addEventListener('click', function(event) {
                if (event.target.id === 'newCustomerModal') {
                    closeNewCustomerModal();
                }
                if (event.target.id === 'editSaleModal') {
                    closeEditSaleModal();
                }
            });
        }

        // Search Products
        function searchProducts() {
            const query = document.getElementById('productSearch').value.trim();
            const resultsDiv = document.getElementById('searchResults');
            
            if (query.length < 2) {
                resultsDiv.classList.add('hidden');
                return;
            }
            
            fetch(`api/billing_new.php?action=search_products&query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.products.length > 0) {
                        resultsDiv.innerHTML = data.products.map(product => `
                            <div onclick="addProductToCart(${JSON.stringify(product).replace(/"/g, '&quot;')})" 
                                 class="product-item cursor-pointer">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <div class="font-semibold">${product.name}</div>
                                        <div class="text-sm text-gray-400">${product.code} | Stock: ${product.stock}</div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-semibold text-blue-400">Rs. ${parseFloat(product.price).toFixed(2)}</div>
                                    </div>
                                </div>
                            </div>
                        `).join('');
                        resultsDiv.classList.remove('hidden');
                    } else {
                        resultsDiv.innerHTML = '<div class="p-3 text-gray-400">No products found</div>';
                        resultsDiv.classList.remove('hidden');
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                    showNotification('Error searching products', 'error');
                });
        }

        // Search Customers
        function searchCustomers() {
            const query = document.getElementById('customerSearch').value.trim();
            const resultsDiv = document.getElementById('customerResults');
            
            if (query.length < 2) {
                resultsDiv.classList.add('hidden');
                return;
            }
            
            fetch(`api/billing_new.php?action=search_customers&query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.customers.length > 0) {
                        resultsDiv.innerHTML = data.customers.map(customer => `
                            <div onclick="selectCustomer(${JSON.stringify(customer).replace(/"/g, '&quot;')})" 
                                 class="p-3 hover:bg-gray-700 cursor-pointer border-b border-gray-700">
                                <div class="font-semibold">${customer.name}</div>
                                <div class="text-sm text-gray-400">${customer.phone}</div>
                            </div>
                        `).join('');
                        resultsDiv.classList.remove('hidden');
                    } else {
                        resultsDiv.innerHTML = '<div class="p-3 text-gray-400">No customers found</div>';
                        resultsDiv.classList.remove('hidden');
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                    showNotification('Error searching customers', 'error');
                });
        }

        // Select Customer
        function selectCustomer(customer) {
            selectedCustomer = customer;
            document.getElementById('selectedCustomer').classList.remove('hidden');
            document.getElementById('customerName').textContent = customer.name;
            document.getElementById('customerPhone').textContent = customer.phone;
            document.getElementById('customerSearch').value = '';
            document.getElementById('customerResults').classList.add('hidden');
        }

        // Clear Customer
        function clearCustomer() {
            selectedCustomer = null;
            document.getElementById('selectedCustomer').classList.add('hidden');
            document.getElementById('customerSearch').value = '';
        }

        // Customer Modal Functions
        function openNewCustomerModal() {
            document.getElementById('newCustomerModal').classList.remove('hidden');
        }

        function closeNewCustomerModal() {
            document.getElementById('newCustomerModal').classList.add('hidden');
            document.getElementById('newCustomerForm').reset();
        }

        // Handle New Customer
        function handleNewCustomer(event) {
            event.preventDefault();
            const formData = new FormData(event.target);
            
            fetch('api/billing_new.php?action=add_customer', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    selectCustomer(data.customer);
                    closeNewCustomerModal();
                    showNotification('Customer added successfully', 'success');
                } else {
                    showNotification(data.message || 'Error adding customer', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error adding customer', 'error');
            });
        }

        // Complete Sale
        function completeSale() {
            if (cart.length === 0) {
                showNotification('Cart is empty', 'error');
                return;
            }
            
            const total = parseFloat(document.getElementById('total').textContent.replace('Rs. ', ''));
            const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
            
            if (amountPaid <= 0) {
                showNotification('Please enter amount paid', 'error');
                return;
            }
            
            const saleData = {
                customer_id: selectedCustomer ? selectedCustomer.id : null,
                items: cart,
                total_amount: total,
                paid_amount: amountPaid,
                payment_status: amountPaid >= total ? 'paid' : 'pending'
            };
            
            fetch('api/billing_new.php?action=complete_sale', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(saleData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Sale completed successfully', 'success');
                    clearCart();
                    clearCustomer();
                    loadRecentSales();
                    
                    // Generate receipt
                    generateThermalReceipt(data.sale_id);
                } else {
                    showNotification(data.message || 'Error completing sale', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error completing sale', 'error');
            });
        }

        // Load Recent Sales
        function loadRecentSales() {
            fetch('api/billing_new.php?action=get_recent_sales')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateSalesTable(data.sales);
                    }
                })
                .catch(error => {
                    console.error('Error loading sales:', error);
                });
        }

        // Update Sales Table
        function updateSalesTable(sales) {
            const salesTable = document.getElementById('salesTable');
            
            if (sales.length === 0) {
                salesTable.innerHTML = `
                    <tr>
                        <td colspan="8" class="text-center py-8 text-gray-400">
                            <i class="fas fa-receipt text-4xl mb-3"></i>
                            <p>No sales found</p>
                        </td>
                    </tr>
                `;
                return;
            }
            
            salesTable.innerHTML = sales.map(sale => `
                <tr class="border-b border-gray-800 hover:bg-gray-800 transition" data-status="${sale.payment_status}">
                    <td class="py-3 px-2">#${sale.id}</td>
                    <td class="py-3 px-2">${sale.customer_name || 'Walk-in Customer'}</td>
                    <td class="py-3 px-2">Rs. ${parseFloat(sale.total_amount).toFixed(2)}</td>
                    <td class="py-3 px-2">Rs. ${parseFloat(sale.paid_amount).toFixed(2)}</td>
                    <td class="py-3 px-2">
                        ${sale.payment_status === 'paid' 
                            ? '<span class="status-paid">Full Paid</span>' 
                            : '<span class="status-pending">Pending Amount</span>'}
                    </td>
                    <td class="py-3 px-2">${sale.item_count}</td>
                    <td class="py-3 px-2 text-sm text-gray-400">
                        ${new Date(sale.created_at).toLocaleString()}
                    </td>
                    <td class="py-3 px-2 text-center">
                        <button onclick="editSale(${sale.id})" 
                                class="text-blue-400 hover:text-blue-300 mr-2" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="deleteSale(${sale.id})" 
                                class="text-red-400 hover:text-red-300" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        // Filter Sales
        function filterSales(filter) {
            const allBtn = document.getElementById('filterAll');
            const pendingBtn = document.getElementById('filterPending');
            const rows = document.querySelectorAll('#salesTable tr');
            
            if (filter === 'all') {
                allBtn.className = 'px-4 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700 transition';
                pendingBtn.className = 'px-4 py-2 bg-gray-700 text-white rounded-lg text-sm hover:bg-gray-600 transition';
                
                rows.forEach(row => row.style.display = '');
            } else {
                allBtn.className = 'px-4 py-2 bg-gray-700 text-white rounded-lg text-sm hover:bg-gray-600 transition';
                pendingBtn.className = 'px-4 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700 transition';
                
                rows.forEach(row => {
                    if (row.dataset.status === 'pending') {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
        }

        // Edit Sale
        function editSale(saleId) {
            fetch(`api/billing_new.php?action=get_sale&id=${saleId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const sale = data.sale;
                        document.getElementById('editSaleId').value = sale.id;
                        document.getElementById('editTotalAmount').value = sale.total_amount;
                        document.getElementById('editPaidAmount').value = sale.paid_amount;
                        document.getElementById('editSaleModal').classList.remove('hidden');
                    } else {
                        showNotification('Error loading sale details', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error loading sale details', 'error');
                });
        }

        // Handle Edit Sale
        function handleEditSale(event) {
            event.preventDefault();
            const formData = new FormData(event.target);
            
            fetch('api/billing_new.php?action=edit_sale', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeEditSaleModal();
                    showNotification('Sale updated successfully', 'success');
                    loadRecentSales();
                } else {
                    showNotification(data.message || 'Error updating sale', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error updating sale', 'error');
            });
        }

        // Close Edit Sale Modal
        function closeEditSaleModal() {
            document.getElementById('editSaleModal').classList.add('hidden');
            document.getElementById('editSaleForm').reset();
        }

        // Delete Sale
        function deleteSale(saleId) {
            if (!confirm('Are you sure you want to delete this sale? This will revert the stock changes.')) {
                return;
            }
            
            fetch(`api/billing_new.php?action=delete_sale&id=${saleId}`, {
                method: 'DELETE'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Sale deleted successfully', 'success');
                    loadRecentSales();
                } else {
                    showNotification(data.message || 'Error deleting sale', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error deleting sale', 'error');
            });
        }

        // Print Receipt
        function printReceipt() {
            const receipt = document.getElementById('thermalReceipt');
            if (receipt.innerHTML.trim() === '') {
                showNotification('No sale to print', 'error');
                return;
            }
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Print Receipt</title>
                        <style>
                            body { margin: 0; padding: 10px; font-family: 'Courier New', monospace; }
                            @media print { body { margin: 0; } }
                        </style>
                    </head>
                    <body>${receipt.innerHTML}</body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }

        // WhatsApp Share
        function shareWhatsApp() {
            const receipt = document.getElementById('thermalReceipt');
            if (receipt.innerHTML.trim() === '') {
                showNotification('No sale to share', 'error');
                return;
            }
            
            const text = receipt.innerText;
            const phoneNumber = prompt('Enter customer phone number (with country code):');
            if (phoneNumber) {
                window.open(`https://wa.me/${phoneNumber.replace(/[^\d]/g, '')}?text=${encodeURIComponent(text)}`, '_blank');
            }
        }

        // Generate Thermal Receipt
        function generateThermalReceipt(saleId) {
            fetch(`api/billing_new.php?action=get_receipt&id=${saleId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const receipt = document.getElementById('thermalReceipt');
                        receipt.innerHTML = data.receipt_html;
                    }
                })
                .catch(error => {
                    console.error('Error generating receipt:', error);
                });
        }

        // Toggle Scanner
        function toggleScanner() {
            scannerActive = !scannerActive;
            const indicator = document.getElementById('scannerIndicator');
            const text = document.getElementById('scannerText');
            const status = document.getElementById('scannerStatus');
            
            if (scannerActive) {
                indicator.className = 'w-3 h-3 bg-green-500 rounded-full mr-3';
                text.textContent = 'QR Scanner Ready';
                status.classList.remove('scanner-active');
            } else {
                indicator.className = 'w-3 h-3 bg-red-500 rounded-full mr-3';
                text.textContent = 'QR Scanner Paused';
                status.classList.add('scanner-active');
            }
        }

        // Utility Functions
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }

        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg transition-all duration-300 ${
                type === 'success' ? 'bg-green-600' : 
                type === 'error' ? 'bg-red-600' : 'bg-blue-600'
            } text-white`;
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas ${
                        type === 'success' ? 'fa-check-circle' : 
                        type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'
                    } mr-3"></i>
                    <span>${message}</span>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-remove after 3 seconds
            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 300);
            }, 3000);
        }

        // Hide search results when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('#productSearch') && !event.target.closest('#searchResults')) {
                document.getElementById('searchResults').classList.add('hidden');
            }
            if (!event.target.closest('#customerSearch') && !event.target.closest('#customerResults')) {
                document.getElementById('customerResults').classList.add('hidden');
            }
        });
    </script>
</body>
</html>
