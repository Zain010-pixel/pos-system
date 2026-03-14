// Professional POS System Logic
let cart = {};
let customers = [];
let currentInvoice = null;
let barcodeBuffer = '';
let barcodeTimeout = null;

// Initialize system
document.addEventListener('DOMContentLoaded', function() {
    initializePOS();
    loadCustomers();
    updateDateTime();
    setInterval(updateDateTime, 1000);
});

function initializePOS() {
    // Global scanner listener
    document.addEventListener('keypress', function(e) {
        // Only capture numeric input (barcode scanner)
        if (e.which >= 48 && e.which <= 57) {
            clearTimeout(barcodeTimeout);
            barcodeBuffer += String.fromCharCode(e.which);
            
            barcodeTimeout = setTimeout(() => {
                if (barcodeBuffer.length >= 8) {
                    processBarcode(barcodeBuffer);
                    barcodeBuffer = '';
                }
            }, 100);
        } else if (e.which === 13) { // Enter key
            clearTimeout(barcodeTimeout);
            if (barcodeBuffer.length >= 8) {
                processBarcode(barcodeBuffer);
                barcodeBuffer = '';
            }
        }
    });

    // Product search listener
    document.getElementById('productSearch').addEventListener('input', function(e) {
        const query = e.target.value.trim();
        if (query.length >= 2) {
            searchProducts(query);
        } else {
            hideSearchResults();
        }
    });

    // Manual product search
    document.getElementById('manualProductName').addEventListener('input', function(e) {
        const query = e.target.value.trim();
        if (query.length >= 2) {
            searchManualProducts(query);
        } else {
            document.getElementById('manualSearchResults').innerHTML = '';
        }
    });

    // Payment method change
    document.getElementById('paymentMethod').addEventListener('change', updatePaymentFields);
    
    // Discount input
    document.getElementById('discountInput').addEventListener('input', updateCartCalculations);
    
    // Paid amount input
    document.getElementById('paidAmount').addEventListener('input', updatePaymentCalculations);
}

// Update date and time
function updateDateTime() {
    const now = new Date();
    const options = { 
        weekday: 'short', 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric', 
        hour: '2-digit', 
        minute: '2-digit' 
    };
    document.getElementById('currentTime').textContent = now.toLocaleDateString('en-US', options);
}

// Load customers from database
async function loadCustomers() {
    try {
        const response = await fetch('sale_clean_new.php?action=get_customers');
        const data = await response.json();
        
        if (data.success) {
            customers = data.customers;
            updateCustomerDropdown();
        }
    } catch (error) {
        console.error('Failed to load customers:', error);
    }
}

// Update customer dropdown
function updateCustomerDropdown() {
    const select = document.getElementById('customerSelect');
    select.innerHTML = '<option value="">Walk-in Customer</option>';
    
    customers.forEach(customer => {
        const option = document.createElement('option');
        option.value = customer.id;
        option.textContent = `${customer.name} (Balance: ₹${parseFloat(customer.balance).toFixed(2)})`;
        select.appendChild(option);
    });
}

// Load customer information
function loadCustomerInfo(customerId) {
    const customer = customers.find(c => c.id == customerId);
    if (customer) {
        document.getElementById('customerInfo').classList.remove('hidden');
        document.getElementById('customerBalance').textContent = `₹${parseFloat(customer.balance).toFixed(2)}`;
        document.getElementById('customerPurchases').textContent = customer.total_purchases || 0;
    } else {
        document.getElementById('customerInfo').classList.add('hidden');
    }
}

