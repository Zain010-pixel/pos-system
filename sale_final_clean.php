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
            
        case 'get_customers':
            $search = $_POST['search'] ?? '';
            
            try {
                if (empty($search)) {
                    $query = "SELECT id, name, phone FROM customers 
                             ORDER BY id DESC LIMIT 10";
                    $stmt = $conn->prepare($query);
                    $stmt->execute();
                    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $query = "SELECT id, name, phone FROM customers 
                             WHERE name LIKE :search OR phone LIKE :search 
                             ORDER BY name LIMIT 10";
                    $stmt = $conn->prepare($query);
                    $searchParam = "%$search%";
                    $stmt->bindParam(':search', $searchParam);
                    $stmt->execute();
                    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                echo json_encode(['success' => true, 'customers' => $customers]);
                exit;
                
            } catch (Exception $e) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Database error: ' . $e->getMessage()
                ]);
                exit;
            }
    }
}

ob_start();
?>

<!-- Original Sale Page Design with Working Search Code -->
<div class="p-6">
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-slate-900 mb-2">Point of Sale</h1>
        <p class="text-slate-600">Process sales and manage customer transactions</p>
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
                    <div class="bg-slate-50 rounded-lg p-4">
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-slate-600">Subtotal:</span>
                                <span id="subtotal" class="font-semibold text-slate-900">₹0.00</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-600">Discount:</span>
                                <div class="flex items-center space-x-2">
                                    <input type="number" id="discount" value="0" min="0" step="0.01" 
                                           class="w-20 px-2 py-1 border rounded text-right">
                                    <span class="text-slate-900 font-semibold">₹<span id="discountAmount">0.00</span></span>
                                </div>
                            </div>
                            <div class="border-t border-slate-200 pt-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-lg font-semibold text-slate-900">Total:</span>
                                    <span id="total" class="text-lg font-bold text-blue-600">₹0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Input -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Paid Amount:</label>
                        <input type="number" id="paidAmount" min="0" step="0.01" placeholder="0.00"
                               class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <!-- Balance Display -->
                    <div class="bg-blue-50 rounded-lg p-4">
                        <div class="flex justify-between items-center">
                            <span class="text-slate-700 font-medium">Balance:</span>
                            <span id="balance" class="text-lg font-bold" style="color: #16a34a;">₹0.00</span>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="space-y-3">
                        <button onclick="completeSale()" 
                                class="w-full py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg transition font-medium flex items-center justify-center">
                            <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
                            Complete Sale
                        </button>
                        <button onclick="clearCart()" 
                                class="w-full py-3 bg-red-600 hover:bg-red-700 text-white rounded-lg transition font-medium flex items-center justify-center">
                            <i data-lucide="trash-2" class="w-4 h-4 mr-2"></i>
                            Clear Cart
                        </button>
                    </div>
                </div>
            </div>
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
    triggerPaymentUpdate();
});

// Setup event listeners
function setupEventListeners() {
    // Product search
    const productSearch = document.getElementById('productSearch');
    if (productSearch) {
        productSearch.addEventListener('input', function(e) {
            searchProducts(e.target.value.trim());
        });
        
        productSearch.addEventListener('focus', function() {
            searchProducts('');
        });
    }
    
    // Customer search
    const customerSearch = document.getElementById('customerSearch');
    if (customerSearch) {
        customerSearch.addEventListener('input', function(e) {
            const query = e.target.value.trim();
            if (query.length > 0) {
                searchCustomers(query);
            } else {
                document.getElementById('customerResults').style.display = 'none';
            }
        });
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
    
    fetch('sale_final_clean.php', {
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

// Search customers
function searchCustomers(query) {
    const resultsContainer = document.getElementById('customerResults');
    
    if (!resultsContainer) {
        return;
    }
    
    resultsContainer.innerHTML = '<div style="padding: 12px; text-align: center; color: #64748b;">Searching...</div>';
    resultsContainer.style.display = 'block';
    
    const formData = new FormData();
    formData.append('action', 'get_customers');
    formData.append('search', query);
    
    fetch('sale_final_clean.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.customers.length > 0) {
            resultsContainer.innerHTML = data.customers.map(customer => `
                <div onclick="selectCustomer(${customer.id}, '${customer.name.replace(/'/g, "\\'")}', '${customer.phone}')" 
                     class="p-3 bg-white border border-slate-200 hover:bg-blue-50 cursor-pointer rounded-lg transition border mb-2">
                    <div class="flex justify-between items-center">
                        <div>
                            <div class="font-medium text-slate-900">${customer.name}</div>
                            <div class="text-sm text-slate-600">${customer.phone}</div>
                        </div>
                    </div>
                </div>
            `).join('');
            resultsContainer.style.display = 'block';
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        } else {
            resultsContainer.innerHTML = '<div class="p-3 text-center text-slate-500">No customers found</div>';
            resultsContainer.style.display = 'block';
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
    
    const total = parseFloat(document.getElementById('total').textContent.replace('₹', ''));
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    
    if (paidAmount < total) {
        showNotification('Insufficient payment', 'error');
        return;
    }
    
    showNotification('Sale completed successfully!', 'success');
    clearCart();
}

// Show out of stock warning
function showOutOfStockWarning() {
    showNotification('This product is out of stock', 'warning');
}

// Open customer modal (placeholder)
function openCustomerModal() {
    showNotification('Customer modal feature coming soon', 'info');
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
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
