<?php ob_start(); ?>
<style>
.billing-container { max-width: 1400px; margin: 0 auto; padding: 20px; }
.product-section { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.cart-section { background: white; }
.discount-section { background: #fef3c7; border: 1px solid #f59e0b; }
.loyalty-section { background: #ede9fe; border: 1px solid #8b5cf6; }
</style>

<div class="billing-container">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Product Search & Cart (2/3 width) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Product Search -->
            <div class="product-section rounded-xl shadow-lg p-6 text-white">
                <h2 class="text-2xl font-bold mb-4 flex items-center">
                    <i class="fas fa-search mr-3"></i>Product Search
                </h2>
                
                <div class="flex space-x-3">
                    <input type="text" id="productSearch" placeholder="Search products..." 
                           class="flex-1 px-4 py-3 rounded-lg text-gray-900 focus:outline-none focus:ring-2 focus:ring-white">
                    <button onclick="showBarcodeScanner()" class="px-4 py-3 bg-white text-purple-600 rounded-lg hover:bg-gray-100">
                        <i class="fas fa-barcode"></i> Scan
                    </button>
                    <button onclick="showManualAddModal()" class="px-4 py-3 bg-white text-purple-600 rounded-lg hover:bg-gray-100">
                        <i class="fas fa-plus"></i> Manual
                    </button>
                </div>
                
                <div id="searchResults" class="mt-4 max-h-64 overflow-y-auto bg-white rounded-lg text-gray-900 hidden"></div>
            </div>
            
            <!-- Shopping Cart -->
            <div class="cart-section rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-green-600 to-teal-600 p-4 text-white">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-bold"><i class="fas fa-shopping-cart mr-2"></i>Shopping Cart</h2>
                        <button onclick="clearCart()" class="text-white hover:text-red-200">
                            <i class="fas fa-trash"></i> Clear
                        </button>
                    </div>
                </div>
                
                <div class="p-6">
                    <div id="cartItems">
                        <div id="emptyCart" class="text-center py-8 text-gray-500">
                            <i class="fas fa-shopping-cart text-5xl mb-3"></i>
                            <p>Your cart is empty</p>
                        </div>
                        <table id="cartTable" class="w-full hidden">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="text-left p-2">Product</th>
                                    <th class="text-center p-2">Price</th>
                                    <th class="text-center p-2">Qty</th>
                                    <th class="text-center p-2">Total</th>
                                    <th class="text-center p-2">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="cartTableBody"></tbody>
                        </table>
                    </div>
                    
                    <!-- Enhanced Cart Summary -->
                    <div id="cartSummary" class="mt-6 pt-6 border-t hidden">
                        <!-- Discount Section -->
                        <div class="discount-section rounded-lg p-4 mb-4">
                            <div class="flex justify-between items-center mb-2">
                                <label class="font-medium"><i class="fas fa-percentage mr-2"></i>Discount</label>
                                <div class="flex items-center space-x-2">
                                    <select id="discountType" onchange="calculateTotals()" class="px-2 py-1 border rounded">
                                        <option value="percentage">%</option>
                                        <option value="fixed">₹</option>
                                    </select>
                                    <input type="number" id="discountValue" placeholder="0" min="0" 
                                           onchange="calculateTotals()" class="w-16 px-2 py-1 border rounded">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Loyalty Points -->
                        <div class="loyalty-section rounded-lg p-4 mb-4">
                            <div class="flex justify-between items-center">
                                <span class="font-medium"><i class="fas fa-star mr-2"></i>Loyalty Points</span>
                                <div class="flex items-center space-x-2">
                                    <span id="availablePoints" class="font-bold">0 pts</span>
                                    <button onclick="redeemPoints()" class="px-2 py-1 bg-purple-600 text-white rounded text-xs">
                                        Redeem
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Totals -->
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span>Subtotal:</span>
                                <span id="subtotal" class="font-bold">₹0.00</span>
                            </div>
                            <div class="flex justify-between text-red-600">
                                <span>Discount:</span>
                                <span id="discountAmount">-₹0.00</span>
                            </div>
                            <div class="flex justify-between text-blue-600">
                                <span>Tax (5%):</span>
                                <span id="tax">₹0.00</span>
                            </div>
                            <div class="flex justify-between text-xl font-bold text-green-600 pt-2 border-t">
                                <span>Total:</span>
                                <span id="grandTotal">₹0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Customer & Payment (1/3 width) -->
        <div class="space-y-6">
            <!-- Customer Selection -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-4 text-white">
                    <h2 class="text-xl font-bold"><i class="fas fa-user mr-2"></i>Customer</h2>
                </div>
                <div class="p-4">
                    <select id="customerSelect" onchange="loadCustomerDetails()" class="w-full p-2 border rounded">
                        <option value="">Walk-in Customer</option>
                    </select>
                    <button onclick="showAddCustomerModal()" class="mt-2 w-full px-3 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        <i class="fas fa-plus"></i> Add New Customer
                    </button>
                    <div id="customerDetails" class="mt-3 p-3 bg-gray-50 rounded hidden"></div>
                </div>
            </div>
            
            <!-- Payment -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-green-600 to-teal-600 p-4 text-white">
                    <h2 class="text-xl font-bold"><i class="fas fa-credit-card mr-2"></i>Payment</h2>
                </div>
                <div class="p-4">
                    <select id="paymentMethod" onchange="updatePaymentFields()" class="w-full p-2 border rounded mb-3">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="mobile">Mobile</option>
                        <option value="credit">Credit (Udhari)</option>
                    </select>
                    
                    <div id="paymentFields" class="space-y-3">
                        <input type="number" id="amountPaid" placeholder="Amount Paid" class="w-full p-2 border rounded">
                        <div id="balanceInfo" class="hidden p-3 bg-yellow-50 rounded">
                            <p>Balance: <span id="balance" class="font-bold">₹0.00</span></p>
                        </div>
                    </div>
                    
                    <button onclick="processCheckout()" class="w-full mt-4 px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 font-bold">
                        <i class="fas fa-check mr-2"></i>Complete Sale
                    </button>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="bg-white rounded-xl shadow-lg p-4">
                <h3 class="font-bold mb-3">Quick Actions</h3>
                <div class="grid grid-cols-2 gap-2">
                    <button onclick="holdBill()" class="px-3 py-2 bg-gray-600 text-white rounded text-sm hover:bg-gray-700">
                        <i class="fas fa-pause"></i> Hold Bill
                    </button>
                    <button onclick="loadHeldBills()" class="px-3 py-2 bg-purple-600 text-white rounded text-sm hover:bg-purple-700">
                        <i class="fas fa-folder"></i> Load Bill
                    </button>
                    <button onclick="printReceipt()" class="px-3 py-2 bg-blue-600 text-white rounded text-sm hover:bg-blue-700">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <button onclick="sendWhatsApp()" class="px-3 py-2 bg-green-600 text-white rounded text-sm hover:bg-green-700">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals -->
<div id="barcodeModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full">
        <h3 class="text-lg font-bold mb-4">Barcode Scanner</h3>
        <input type="text" id="barcodeInput" placeholder="Scan or enter barcode" class="w-full p-2 border rounded mb-3">
        <div class="flex space-x-2">
            <button onclick="searchBarcode()" class="flex-1 px-3 py-2 bg-blue-600 text-white rounded">Search</button>
            <button onclick="closeModal('barcodeModal')" class="flex-1 px-3 py-2 bg-gray-600 text-white rounded">Cancel</button>
        </div>
    </div>
</div>

<script>
// Cart Management
let cart = {};
let cartSummary = {
    subtotal: 0,
    discount: 0,
    tax: 0,
    total: 0
};

// Product Search
document.getElementById('productSearch').addEventListener('input', function(e) {
    const query = e.target.value;
    if (query.length > 2) {
        searchProducts(query);
    } else {
        document.getElementById('searchResults').classList.add('hidden');
    }
});

function searchProducts(query) {
    fetch(`api/billing.php?action=search_products&query=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySearchResults(data.products);
            }
        });
}

function displaySearchResults(products) {
    const resultsDiv = document.getElementById('searchResults');
    if (products.length === 0) {
        resultsDiv.innerHTML = '<div class="p-3 text-gray-500">No products found</div>';
    } else {
        resultsDiv.innerHTML = products.map(product => `
            <div class="p-3 hover:bg-gray-100 cursor-pointer border-b" onclick="addToCart(${product.id})">
                <div class="font-medium">${product.name}</div>
                <div class="text-sm text-gray-600">₹${product.price} | Stock: ${product.stock}</div>
            </div>
        `).join('');
    }
    resultsDiv.classList.remove('hidden');
}

// Cart Functions
function addToCart(productId) {
    fetch(`api/billing.php?action=get_product&id=${productId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const product = data.product;
                if (cart[productId]) {
                    cart[productId].quantity++;
                } else {
                    cart[productId] = {
                        ...product,
                        quantity: 1
                    };
                }
                updateCartDisplay();
                showToast(`${product.name} added to cart`);
            }
        });
}

function updateCartDisplay() {
    const cartTable = document.getElementById('cartTable');
    const emptyCart = document.getElementById('emptyCart');
    const cartSummary = document.getElementById('cartSummary');
    
    const cartItems = Object.values(cart);
    
    if (cartItems.length === 0) {
        cartTable.classList.add('hidden');
        emptyCart.classList.remove('hidden');
        cartSummary.classList.add('hidden');
        return;
    }
    
    cartTable.classList.remove('hidden');
    emptyCart.classList.add('hidden');
    cartSummary.classList.remove('hidden');
    
    // Update cart table
    const tbody = document.getElementById('cartTableBody');
    tbody.innerHTML = cartItems.map(item => `
        <tr class="border-b">
            <td class="p-2">
                <div class="font-medium">${item.name}</div>
                <div class="text-xs text-gray-500">SKU: ${item.sku || 'N/A'}</div>
            </td>
            <td class="p-2 text-center">₹${item.price}</td>
            <td class="p-2 text-center">
                <input type="number" value="${item.quantity}" min="1" 
                       onchange="updateQuantity(${item.id}, this.value)"
                       class="w-16 px-1 py-1 border rounded text-center">
            </td>
            <td class="p-2 text-center font-medium">₹${(item.price * item.quantity).toFixed(2)}</td>
            <td class="p-2 text-center">
                <button onclick="removeFromCart(${item.id})" class="text-red-600 hover:text-red-800">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `).join('');
    
    calculateTotals();
}

function calculateTotals() {
    const cartItems = Object.values(cart);
    let subtotal = cartItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    
    // Apply discount
    const discountType = document.getElementById('discountType').value;
    const discountValue = parseFloat(document.getElementById('discountValue').value) || 0;
    let discount = 0;
    
    if (discountType === 'percentage') {
        discount = subtotal * (discountValue / 100);
    } else {
        discount = Math.min(discountValue, subtotal);
    }
    
    const afterDiscount = subtotal - discount;
    const tax = afterDiscount * 0.05; // 5% tax
    const total = afterDiscount + tax;
    
    // Update display
    document.getElementById('subtotal').textContent = `₹${subtotal.toFixed(2)}`;
    document.getElementById('discountAmount').textContent = `-₹${discount.toFixed(2)}`;
    document.getElementById('tax').textContent = `₹${tax.toFixed(2)}`;
    document.getElementById('grandTotal').textContent = `₹${total.toFixed(2)}`;
    
    // Update payment balance
    updateBalance();
}

function updateQuantity(productId, newQuantity) {
    const quantity = parseInt(newQuantity);
    if (quantity > 0) {
        cart[productId].quantity = quantity;
        updateCartDisplay();
    }
}

function removeFromCart(productId) {
    delete cart[productId];
    updateCartDisplay();
    showToast('Item removed from cart');
}

function clearCart() {
    if (confirm('Clear entire cart?')) {
        cart = {};
        updateCartDisplay();
        showToast('Cart cleared');
    }
}

// Payment Functions
function updatePaymentFields() {
    const method = document.getElementById('paymentMethod').value;
    const amountPaid = document.getElementById('amountPaid');
    const balanceInfo = document.getElementById('balanceInfo');
    
    if (method === 'credit') {
        amountPaid.style.display = 'none';
        balanceInfo.classList.add('hidden');
    } else {
        amountPaid.style.display = 'block';
        updateBalance();
    }
}

function updateBalance() {
    const total = parseFloat(document.getElementById('grandTotal').textContent.replace('₹', ''));
    const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
    const balance = amountPaid - total;
    
    const balanceInfo = document.getElementById('balanceInfo');
    const balanceSpan = document.getElementById('balance');
    
    if (document.getElementById('paymentMethod').value !== 'credit') {
        balanceInfo.classList.remove('hidden');
        balanceSpan.textContent = `₹${Math.abs(balance).toFixed(2)}`;
        balanceSpan.className = balance >= 0 ? 'font-bold text-green-600' : 'font-bold text-red-600';
    }
}

function processCheckout() {
    const total = parseFloat(document.getElementById('grandTotal').textContent.replace('₹', ''));
    const paymentMethod = document.getElementById('paymentMethod').value;
    const customerId = document.getElementById('customerSelect').value;
    
    if (Object.keys(cart).length === 0) {
        showToast('Cart is empty!', 'error');
        return;
    }
    
    const orderData = {
        items: Object.values(cart),
        subtotal: parseFloat(document.getElementById('subtotal').textContent.replace('₹', '')),
        discount: parseFloat(document.getElementById('discountAmount').textContent.replace('-₹', '')),
        tax: parseFloat(document.getElementById('tax').textContent.replace('₹', '')),
        total: total,
        payment_method: paymentMethod,
        customer_id: customerId || null
    };
    
    if (paymentMethod !== 'credit') {
        const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
        if (amountPaid < total) {
            showToast('Insufficient payment!', 'error');
            return;
        }
        orderData.amount_paid = amountPaid;
    }
    
    fetch('api/billing.php?action=checkout', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(orderData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Sale completed successfully!', 'success');
            cart = {};
            updateCartDisplay();
            // Print receipt or show success modal
            if (confirm('Print receipt?')) {
                printReceipt(data.invoice_id);
            }
        } else {
            showToast(data.message || 'Checkout failed', 'error');
        }
    });
}

// Modal Functions
function showBarcodeScanner() {
    document.getElementById('barcodeModal').classList.remove('hidden');
    document.getElementById('barcodeInput').focus();
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}

function showManualAddModal() {
    // Implementation for manual add modal
    showToast('Manual add modal - feature coming soon!');
}

function showAddCustomerModal() {
    // Implementation for add customer modal
    showToast('Add customer modal - feature coming soon!');
}

// Utility Functions
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 px-4 py-3 rounded-lg text-white z-50 ${
        type === 'success' ? 'bg-green-600' : 'bg-red-600'
    }`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    updateCartDisplay();
    updatePaymentFields();
    
    // Load customers
    fetch('api/billing.php?action=get_customers')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const select = document.getElementById('customerSelect');
                data.customers.forEach(customer => {
                    const option = document.createElement('option');
                    option.value = customer.id;
                    option.textContent = `${customer.name} (${customer.phone})`;
                    select.appendChild(option);
                });
            }
        });
});
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