// Process barcode/QR code
async function processBarcode(barcode) {
    showScannerStatus('Scanning...', true);
    
    try {
        // First try as barcode
        try {
            let response = await fetch(`sale_clean_new.php?action=search_barcode&barcode=${encodeURIComponent(barcode)}`);
            let data = await response.json();
            
            if (data.success && data.product) {
                addProductToCart(data.product);
                showScannerStatus('Product Found: ' + data.product.name, false);
            } else {
                // Try as QR code
                try {
                    const qrData = JSON.parse(barcode);
                    if (qrData.product_id) {
                        response = await fetch(`sale_clean_new.php?action=get_product&id=${qrData.product_id}`);
                        data = await response.json();
                        
                        if (data.success) {
                            addProductToCart(data.product);
                            showScannerStatus('QR Product Found: ' + data.product.name, false);
                        }
            // Try as QR code
            try {
                const qrData = JSON.parse(barcode);
                if (qrData.product_id) {
                    response = await fetch(`sale_clean_new.php?action=get_product&id=${qrData.product_id}`);
                    data = await response.json();
                    
                    if (data.success) {
                        addProductToCart(data.product);
                        showScannerStatus('QR Product Found: ' + data.product.name, false);
                    }
                }
            } catch (e) {
                showScannerStatus('Product Not Found', false);
                showToast('Product not found', 'error');
            }
        }
    } catch (error) {
        showScannerStatus('Scan Error', false);
        showToast('Scan error', 'error');
        console.error('Scan error:', error);
    }
}

// Search products
async function searchProducts(query) {
    try {
        const response = await fetch(`sale_clean_new.php?action=search_products&query=${encodeURIComponent(query)}`);
        const data = await response.json();
        
        if (data.success && data.products.length > 0) {
            displaySearchResults(data.products);
        } else {
            hideSearchResults();
        }
    } catch (error) {
        showToast('Search error', 'error');
        console.error('Search error:', error);
    }
}

// Search manual products
async function searchManualProducts(query) {
    try {
        const response = await fetch(`sale_clean_new.php?action=search_products&query=${encodeURIComponent(query)}`);
        const data = await response.json();
        
        if (data.success && data.products.length > 0) {
            let html = '';
            data.products.forEach(product => {
                const stockClass = product.stock <= 5 ? 'out-of-stock' : (product.stock <= 10 ? 'low-stock' : '');
                const stockText = product.stock <= 5 ? 'OUT OF STOCK' : `Stock: ${product.stock}`;
                
                html += `
                    <div onclick="selectManualProduct(${product.id})" 
                         class="p-3 hover:bg-blue-50 cursor-pointer border-b border-gray-100 ${stockClass}">
                        <div class="flex justify-between items-center">
                            <div>
                                <div class="font-semibold text-gray-900">${product.name}</div>
                                <div class="text-sm text-gray-600">${product.category} | ${stockText}</div>
                            </div>
                            <div class="text-lg font-bold ${product.stock <= 5 ? 'text-red-600' : 'text-green-600'}">
                                ₹${parseFloat(product.sale_price).toFixed(2)}
                            </div>
                        </div>`;
            });
            
            document.getElementById('manualSearchResults').innerHTML = html;
        } else {
            document.getElementById('manualSearchResults').innerHTML = '<div class="p-3 text-gray-500">No products found</div>';
        }
    } catch (error) {
        showToast('Search error', 'error');
        console.error('Search error:', error);
    }
}

// Display search results
function displaySearchResults(products) {
    let html = '';
    products.forEach(product => {
        const stockClass = product.stock <= 5 ? 'out-of-stock' : (product.stock <= 10 ? 'low-stock' : '');
        const stockText = `Stock: ${product.stock}`;
        
        html += `
            <div onclick="addProductToCart(${JSON.stringify(product).replace(/"/g, '&quot;')})" 
                 class="p-3 hover:bg-blue-50 cursor-pointer border-b border-gray-100 ${stockClass}">
                <div class="flex justify-between items-center">
                    <div>
                        <div class="font-semibold text-gray-900">${product.name}</div>
                        <div class="text-sm text-gray-600">${product.category} | ${stockText}</div>
                    </div>
                    <div class="text-lg font-bold ${product.stock <= 5 ? 'text-red-600' : 'text-green-600'}">
                        ₹${parseFloat(product.sale_price).toFixed(2)}
                    </div>
                </div>`;
    });
    
    document.getElementById('searchResults').innerHTML = html;
    document.getElementById('searchResults').classList.remove('hidden');
}

// Add product to cart
function addProductToCart(product) {
    const productId = product.id.toString();
    
    // Check if product exists in cart
    if (cart[productId]) {
        // Update existing item
        const newQuantity = cart[productId].quantity + 1;
        
        // Check stock availability
        if (newQuantity > product.stock) {
            showToast(`Insufficient stock! Only ${product.stock} units available.`, 'error');
            showScannerStatus('Low Stock Warning', false);
            return;
        }
        
        cart[productId].quantity = newQuantity;
    } else {
        // Add new item
        cart[productId] = {
            id: product.id,
            name: product.name,
            category: product.category,
            price: parseFloat(product.sale_price),
            stock: product.stock,
            quantity: 1,
            product_code: product.product_code || product.barcode
        };
    }
    
    updateCartDisplay();
    showToast(`${product.name} added to cart`, 'success');
}

// Update cart display
function updateCartDisplay() {
    const cartContainer = document.getElementById('cartContainer');
    const emptyCart = document.getElementById('emptyCart');
    const cartItems = document.getElementById('cartItems');
    const cartSummary = document.getElementById('cartSummary');
    
    if (Object.keys(cart).length === 0) {
        emptyCart.classList.remove('hidden');
        cartItems.classList.add('hidden');
        cartSummary.classList.add('hidden');
        disableActionButtons(true);
        return;
    }
    
    emptyCart.classList.add('hidden');
    cartItems.classList.remove('hidden');
    cartSummary.classList.remove('hidden');
    
    // Generate cart table
    let html = '<table class="w-full"><thead class="bg-gray-100"><tr><th class="px-4 py-2 text-left">Product</th><th class="px-4 py-2 text-center">Price</th><th class="px-4 py-2 text-center">Qty</th><th class="px-4 py-2 text-right">Subtotal</th><th class="px-4 py-2 text-center">Action</th></tr></thead><tbody>';
    
    let grossTotal = 0;
    
    Object.values(cart).forEach(item => {
        const subtotal = item.price * item.quantity;
        grossTotal += subtotal;
        
        html += `
            <tr class="border-b hover:bg-gray-50">
                <td class="px-4 py-2">
                    <div class="font-medium text-gray-900">${item.name}</div>
                </td>
                <td class="px-4 py-2 text-center">₹${item.price.toFixed(2)}</td>
                <td class="px-4 py-2 text-center">
                    <div class="flex items-center justify-center space-x-2">
                        <button onclick="updateQuantity(${item.id}, ${item.quantity - 1})" 
                                class="w-6 h-6 bg-red-100 text-red-600 rounded hover:bg-red-200">
                            <i class="fas fa-minus text-xs"></i>
                        </button>
                        <span class="font-semibold">${item.quantity}</span>
                        <button onclick="updateQuantity(${item.id}, ${item.quantity + 1})" 
                                class="w-6 h-6 bg-green-100 text-green-600 rounded hover:bg-green-200">
                            <i class="fas fa-plus text-xs"></i>
                        </button>
                    </div>
                </td>
                <td class="px-4 py-2 text-right font-bold">₹${subtotal.toFixed(2)}</td>
                <td class="px-4 py-2 text-center">
                    <button onclick="removeFromCart(${item.id})" 
                            class="w-6 h-6 bg-red-100 text-red-600 rounded hover:bg-red-200">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </td>
            </tr>`;
    });
    
    html += '</tbody></table>';
    cartItems.innerHTML = html;
    
    updateCartCalculations();
    disableActionButtons(false);
}

// Update cart calculations
function updateCartCalculations() {
    const discountPercentage = parseFloat(document.getElementById('discountInput').value) || 0;
    const grossTotal = Object.values(cart).reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const discountAmount = grossTotal * (discountPercentage / 100);
    const grandTotal = grossTotal - discountAmount;
    
    document.getElementById('grossTotal').textContent = `₹${grossTotal.toFixed(2)}`;
    document.getElementById('discountAmount').textContent = `-₹${discountAmount.toFixed(2)}`;
    document.getElementById('grandTotal').textContent = `₹${grandTotal.toFixed(2)}`;
    
    updatePaymentCalculations();
}

// Update payment fields
function updatePaymentFields() {
    const paymentMethod = document.getElementById('paymentMethod').value;
    const changeAmount = document.getElementById('changeAmount');
    const balanceAmount = document.getElementById('balanceAmount');
    const paidAmountInput = document.getElementById('paidAmount');
    
    if (paymentMethod === 'credit') {
        changeAmount.classList.add('hidden');
        balanceAmount.classList.remove('hidden');
        paidAmountInput.value = '0.00';
        paidAmountInput.disabled = true;
    } else if (paymentMethod === 'partial') {
        changeAmount.classList.add('hidden');
        balanceAmount.classList.remove('hidden');
        paidAmountInput.disabled = false;
    } else {
        changeAmount.classList.remove('hidden');
        balanceAmount.classList.add('hidden');
        paidAmountInput.disabled = false;
    }
    
    updatePaymentCalculations();
}

// Update payment calculations
function updatePaymentCalculations() {
    const grandTotalText = document.getElementById('grandTotal').textContent;
    const grandTotal = parseFloat(grandTotalText.replace('₹', '').replace(',', ''));
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const paymentMethod = document.getElementById('paymentMethod').value;
    
    if (paymentMethod === 'credit') {
        const balanceDiv = document.getElementById('balanceAmount');
        const balanceSpan = balanceDiv.querySelector('span');
        balanceSpan.textContent = `₹${grandTotal.toFixed(2)}`;
    } else if (paymentMethod === 'partial') {
        const balanceDiv = document.getElementById('balanceAmount');
        const balanceSpan = balanceDiv.querySelector('span');
        const balance = grandTotal - paidAmount;
        balanceSpan.textContent = `₹${balance.toFixed(2)}`;
    } else {
        const changeDiv = document.getElementById('changeAmount');
        const changeSpan = changeDiv.querySelector('span');
        const change = paidAmount - grandTotal;
        if (change >= 0) {
            changeSpan.textContent = `₹${change.toFixed(2)}`;
            changeDiv.classList.remove('hidden');
        }
    }
}

// Update quantity
function updateQuantity(productId, newQuantity) {
    if (newQuantity <= 0) {
        removeFromCart(productId);
        return;
    }
    
    const item = cart[productId];
    if (!item) return;
    
    if (newQuantity > item.stock) {
        showToast(`Insufficient stock! Only ${item.stock} units available.`, 'error');
        return;
    }
    
    item.quantity = newQuantity;
    updateCartDisplay();
}

// Remove from cart
function removeFromCart(productId) {
    delete cart[productId];
    updateCartDisplay();
    showToast('Product removed from cart', 'success');
}

// Apply discount
function applyDiscount() {
    updateCartCalculations();
    showToast('Discount applied', 'success');
}

// Complete sale
async function completeSale() {
    if (Object.keys(cart).length === 0) {
        showToast('Cart is empty!', 'error');
        return;
    }
    
    const customerId = document.getElementById('customerSelect').value;
    const paymentMethod = document.getElementById('paymentMethod').value;
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const grandTotalText = document.getElementById('grandTotal').textContent;
    const grandTotal = parseFloat(grandTotalText.replace('₹', '').replace(',', ''));
    
    // Validate payment
    if (paymentMethod === 'credit' && !customerId) {
        showToast('Customer must be selected for credit sales!', 'error');
        return;
    }
    
    if (paymentMethod !== 'credit' && paidAmount < grandTotal) {
        showToast('Insufficient payment amount!', 'error');
        return;
    }
    
    const saleData = {
        customer_id: customerId || null,
        payment_method: paymentMethod,
        paid_amount: paidAmount,
        cart_items: Object.values(cart).map(item => ({
            product_id: item.id,
            quantity: item.quantity,
            price: item.price,
            cost_price: item.price * 0.7, // Estimated cost
            total: item.price * item.quantity
        })),
        discount_percentage: parseFloat(document.getElementById('discountInput').value) || 0,
        subtotal: document.getElementById('grossTotal').textContent,
        discount_amount: document.getElementById('discountAmount').textContent.replace('-', ''),
        tax: '₹0.00', // Calculate tax if needed
        total: document.getElementById('grandTotal').textContent
    };
    
    showLoading();
    
    try {
        const response = await fetch('sale_clean_new.php?action=checkout', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(saleData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentInvoice = data;
            showToast(`Sale completed! Invoice #${data.invoice_number}`, 'success');
            
            // Clear cart
            cart = {};
            updateCartDisplay();
            
            // Show receipt
            showReceipt(data);
            
            // Update customer balance
            if (customerId) {
                loadCustomers(); // Reload customer data
                loadCustomerInfo(customerId);
            }
            
            // Auto-print receipt
            setTimeout(() => {
                window.print();
            }, 1000);
            
        } else {
            showToast(data.message || 'Sale failed', 'error');
        }
    } catch (error) {
        showToast('Checkout error', 'error');
        console.error('Checkout error:', error);
    } finally {
        hideLoading();
    }
}

// Show receipt
function showReceipt(invoiceData) {
    const receiptContent = document.getElementById('receiptContent');
    
    let html = `
        <div class="text-center mb-4">
            <h2 class="text-xl font-bold">MANZAR COMPUTER</h2>
            <p class="text-sm">Receipt - Invoice #${invoiceData.invoice_number}</p>
            <p class="text-sm">${new Date().toLocaleString()}</p>
        </div>
        
        <div class="mb-4">
            <p><strong>Customer:</strong> ${invoiceData.customer_name || 'Walk-in Customer'}</p>
        </div>
        
        <table class="w-full mb-4">
            <thead>
                <tr class="border-b">
                    <th class="text-left py-1">Item</th>
                    <th class="text-center py-1">Qty</th>
                    <th class="text-right py-1">Price</th>
                    <th class="text-right py-1">Total</th>
                </tr>
            </thead>
            <tbody>`;
    
    // Add cart items to receipt
    Object.values(cart).forEach(item => {
        html += `
                <tr class="border-b">
                    <td class="py-1">${item.name}</td>
                    <td class="text-center py-1">${item.quantity}</td>
                    <td class="text-right py-1">₹${item.price.toFixed(2)}</td>
                    <td class="text-right py-1">₹${(item.price * item.quantity).toFixed(2)}</td>
                </tr>`;
    });
    
    html += `
            </tbody>
        </table>
        
        <div class="border-t pt-2">
            <div class="flex justify-between mb-1">
                <span><strong>Gross Total:</strong></span>
                <span>₹${invoiceData.subtotal}</span>
            </div>
            <div class="flex justify-between mb-1">
                <span><strong>Discount:</strong></span>
                <span>₹${invoiceData.discount_amount}</span>
            </div>
            <div class="flex justify-between mb-1">
                <span><strong>Grand Total:</strong></span>
                <span>₹${invoiceData.total}</span>
            </div>
            <div class="flex justify-between mb-1">
                <span><strong>Paid:</strong></span>
                <span>₹${invoiceData.paid_amount}</span>
            </div>`;
    
    if (invoiceData.change > 0) {
        html += `
            <div class="flex justify-between mb-1">
                <span><strong>Change:</strong></span>
                <span>₹${invoiceData.change.toFixed(2)}</span>
            </div>`;
    }
    
    if (invoiceData.balance_amount > 0) {
        html += `
            <div class="flex justify-between mb-1">
                <span><strong>Balance Due:</strong></span>
                <span>₹${invoiceData.balance_amount.toFixed(2)}</span>
            </div>`;
    }
    
    html += `
        </div>
        
        <div class="text-center mt-4 text-sm">
            <p>Thank you for your business!</p>
            <p>For any queries, please contact us</p>
        </div>`;
    
    receiptContent.innerHTML = html;
    document.getElementById('receiptModal').classList.remove('hidden');
}

// UI Functions
function showManualEntry() {
    document.getElementById('manualEntryModal').classList.remove('hidden');
    document.getElementById('manualProductName').focus();
}

function closeManualEntryModal() {
    document.getElementById('manualEntryModal').classList.add('hidden');
    document.getElementById('manualProductName').value = '';
    document.getElementById('manualQuantity').value = '1';
    document.getElementById('manualSearchResults').innerHTML = '';
}

function selectManualProduct(productId) {
    const product = Object.values(cart).find(item => item.id == productId);
    if (product) {
        document.getElementById('manualProductName').value = product.name;
        document.getElementById('manualQuantity').value = 1;
    }
}

function addManualProduct() {
    const productName = document.getElementById('manualProductName').value.trim();
    const quantity = parseInt(document.getElementById('manualQuantity').value) || 1;
    
    if (!productName) {
        showToast('Please select a product', 'error');
        return;
    }
    
    // Find product from search results
    const products = Array.from(document.querySelectorAll('#manualSearchResults > div'));
    const selectedProduct = products.find(p => p.textContent.includes(productName));
    
    if (selectedProduct) {
        const productData = JSON.parse(selectedProduct.getAttribute('onclick').match(/\{[^}]+\}/)[0]);
        productData.quantity = quantity;
        addProductToCart(productData);
        closeManualEntryModal();
    } else {
        showToast('Product not found', 'error');
    }
}

function showAddCustomerModal() {
    document.getElementById('addCustomerModal').classList.remove('hidden');
    document.getElementById('customerName').focus();
}

function closeAddCustomerModal() {
    document.getElementById('addCustomerModal').classList.add('hidden');
    document.getElementById('addCustomerForm').reset();
}

async function addNewCustomer() {
    const formData = new FormData(document.getElementById('addCustomerForm'));
    
    try {
        const response = await fetch('sale_clean_new.php?action=add_customer', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showToast('Customer added successfully', 'success');
            closeAddCustomerModal();
            loadCustomers(); // Reload customer list
        } else {
            showToast(data.message || 'Failed to add customer', 'error');
        }
    } catch (error) {
        showToast('Error adding customer', 'error');
        console.error('Customer error:', error);
    }
}

function printReceipt() {
    if (currentInvoice) {
        showReceipt(currentInvoice);
    } else {
        showToast('No receipt to print', 'error');
    }
}

async function sendWhatsApp() {
    if (!currentInvoice) {
        showToast('No invoice to send', 'error');
        return;
    }
    
    try {
        const response = await fetch(`sale_clean_new.php?action=get_whatsapp_message&invoice_id=${currentInvoice.invoice_id}`);
        const data = await response.json();
        
        if (data.success) {
            const message = data.message;
            const whatsappUrl = `https://api.whatsapp.com/send?phone=&text=${encodeURIComponent(message)}`;
            window.open(whatsappUrl, '_blank');
        } else {
            showToast('Failed to generate WhatsApp message', 'error');
        }
    } catch (error) {
        showToast('Error sending WhatsApp', 'error');
        console.error('WhatsApp error:', error);
    }
}

function showStockInfo() {
    // This would open a stock management modal
    showToast('Stock management feature coming soon!', 'info');
}

function clearSearch() {
    document.getElementById('productSearch').value = '';
    document.getElementById('searchResults').innerHTML = '';
    document.getElementById('searchResults').classList.add('hidden');
}

function hideSearchResults() {
    document.getElementById('searchResults').innerHTML = '';
    document.getElementById('searchResults').classList.add('hidden');
}

function showScannerStatus(message, active = false) {
    const statusElement = document.getElementById('scannerStatus');
    const textElement = document.getElementById('scannerText');
    
    statusElement.textContent = message;
    
    if (active) {
        statusElement.classList.add('scanner-active');
    } else {
        statusElement.classList.remove('scanner-active');
    }
}

function disableActionButtons(disabled) {
    document.getElementById('completeSaleBtn').disabled = disabled;
    document.getElementById('printBtn').disabled = disabled;
    document.getElementById('whatsappBtn').disabled = disabled;
}

function showLoading() {
    // Show loading indicator
    showToast('Processing...', 'info');
}

function hideLoading() {
    // Hide loading indicator
}

function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    
    const bgColor = type === 'success' ? 'bg-green-600' : 
                     type === 'error' ? 'bg-red-600' : 'bg-blue-600';
    
    toast.className = `${bgColor} text-white px-4 py-2 rounded-lg shadow-lg transform transition-all duration-300 translate-x-full`;
    toast.textContent = message;
    
    toastContainer.appendChild(toast);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => {
            toastContainer.removeChild(toast);
        }, 300);
    }, 3000);
}

function closeReceiptModal() {
    document.getElementById('receiptModal').classList.add('hidden');
}
