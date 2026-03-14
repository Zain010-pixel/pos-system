<?php
$title = 'Billing';
$pageTitle = 'Point of Sale';
ob_start();
?>

<!-- Add Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<!-- Add QuaggaJS for barcode scanning -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.css" />
<!-- Add Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- Add QuaggaJS for barcode scanning -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js"></script>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Point of Sale</h1>
    <p class="text-gray-600 mt-1">Process sales and manage customer orders</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Product Search and Cart -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Product Search -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4">
                <h2 class="text-xl font-semibold text-white flex items-center">
                    <i class="fas fa-search mr-3"></i>Add Products
                </h2>
            </div>
            
            <div class="p-6">
            
            <div class="space-y-4">
                <div class="relative">
                    <input type="text" id="productSearch" placeholder="Search products by name or scan barcode..." 
                           class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-gray-900 placeholder-gray-500 bg-gray-50 transition-all duration-200"
                           autocomplete="off">
                    <i class="fas fa-search absolute left-4 top-4 text-gray-400"></i>
                </div>
                
                <!-- Action Buttons -->
                <div class="flex items-center space-x-3">
                    <!-- Automated Scanner Status -->
                    <div class="flex items-center space-x-2 px-3 py-2 bg-green-100 border border-green-300 rounded-lg">
                        <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                        <span class="text-green-700 font-medium text-sm">Scanner Active</span>
                    </div>
                    
                    <button onclick="openBarcodeScanner()" class="px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center font-medium shadow-md">
                        <i class="fas fa-barcode mr-2"></i>Manual Scan
                    </button>
                    
                    <button onclick="openManualAddModal()" class="px-4 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition flex items-center font-medium shadow-md">
                        <i class="fas fa-plus mr-2"></i>Manual Add
                    </button>
                </div>
                
                <div id="searchResults" class="hidden max-h-64 overflow-y-auto border border-gray-200 rounded-lg shadow-lg bg-white mt-2"></div>
                
                <!-- Scanner Instructions -->
                <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                    <div class="flex items-start space-x-2">
                        <i class="fas fa-info-circle text-blue-600 mt-0.5"></i>
                        <div class="text-sm text-blue-800">
                            <p class="font-medium mb-1">🔥 Automated Scanner Active</p>
                            <p class="text-xs">Simply scan any barcode with your scanner - products will be automatically added to cart. No clicking required!</p>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
        
        <!-- Cart Items -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-semibold text-white flex items-center">
                        <i class="fas fa-shopping-cart mr-3"></i>Shopping Cart
                    </h2>
                    <button onclick="clearCart()" class="text-white hover:text-red-200 text-sm transition-colors flex items-center">
                        <i class="fas fa-trash mr-1"></i>Clear
                    </button>
                </div>
            </div>
            
            <div class="p-6">
                <div id="cartItems" class="overflow-x-auto">
                    <!-- Cart Table Structure -->
                    <table class="w-full" id="cartTable" style="display: none;">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Item Name</th>
                                <th class="text-center py-3 px-4 text-sm font-semibold text-gray-700">Unit Price</th>
                                <th class="text-center py-3 px-4 text-sm font-semibold text-gray-700">Qty</th>
                                <th class="text-right py-3 px-4 text-sm font-semibold text-gray-700">Subtotal</th>
                                <th class="text-center py-3 px-4 text-sm font-semibold text-gray-700">Action</th>
                            </tr>
                        </thead>
                        <tbody id="cartTableBody">
                            <!-- Cart items will be inserted here -->
                        </tbody>
                    </table>
                    
                    <!-- Empty Cart State -->
                    <div id="emptyCartState" class="text-center text-gray-500 py-12">
                        <i class="fas fa-shopping-cart text-6xl mb-4 text-gray-300"></i>
                        <p class="text-lg font-medium">Your cart is empty</p>
                        <p class="text-sm text-gray-400 mt-2">Add products to get started</p>
                    </div>
                </div>
                
                <!-- Cart Summary -->
                <div id="cartSummary" class="mt-8 pt-6 border-t-2 border-gray-200 hidden">
                    <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg p-4">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-calculator mr-2"></i>Order Summary
                        </h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center py-2">
                                <span class="text-gray-600 font-medium">Gross Subtotal:</span>
                                <span id="grossSubtotal" class="text-lg font-semibold text-gray-900">₹0.00</span>
                            </div>
                            <div class="flex justify-between items-center py-2">
                                <span class="text-gray-600 font-medium">Discount Amount:</span>
                                <span id="discountAmount" class="text-lg font-semibold text-red-600">-₹0.00</span>
                            </div>
                            <div class="flex justify-between items-center py-2">
                                <span class="text-gray-600 font-medium">Tax (5%):</span>
                                <span id="tax" class="text-lg font-semibold text-blue-600">₹0.00</span>
                            </div>
                            <div class="flex justify-between items-center pt-4 border-t-2 border-gray-300">
                                <span class="text-xl font-bold text-gray-900">Grand Total:</span>
                                <span id="grandTotal" class="text-2xl font-bold text-green-600">₹0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Customer and Payment -->
    <div class="space-y-6">
        <!-- Customer Selection -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-4">
                <h2 class="text-xl font-semibold text-white flex items-center">
                    <i class="fas fa-user-friends mr-3"></i>Customer Information
                </h2>
            </div>
            
            <div class="p-6">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-user mr-2 text-gray-400"></i>Customer
                    </label>
                    <select id="customerSelect" onchange="loadCustomerInfo()" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-gray-50 transition-all duration-200">
                        <option value="">Select Customer</option>
                        <option value="walk-in">Walk-in Customer</option>
                        <option value="new-customer">+ Add New Customer</option>
                    </select>
                </div>
                
                <div id="customerInfo" class="hidden">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                            <input type="text" id="customerName" readonly class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                            <input type="text" id="customerPhone" readonly class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
        
        <!-- Payment Section -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="bg-gradient-to-r from-purple-600 to-pink-600 px-6 py-4">
                <h2 class="text-xl font-semibold text-white flex items-center">
                    <i class="fas fa-credit-card mr-3"></i>Payment Details
                </h2>
            </div>
            
            <div class="p-6">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-money-bill-wave mr-2 text-gray-400"></i>Payment Method
                    </label>
                    <select id="paymentMethod" onchange="updatePaymentFields()" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 bg-gray-50 transition-all duration-200">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="mobile">Mobile Payment</option>
                        <option value="credit">Credit (Udhari)</option>
                        <option value="partial">Partial Payment</option>
                    </select>
                </div>
                
                <div id="paymentFields">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Total Amount</label>
                            <input type="text" id="totalAmount" readonly class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-lg font-semibold" value="Rs0.00">
                        </div>
                        
                        <div id="paidAmountDiv">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Amount Paid</label>
                            <input type="number" id="paidAmount" placeholder="Enter amount paid..." class="w-full px-3 py-2 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        </div>
                        
                        <div id="balanceDiv" class="hidden">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Balance Due</label>
                            <input type="text" id="balanceDue" readonly class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-red-50 text-red-700 font-semibold">
                        </div>
                    </div>
                </div>
                
                <div class="mt-6 space-y-3">
                    <button onclick="processCheckout()" class="w-full px-6 py-3 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg hover:from-green-700 hover:to-emerald-700 transition font-semibold text-lg shadow-lg">
                        <i class="fas fa-check-circle mr-2"></i>Complete Sale
                    </button>
                    
                    <div class="grid grid-cols-2 gap-3">
                        <button onclick="printReceipt()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition flex items-center justify-center">
                            <i class="fas fa-print mr-2"></i>Print
                        </button>
                        
                        <button onclick="sendWhatsApp()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center justify-center">
                            <i class="fas fa-whatsapp mr-2"></i>WhatsApp
                        </button>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </div>
</div>

<!-- Barcode Scanner Modal with Camera -->
<div id="barcodeScannerModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-4xl w-full mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold flex items-center">
                <i class="fas fa-camera mr-2 text-green-600"></i>
                Camera Barcode Scanner
            </h3>
            <button onclick="closeBarcodeScanner()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="space-y-4">
            <!-- Camera View -->
            <div class="relative">
                <video id="cameraVideo" class="w-full h-64 bg-black rounded-lg object-cover" autoplay playsinline></video>
                <canvas id="scanCanvas" class="hidden"></canvas>
                
                <!-- Scanner Overlay -->
                <div class="absolute inset-0 pointer-events-none">
                    <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2">
                        <div class="w-64 h-32 border-2 border-green-400 rounded-lg">
                            <div class="absolute top-0 left-0 w-8 h-8 border-t-4 border-l-4 border-green-400 rounded-tl-lg"></div>
                            <div class="absolute top-0 right-0 w-8 h-8 border-t-4 border-r-4 border-green-400 rounded-tr-lg"></div>
                            <div class="absolute bottom-0 left-0 w-8 h-8 border-b-4 border-l-4 border-green-400 rounded-bl-lg"></div>
                            <div class="absolute bottom-0 right-0 w-8 h-8 border-b-4 border-r-4 border-green-400 rounded-br-lg"></div>
                            
                            <!-- Scanning Line -->
                            <div class="absolute top-0 left-0 right-0 h-0.5 bg-red-500 animate-pulse"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Camera Status -->
                <div id="cameraStatus" class="absolute top-4 left-4 bg-black bg-opacity-70 text-white px-3 py-1 rounded-full text-sm">
                    <i class="fas fa-circle text-red-500 mr-2 animate-pulse"></i>
                    Camera Off
                </div>
            </div>
            
            <!-- Camera Controls -->
            <div class="flex items-center justify-center space-x-4">
                <button onclick="startCamera()" class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center">
                    <i class="fas fa-video mr-2"></i>
                    Start Camera
                </button>
                
                <button onclick="stopCamera()" class="px-6 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 transition flex items-center">
                    <i class="fas fa-stop mr-2"></i>
                    Stop Camera
                </button>
                
                <button onclick="switchCamera()" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
                    <i class="fas fa-sync-alt mr-2"></i>
                    Switch Camera
                </button>
            </div>
            
            <!-- Manual Input -->
            <div class="border-t pt-4">
                <p class="text-sm text-gray-600 mb-2 text-center">Or enter barcode manually:</p>
                <div class="flex space-x-2">
                    <input type="text" id="manualBarcode" placeholder="Enter barcode manually..." 
                           class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button onclick="searchByBarcode()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-search mr-2"></i>Search
                    </button>
                </div>
            </div>
            
            <!-- Instructions -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                <div class="flex items-start space-x-2">
                    <i class="fas fa-info-circle text-blue-600 mt-0.5"></i>
                    <div class="text-sm text-blue-800">
                        <p class="font-medium">📷 Camera Scanner Instructions:</p>
                        <ul class="text-xs mt-1 space-y-1">
                            <li>• Click "Start Camera" to activate camera</li>
                            <li>• Position barcode within the green frame</li>
                            <li>• Camera will auto-detect and scan barcodes</li>
                            <li>• Works with both front and back cameras</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
            
            <div id="scannerResult" class="mt-4"></div>
        </div>
    </div>
</div>

<!-- Manual Add Modal -->
<div id="manualAddModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-2xl w-full mx-4">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold">Manual Product Add</h3>
            <button onclick="closeManualAddModal()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product Name/Code</label>
                <input type="text" id="manualProductName" placeholder="Type product name or code..." 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>
            
            <div id="manualProductResults" class="max-h-48 overflow-y-auto border border-gray-200 rounded-lg"></div>
        </div>
    </div>
</div>

<script>
// Global variables
let cart = {};
let barcodeBuffer = '';
let barcodeTimeout;
let searchTimeout;
let currentCustomer = null;

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    initializeBarcodeScanner();
    setupEventListeners();
    loadCart();
});

// Initialize Barcode Scanner - Always Active
function initializeBarcodeScanner() {
    let scannerActive = true;
    
    document.addEventListener('keydown', function(e) {
        // Ignore if typing in search field or other inputs
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
            return;
        }
        
        // Barcode scanners typically send numbers quickly followed by Enter
        if (e.key >= '0' && e.key <= '9') {
            clearTimeout(barcodeTimeout);
            barcodeBuffer += e.key;
            
            // Show scanning indicator
            showScanningIndicator();
            
            // Reset buffer after 100ms of no input
            barcodeTimeout = setTimeout(() => {
                barcodeBuffer = '';
                hideScanningIndicator();
            }, 100);
        } else if (e.key === 'Enter' && barcodeBuffer.length > 0) {
            e.preventDefault();
            const barcode = barcodeBuffer.trim();
            barcodeBuffer = '';
            
            // Accept barcodes of 6+ characters (more flexible)
            if (barcode.length >= 6) {
                showScanningIndicator('Processing...');
                searchByBarcode(barcode);
            } else {
                hideScanningIndicator();
                showToast('Barcode too short', 'error');
            }
        }
    });
}

// Show scanning indicator
function showScanningIndicator(text = 'Scanning...') {
    let indicator = document.getElementById('barcodeIndicator');
    if (!indicator) {
        indicator = document.createElement('div');
        indicator.id = 'barcodeIndicator';
        indicator.className = 'fixed top-4 right-4 bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg z-50 flex items-center space-x-2';
        indicator.innerHTML = `
            <div class="w-3 h-3 bg-white rounded-full animate-pulse"></div>
            <span>${text}</span>
        `;
        document.body.appendChild(indicator);
    } else {
        indicator.querySelector('span').textContent = text;
    }
}

// Hide scanning indicator
function hideScanningIndicator() {
    const indicator = document.getElementById('barcodeIndicator');
    if (indicator) {
        setTimeout(() => {
            indicator.remove();
        }, 1000);
    }
}

// Setup Event Listeners
function setupEventListeners() {
    // Product search
    document.getElementById('productSearch').addEventListener('input', function() {
        const query = this.value.trim();
        if (query.length >= 2) {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                searchProducts(query);
            }, 300);
        } else {
            document.getElementById('searchResults').classList.add('hidden');
        }
    });
    
    // Payment method change
    document.getElementById('paymentMethod').addEventListener('change', updatePaymentFields);
    
    // Paid amount input
    document.getElementById('paidAmount').addEventListener('input', calculateChange);
}

// Search Products
function searchProducts(query) {
    fetch(`api/billing.php?action=search_products&query=${encodeURIComponent(query)}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displaySearchResults(data.products);
        } else {
            showToast(data.message || 'Search failed', 'error');
        }
    })
    .catch(error => {
        showToast('Error searching products', 'error');
        console.error('Search error:', error);
    });
}

// Search by Barcode - Enhanced with Auto-Add and Detailed Info
function searchByBarcode(barcode) {
    showScanningIndicator('Finding product...');
    
    fetch(`api/billing.php?action=search_barcode&barcode=${encodeURIComponent(barcode)}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.product) {
            showScanningIndicator('Adding to cart...');
            
            // Play beep sound
            playBeepSound();
            
            // Show detailed product notification
            showProductNotification(data.product);
            
            // Automatically add product to cart
            addToCart(data.product.id);
            
            // Flash cart indicator
            flashCartIndicator();
            
            setTimeout(() => {
                hideScanningIndicator();
            }, 1000);
        } else {
            hideScanningIndicator();
            playErrorSound();
            showToast(`❌ Product not found: ${barcode}`, 'error');
            
            // Show error animation
            document.getElementById('productSearch').classList.add('border-red-500');
            setTimeout(() => {
                document.getElementById('productSearch').classList.remove('border-red-500');
            }, 1000);
        }
    })
    .catch(error => {
        hideScanningIndicator();
        playErrorSound();
        showToast('❌ Barcode search failed', 'error');
        console.error('Barcode error:', error);
    });
}

// Play beep sound for successful scan
function playBeepSound() {
    // Create beep sound using Web Audio API
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioContext.createOscillator();
    const gainNode = audioContext.createGain();
    
    oscillator.connect(gainNode);
    gainNode.connect(audioContext.destination);
    
    oscillator.frequency.value = 800; // 800Hz beep
    oscillator.type = 'sine';
    
    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);
    
    oscillator.start(audioContext.currentTime);
    oscillator.stop(audioContext.currentTime + 0.1);
}

// Play error sound
function playErrorSound() {
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioContext.createOscillator();
    const gainNode = audioContext.createGain();
    
    oscillator.connect(gainNode);
    gainNode.connect(audioContext.destination);
    
    oscillator.frequency.value = 300; // Lower frequency for error
    oscillator.type = 'sawtooth';
    
    gainNode.gain.setValueAtTime(0.2, audioContext.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
    
    oscillator.start(audioContext.currentTime);
    oscillator.stop(audioContext.currentTime + 0.2);
}

// Show detailed product notification
function showProductNotification(product) {
    const notification = document.createElement('div');
    notification.className = 'fixed top-20 right-4 bg-green-600 text-white p-4 rounded-lg shadow-xl z-50 max-w-sm transform translate-x-full transition-transform duration-300';
    notification.innerHTML = `
        <div class="flex items-start space-x-3">
            <div class="flex-shrink-0">
                <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center">
                    <i class="fas fa-check text-green-600"></i>
                </div>
            </div>
            <div class="flex-1">
                <h4 class="font-semibold text-lg">✅ Product Scanned!</h4>
                <div class="mt-2 space-y-1 text-sm">
                    <p><strong>Name:</strong> ${product.name}</p>
                    <p><strong>Price:</strong> $${parseFloat(product.sale_price).toFixed(2)}</p>
                    <p><strong>Category:</strong> ${product.category || 'N/A'}</p>
                    <p><strong>Stock:</strong> ${product.stock} units</p>
                </div>
                <p class="mt-2 text-xs opacity-90">Added to cart automatically</p>
            </div>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

// Flash cart indicator when item is added
function flashCartIndicator() {
    const cartSection = document.querySelector('.bg-gradient-to-r.from-indigo-600');
    if (cartSection) {
        cartSection.classList.add('animate-pulse', 'bg-green-600');
        setTimeout(() => {
            cartSection.classList.remove('animate-pulse', 'bg-green-600');
        }, 1000);
    }
}

// Display Search Results
function displaySearchResults(products) {
    const resultsDiv = document.getElementById('searchResults');
    
    if (products.length === 0) {
        resultsDiv.innerHTML = '<div class="p-4 text-gray-500 text-center">No products found</div>';
    } else {
        let html = '<div class="divide-y divide-gray-200">';
        products.forEach(product => {
            const stockStatus = product.stock <= 5 ? 'text-red-600' : (product.stock <= 10 ? 'text-yellow-600' : 'text-green-600');
            html += `
                <div class="p-4 hover:bg-gray-50 cursor-pointer transition-colors" onclick="addToCart(${product.id})">
                    <div class="flex items-center justify-between">
                        <div class="flex-1">
                            <div class="font-semibold text-gray-900">${product.name}</div>
                            <div class="text-sm text-gray-500">
                                <i class="fas fa-barcode mr-1"></i>${product.product_code || product.id}
                            </div>
                            <div class="text-sm ${stockStatus}">
                                <i class="fas fa-box mr-1"></i>Stock: ${product.stock}
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-lg font-bold text-gray-900">Rs${parseFloat(product.sale_price).toFixed(2)}</div>
                        </div>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        resultsDiv.innerHTML = html;
    }
    
    resultsDiv.classList.remove('hidden');
}

// Add to Cart
function addToCart(productId) {
    fetch(`api/billing.php?action=add_to_cart`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: 1
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            loadCart();
            showToast('Product added to cart', 'success');
            document.getElementById('searchResults').classList.add('hidden');
            document.getElementById('productSearch').value = '';
        } else {
            showToast(data.message || 'Failed to add product', 'error');
        }
    })
    .catch(error => {
        showToast('Error adding to cart', 'error');
        console.error('Add to cart error:', error);
    });
}

// Load Cart
function loadCart() {
    fetch(`api/billing.php?action=get_cart`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayCart(data.cart);
            updateCartSummary(data.cart);
        }
    })
    .catch(error => {
        console.error('Load cart error:', error);
    });
}

// Display Cart
function displayCart(cartItems) {
    const cartTable = document.getElementById('cartTable');
    const cartTableBody = document.getElementById('cartTableBody');
    const emptyState = document.getElementById('emptyCartState');
    
    if (cartItems.length === 0) {
        cartTable.style.display = 'none';
        emptyState.style.display = 'block';
        return;
    }
    
    cartTable.style.display = 'table';
    emptyState.style.display = 'none';
    
    let html = '';
    cartItems.forEach((item, index) => {
        html += `
            <tr class="border-b hover:bg-gray-50">
                <td class="py-3 px-4">
                    <div class="font-medium text-gray-900">${item.name}</div>
                    <div class="text-sm text-gray-500">S/N: ${item.serial_number || 'N/A'}</div>
                    <div class="text-sm text-gray-500">Warranty: ${item.warranty || 'N/A'}</div>
                </td>
                <td class="py-3 px-4 text-center">Rs${parseFloat(item.price).toFixed(2)}</td>
                <td class="py-3 px-4 text-center">
                    <input type="number" value="${item.quantity}" min="1" max="${item.stock || 99}" 
                           onchange="updateCartItemQuantity(${index}, this.value)"
                           class="w-20 px-2 py-1 border border-gray-300 rounded text-center">
                </td>
                <td class="py-3 px-4 text-right font-semibold">Rs${parseFloat(item.subtotal).toFixed(2)}</td>
                <td class="py-3 px-4 text-center">
                    <button onclick="removeFromCart(${index})" class="text-red-600 hover:text-red-800 transition-colors">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;
    });
    
    cartTableBody.innerHTML = html;
}

// Update Cart Summary
function updateCartSummary(cartItems) {
    const summaryDiv = document.getElementById('cartSummary');
    const totalAmount = document.getElementById('totalAmount');
    const grandTotal = document.getElementById('grandTotal');
    
    if (cartItems.length === 0) {
        summaryDiv.classList.add('hidden');
        totalAmount.value = 'Rs0.00';
        grandTotal.textContent = 'Rs0.00';
        return;
    }
    
    const subtotal = cartItems.reduce((sum, item) => sum + parseFloat(item.subtotal), 0);
    const tax = subtotal * 0.05; // 5% tax
    const total = subtotal + tax;
    
    summaryDiv.classList.remove('hidden');
    totalAmount.value = `Rs${total.toFixed(2)}`;
    grandTotal.textContent = `Rs${total.toFixed(2)}`;
}

// Clear Cart
function clearCart() {
    if (confirm('Are you sure you want to clear the cart?')) {
        fetch(`api/billing.php?action=clear_cart`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadCart();
                showToast('Cart cleared', 'success');
            }
        })
        .catch(error => {
            showToast('Error clearing cart', 'error');
        });
    }
}

// Update Payment Fields
function updatePaymentFields() {
    const paymentMethod = document.getElementById('paymentMethod').value;
    const paidAmountDiv = document.getElementById('paidAmountDiv');
    const balanceDiv = document.getElementById('balanceDiv');
    
    if (paymentMethod === 'credit') {
        paidAmountDiv.classList.add('hidden');
        balanceDiv.classList.remove('hidden');
    } else if (paymentMethod === 'partial') {
        paidAmountDiv.classList.remove('hidden');
        balanceDiv.classList.remove('hidden');
    } else {
        paidAmountDiv.classList.remove('hidden');
        balanceDiv.classList.add('hidden');
    }
}

// Calculate Change
function calculateChange() {
    const total = parseFloat(document.getElementById('totalAmount').value.replace('₹', ''));
    const paid = parseFloat(document.getElementById('paidAmount').value) || 0;
    const balanceDiv = document.getElementById('balanceDiv');
    
    if (document.getElementById('paymentMethod').value === 'partial') {
        const balance = total - paid;
        if (balance > 0) {
            balanceDiv.classList.remove('hidden');
            document.getElementById('balanceDue').value = `Rs${balance.toFixed(2)}`;
        } else {
            balanceDiv.classList.add('hidden');
        }
    }
}

// Modal Functions with Camera Support
let cameraStream = null;
let currentCamera = 'environment'; // 'user' for front, 'environment' for back
let scanInterval = null;

function openBarcodeScanner() {
    document.getElementById('barcodeScannerModal').classList.remove('hidden');
    // Auto-start camera when modal opens
    setTimeout(() => startCamera(), 500);
}

function closeBarcodeScanner() {
    stopCamera();
    document.getElementById('barcodeScannerModal').classList.add('hidden');
}

// Camera Functions
async function startCamera() {
    try {
        const video = document.getElementById('cameraVideo');
        const status = document.getElementById('cameraStatus');
        
        // Stop any existing stream
        if (cameraStream) {
            cameraStream.getTracks().forEach(track => track.stop());
        }
        
        // Request camera access
        const constraints = {
            video: {
                facingMode: currentCamera,
                width: { ideal: 1280 },
                height: { ideal: 720 }
            }
        };
        
        cameraStream = await navigator.mediaDevices.getUserMedia(constraints);
        video.srcObject = cameraStream;
        
        // Update status
        status.innerHTML = '<i class="fas fa-circle text-green-500 mr-2 animate-pulse"></i>Camera Active';
        status.classList.remove('bg-red-600');
        status.classList.add('bg-green-600');
        
        // Start barcode scanning simulation
        startBarcodeScanning();
        
        showToast('📷 Camera started successfully!', 'success');
        
    } catch (error) {
        console.error('Camera error:', error);
        document.getElementById('cameraStatus').innerHTML = '<i class="fas fa-exclamation-triangle text-yellow-500 mr-2"></i>Camera Error';
        
        if (error.name === 'NotAllowedError') {
            showToast('📷 Camera access denied. Please allow camera permissions.', 'error');
        } else if (error.name === 'NotFoundError') {
            showToast('📷 No camera found on this device.', 'error');
        } else {
            showToast('📷 Camera error: ' + error.message, 'error');
        }
    }
}

function stopCamera() {
    try {
        if (cameraStream) {
            cameraStream.getTracks().forEach(track => track.stop());
            cameraStream = null;
        }
        
        const video = document.getElementById('cameraVideo');
        video.srcObject = null;
        
        const status = document.getElementById('cameraStatus');
        status.innerHTML = '<i class="fas fa-circle text-red-500 mr-2 animate-pulse"></i>Camera Off';
        status.classList.remove('bg-green-600');
        status.classList.add('bg-red-600');
        
        // Stop barcode scanning
        stopBarcodeScanning();
        
        showToast('📷 Camera stopped', 'info');
        
    } catch (error) {
        console.error('Error stopping camera:', error);
    }
}

async function switchCamera() {
    // Toggle between front and back camera
    currentCamera = currentCamera === 'environment' ? 'user' : 'environment';
    
    if (cameraStream) {
        await startCamera(); // Restart with new camera
        showToast(`📷 Switched to ${currentCamera === 'environment' ? 'back' : 'front'} camera`, 'info');
    }
}

// Real Barcode Scanning from Camera using QuaggaJS
function startBarcodeScanning() {
    if (typeof Quagga !== 'undefined') {
        Quagga.init({
            inputStream: {
                name: "Live",
                type: "LiveStream",
                target: document.querySelector('#cameraVideo'),
                constraints: {
                    facingMode: currentCamera,
                    width: 640,
                    height: 480
                }
            },
            locator: {
                patchSize: "medium",
                halfSample: true
            },
            numOfWorkers: 2,
            decoder: {
                readers: [
                    "code_128_reader",
                    "ean_reader",
                    "ean_8_reader",
                    "code_39_reader",
                    "code_39_vin_reader",
                    "codabar_reader",
                    "upc_reader",
                    "upc_e_reader"
                ]
            },
            locate: true
        }, function(err) {
            if (err) {
                console.error('Quagga initialization error:', err);
                showToast('📷 Barcode scanner initialization failed', 'error');
                // Fallback to simulation
                startSimulatedScanning();
                return;
            }
            
            Quagga.start();
            showToast('📷 Real barcode scanner active!', 'success');
        });
        
        // Handle successful barcode detection
        Quagga.onDetected(function(result) {
            const code = result.codeResult.code;
            
            if (code && code.length >= 6) {
                // Visual feedback
                flashScannerFrame();
                playBeepSound();
                
                // Stop scanning temporarily
                Quagga.stop();
                
                // Process the detected barcode
                processCameraBarcode(code);
            }
        });
    } else {
        // Fallback to simulation if QuaggaJS not loaded
        startSimulatedScanning();
    }
}

// Fallback simulated scanning
function startSimulatedScanning() {
    showToast('📷 Using simulated scanner (demo mode)', 'info');
    
    scanInterval = setInterval(() => {
        // Simulate random barcode detection
        if (Math.random() < 0.03) { // 3% chance every interval
            const mockBarcodes = ['123456789012', '987654321098', '555555555555', '111111111111'];
            const randomBarcode = mockBarcodes[Math.floor(Math.random() * mockBarcodes.length)];
            
            // Visual feedback
            flashScannerFrame();
            playBeepSound();
            
            // Process the detected barcode
            setTimeout(() => {
                processCameraBarcode(randomBarcode);
            }, 500);
        }
    }, 3000); // Check every 3 seconds
}

function stopBarcodeScanning() {
    if (typeof Quagga !== 'undefined' && Quagga.initialized) {
        Quagga.stop();
    }
    
    if (scanInterval) {
        clearInterval(scanInterval);
        scanInterval = null;
    }
}

function flashScannerFrame() {
    const frame = document.querySelector('.border-green-400');
    if (frame) {
        frame.classList.add('border-green-600', 'bg-green-100');
        setTimeout(() => {
            frame.classList.remove('border-green-600', 'bg-green-100');
        }, 300);
    }
}

function processCameraBarcode(barcode) {
    playBeepSound();
    
    // Show scanning indicator
    showScanningIndicator('Processing camera scan...');
    
    // Search for product
    fetch(`api/billing.php?action=search_barcode&barcode=${encodeURIComponent(barcode)}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        hideScanningIndicator();
        
        if (data.success && data.product) {
            showProductNotification(data.product);
            addToCart(data.product.id);
            flashCartIndicator();
            
            // Close scanner after successful scan
            setTimeout(() => {
                closeBarcodeScanner();
            }, 2000);
        } else {
            showToast(`❌ Product not found: ${barcode}`, 'error');
        }
    })
    .catch(error => {
        hideScanningIndicator();
        showToast('❌ Camera scan failed', 'error');
        console.error('Camera scan error:', error);
    });
}

function openManualAddModal() {
    document.getElementById('manualAddModal').classList.remove('hidden');
}

function closeManualAddModal() {
    document.getElementById('manualAddModal').classList.add('hidden');
}

// Load Customer Info
function loadCustomerInfo() {
    const customerSelect = document.getElementById('customerSelect');
    const customerInfo = document.getElementById('customerInfo');
    
    if (customerSelect.value === 'new-customer') {
        // TODO: Open customer creation modal
        showToast('Customer creation feature coming soon', 'info');
    } else if (customerSelect.value && customerSelect.value !== 'walk-in') {
        customerInfo.classList.remove('hidden');
        // TODO: Load customer data
    } else {
        customerInfo.classList.add('hidden');
    }
}

// Process Checkout
function processCheckout() {
    const paymentMethod = document.getElementById('paymentMethod').value;
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const total = parseFloat(document.getElementById('totalAmount').value.replace('₹', ''));
    
    if (total === 0) {
        showToast('Cart is empty', 'error');
        return;
    }
    
    if (paymentMethod === 'partial' && paidAmount <= 0) {
        showToast('Please enter paid amount', 'error');
        return;
    }
    
    fetch(`api/billing.php?action=checkout`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            customer_id: currentCustomer,
            payment_method: paymentMethod,
            paid_amount: paidAmount,
            total: total
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Sale completed successfully!', 'success');
            clearCart();
            // TODO: Open receipt modal
        } else {
            showToast(data.message || 'Checkout failed', 'error');
        }
    })
    .catch(error => {
        showToast('Error processing checkout', 'error');
        console.error('Checkout error:', error);
    });
}

// Print Receipt
function printReceipt() {
    window.print();
}

// Send WhatsApp
function sendWhatsApp() {
    // TODO: Implement WhatsApp sharing
    showToast('WhatsApp feature coming soon', 'info');
}

// Show Toast Notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 z-50 px-6 py-3 rounded-lg shadow-lg text-white font-medium transform transition-all duration-300 ${
        type === 'success' ? 'bg-green-600' : 
        type === 'error' ? 'bg-red-600' : 'bg-blue-600'
    }`;
    toast.textContent = message;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
                    </button>
                    
                    <button onclick="showManualProductModal()" class="px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center font-medium shadow-md">
                        <i class="fas fa-plus mr-2"></i>Manual Add
                    </button>
                </div>
                
                <div id="searchResults" class="hidden max-h-64 overflow-y-auto border border-gray-200 rounded-lg shadow-lg bg-white"></div>
            </div>
            </div>
        </div>
        
        <!-- Cart Items -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-semibold text-white flex items-center">
                        <i class="fas fa-shopping-cart mr-3"></i>Shopping Cart
                    </h2>
                    <button onclick="clearCart()" class="text-white hover:text-red-200 text-sm transition-colors flex items-center">
                        <i class="fas fa-trash mr-1"></i>Clear
                    </button>
                </div>
            </div>
            
            <div class="p-6">
                <div id="cartItems" class="overflow-x-auto">
                    <!-- Cart Table Structure -->
                    <table class="w-full" id="cartTable" style="display: none;">
                        <thead class="bg-gray-50 border-b-2 border-gray-200">
                            <tr>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Item Name</th>
                                <th class="text-center py-3 px-4 text-sm font-semibold text-gray-700">Unit Price</th>
                                <th class="text-center py-3 px-4 text-sm font-semibold text-gray-700">Qty</th>
                                <th class="text-right py-3 px-4 text-sm font-semibold text-gray-700">Subtotal</th>
                                <th class="text-center py-3 px-4 text-sm font-semibold text-gray-700">Action</th>
                            </tr>
                        </thead>
                        <tbody id="cartTableBody">
                            <!-- Cart items will be inserted here -->
                        </tbody>
                    </table>
                    
                    <!-- Empty Cart State -->
                    <div id="emptyCartState" class="text-center text-gray-500 py-12">
                        <i class="fas fa-shopping-cart text-6xl mb-4 text-gray-300"></i>
                        <p class="text-lg font-medium">Your cart is empty</p>
                        <p class="text-sm text-gray-400 mt-2">Add products to get started</p>
                    </div>
                </div>
                
                <!-- Cart Summary -->
                <div id="cartSummary" class="mt-8 pt-6 border-t-2 border-gray-200 hidden">
                    <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg p-4">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-calculator mr-2"></i>Order Summary
                        </h3>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center py-2">
                                <span class="text-gray-600 font-medium">Gross Subtotal:</span>
                                <span id="grossSubtotal" class="text-lg font-semibold text-gray-900">₹0.00</span>
                            </div>
                            <div class="flex justify-between items-center py-2">
                                <span class="text-gray-600 font-medium">Discount Amount:</span>
                                <span id="discountAmount" class="text-lg font-semibold text-red-600">-₹0.00</span>
                            </div>
                            <div class="flex justify-between items-center py-2">
                                <span class="text-gray-600 font-medium">Tax (5%):</span>
                                <span id="tax" class="text-lg font-semibold text-blue-600">₹0.00</span>
                            </div>
                            <div class="flex justify-between items-center pt-4 border-t-2 border-gray-300">
                                <span class="text-xl font-bold text-gray-900">Grand Total:</span>
                                <span id="grandTotal" class="text-2xl font-bold text-green-600">₹0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Customer and Payment -->
    <div class="space-y-6">
        <!-- Customer Selection -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-600 to-teal-600 px-6 py-4">
                <h2 class="text-xl font-semibold text-white flex items-center">
                    <i class="fas fa-user-friends mr-3"></i>Customer Information
                </h2>
            </div>
            
            <div class="p-6">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-user mr-2 text-gray-400"></i>Customer
                    </label>
                    <select id="customerSelect" onchange="loadCustomerLoyalty()" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-gray-50 transition-all duration-200">
                        <option value="">Walk-in Customer</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?php echo $customer['id']; ?>" data-phone="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>" data-balance="<?php echo htmlspecialchars($customer['balance'] ?? 0); ?>">
                                <?php echo htmlspecialchars($customer['name']); ?>
                                <?php if (!empty($customer['phone'])): ?>
                                    (<?php echo htmlspecialchars($customer['phone']); ?>)
                                <?php endif; ?>
                                <?php if (!empty($customer['balance']) && $customer['balance'] > 0): ?>
                                    - Balance: ₹<?php echo number_format($customer['balance'], 2); ?>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <div id="customerBalanceInfo" class="hidden mt-2 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-sm font-semibold text-yellow-800 flex items-center">
                                    <i class="fas fa-balance-scale mr-2"></i>Current Balance
                                </div>
                                <div class="text-xl font-bold text-yellow-600" id="currentCustomerBalance">₹0.00</div>
                            </div>
                        </div>
                    </div>
                </div>
                    
                    <div id="loyaltyInfo" class="hidden p-4 bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-sm font-semibold text-blue-800 flex items-center">
                                    <i class="fas fa-star mr-2"></i>Loyalty Points
                                </div>
                                <div class="text-2xl font-bold text-blue-600" id="loyaltyPoints">0</div>
                            </div>
                            <button onclick="showRedeemPointsModal()" class="px-4 py-2 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 transition flex items-center">
                                <i class="fas fa-gift mr-2"></i>Redeem
                            </button>
                        </div>
                    </div>
                    
                    <button onclick="showAddCustomerModal()" class="w-full px-4 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 text-white rounded-lg hover:from-emerald-700 hover:to-teal-700 transition flex items-center justify-center font-medium shadow-md">
                        <i class="fas fa-plus mr-2"></i>Add New Customer
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Discount -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="bg-gradient-to-r from-orange-600 to-red-600 px-6 py-4">
                <h2 class="text-xl font-semibold text-white flex items-center">
                    <i class="fas fa-percentage mr-3"></i>Discount
                </h2>
            </div>
            
            <div class="p-6">
                <div class="flex items-center space-x-3">
                    <div class="flex-1">
                        <input type="number" id="discountInput" placeholder="0" min="0" max="100" step="0.01"
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 bg-gray-50 text-center text-lg font-semibold transition-all duration-200">
                    </div>
                    <span class="flex items-center text-gray-600 font-semibold text-lg">%</span>
                    <button onclick="applyDiscount()" class="px-6 py-3 bg-gradient-to-r from-orange-600 to-red-600 text-white rounded-lg hover:from-orange-700 hover:to-red-700 transition flex items-center font-medium shadow-md">
                        <i class="fas fa-check mr-2"></i>Apply
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Payment -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-4">
                <h2 class="text-xl font-semibold text-white flex items-center">
                    <i class="fas fa-credit-card mr-3"></i>Payment
                </h2>
            </div>
            
            <div class="p-6">
            
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                            <i class="fas fa-wallet mr-2 text-gray-400"></i>Payment Method
                        </label>
                        <select id="paymentMethod" onchange="updatePaymentFields()" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 bg-gray-50 transition-all duration-200">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="mobile">Mobile Money</option>
                            <option value="credit">Credit/Khaata</option>
                            <option value="partial">Partial Payment</option>
                        </select>
                    </div>
                    
                    <div id="paidAmountField">
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                            <i class="fas fa-money-bill-wave mr-2 text-gray-400"></i>Paid Amount
                        </label>
                        <input type="number" id="paidAmount" placeholder="0.00" step="0.01" min="0"
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 bg-gray-50 text-lg font-semibold transition-all duration-200">
                    </div>
                    
                    <div id="balanceAmountField" class="hidden">
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                            <i class="fas fa-balance-scale mr-2 text-gray-400"></i>Balance/Remaining
                        </label>
                        <div class="text-xl font-bold text-red-600 bg-red-50 rounded-lg p-3 text-center border-2 border-red-200" id="balanceDisplay">₹0.00</div>
                    </div>
                    
                    <div id="changeAmount" class="hidden">
                        <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                            <i class="fas fa-exchange-alt mr-2 text-gray-400"></i>Change Due
                        </label>
                        <div class="text-2xl font-bold text-green-600 bg-green-50 rounded-lg p-3 text-center border-2 border-green-200" id="changeDisplay">₹0.00</div>
                    </div>
                    
                    <button onclick="checkout()" id="checkoutBtn" disabled
                            class="w-full px-6 py-4 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg hover:from-green-700 hover:to-emerald-700 transition disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed font-semibold text-lg shadow-lg flex items-center justify-center">
                        <i class="fas fa-check-circle mr-3"></i>Complete Sale
                    </button>
                    
                    <div class="mt-4 grid grid-cols-3 gap-2">
                        <button onclick="generateCurrentBill()" id="generateBillBtn" disabled
                                class="px-3 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-lg hover:from-blue-700 hover:to-indigo-700 transition disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed text-sm font-medium flex items-center justify-center">
                            <i class="fas fa-file-invoice mr-1"></i>Bill
                        </button>
                        <button onclick="sendBillViaWhatsApp()" id="whatsappBtn" disabled
                                class="px-3 py-2 bg-gradient-to-r from-green-500 to-green-600 text-white rounded-lg hover:from-green-600 hover:to-green-700 transition disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed text-sm font-medium flex items-center justify-center">
                            <i class="fab fa-whatsapp mr-1"></i>WhatsApp
                        </button>
                        <button onclick="printThermalReceipt()" id="printBtn" disabled
                                class="px-3 py-2 bg-gradient-to-r from-gray-600 to-gray-700 text-white rounded-lg hover:from-gray-700 hover:to-gray-800 transition disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed text-sm font-medium flex items-center justify-center">
                            <i class="fas fa-print mr-1"></i>Print
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Customer Modal -->
<div id="addCustomerModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-xl p-6 max-w-md w-full mx-4 shadow-2xl">
        <div class="flex items-center justify-between mb-6 border-b border-gray-200 pb-4">
            <h3 class="text-xl font-bold text-gray-900 flex items-center">
                <i class="fas fa-user-plus mr-3 text-emerald-600"></i>Add New Customer
            </h3>
            <button onclick="closeAddCustomerModal()" class="text-gray-500 hover:text-gray-700 p-2 rounded-lg hover:bg-gray-100 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="addCustomerForm" class="space-y-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Customer Name *</label>
                <input type="text" name="name" required
                       class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Phone Number</label>
                <input type="tel" name="phone"
                       class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Email</label>
                <input type="email" name="email"
                       class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Address</label>
                <textarea name="address" rows="3"
                          class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"></textarea>
            </div>
            <div class="flex space-x-3">
                <button type="submit" class="flex-1 px-4 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 text-white rounded-lg hover:from-emerald-700 hover:to-teal-700 transition font-medium">
                    <i class="fas fa-save mr-2"></i>Save Customer
                </button>
                <button type="button" onclick="closeAddCustomerModal()" class="px-4 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-medium">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Manual Product Addition Modal -->
<div id="manualProductModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-xl p-6 max-w-lg w-full mx-4 shadow-2xl">
        <div class="flex items-center justify-between mb-6 border-b border-gray-200 pb-4">
            <h3 class="text-xl font-bold text-gray-900 flex items-center">
                <i class="fas fa-box-plus mr-3 text-blue-600"></i>Add Product Manually
            </h3>
            <button onclick="closeManualProductModal()" class="text-gray-500 hover:text-gray-700 p-2 rounded-lg hover:bg-gray-100 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="manualProductForm" class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Product Search</label>
                    <input type="text" id="manualProductSearch" placeholder="Search by name or code..."
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <div id="manualProductResults" class="hidden max-h-48 overflow-y-auto border border-gray-200 rounded-lg shadow-lg bg-white mt-2"></div>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Quantity</label>
                    <input type="number" id="manualQuantity" min="1" value="1"
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
            
            <div id="selectedProductInfo" class="hidden bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <span class="text-sm text-gray-600">Product:</span>
                        <div id="selectedProductName" class="font-semibold text-gray-900"></div>
                    </div>
                    <div>
                        <span class="text-sm text-gray-600">Price:</span>
                        <div id="selectedProductPrice" class="font-semibold text-gray-900"></div>
                    </div>
                    <div>
                        <span class="text-sm text-gray-600">Available Stock:</span>
                        <div id="selectedProductStock" class="font-semibold text-gray-900"></div>
                    </div>
                    <div>
                        <span class="text-sm text-gray-600">Category:</span>
                        <div id="selectedProductCategory" class="font-semibold text-gray-900"></div>
                    </div>
                </div>
            </div>
            
            <div class="flex space-x-3">
                <button type="button" onclick="addManualProduct()" class="flex-1 px-4 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-lg hover:from-blue-700 hover:to-indigo-700 transition font-medium">
                    <i class="fas fa-plus mr-2"></i>Add to Cart
                </button>
                <button type="button" onclick="closeManualProductModal()" class="px-4 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-medium">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- QR Code Scanner Modal -->
<div id="qrScannerModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-xl p-6 max-w-md w-full mx-4 shadow-2xl">
        <div class="flex items-center justify-between mb-6 border-b border-gray-200 pb-4">
            <h3 class="text-xl font-bold text-gray-900 flex items-center">
                <i class="fas fa-qrcode mr-3 text-green-600"></i>QR Code Scanner
            </h3>
            <button onclick="closeQRScannerModal()" class="text-gray-500 hover:text-gray-700 p-2 rounded-lg hover:bg-gray-100 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Scan QR Code</label>
                <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center">
                    <i class="fas fa-qrcode text-6xl text-gray-400 mb-4"></i>
                    <p class="text-gray-600">Position QR code in front of camera</p>
                    <div id="qrVideoContainer" class="hidden">
                        <video id="qrVideo" width="300" height="200" class="rounded-lg"></video>
                    </div>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Or Enter QR Data Manually</label>
                <textarea id="qrDataInput" rows="4" placeholder="Paste QR code data here..."
                          class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500"></textarea>
            </div>
            
            <div class="flex space-x-3">
                <button onclick="startQRScanner()" class="flex-1 px-4 py-3 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg hover:from-green-700 hover:to-emerald-700 transition font-medium">
                    <i class="fas fa-camera mr-2"></i>Start Camera
                </button>
                <button onclick="processQRData()" class="flex-1 px-4 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-lg hover:from-blue-700 hover:to-indigo-700 transition font-medium">
                    <i class="fas fa-check mr-2"></i>Process Data
                </button>
            </div>
        </div>
    </div>
</div>
                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                    <i class="fas fa-user mr-2 text-gray-400"></i>Customer Name *
                </label>
                <input type="text" id="customerName" required
                       class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-gray-50 transition-all duration-200"
                       placeholder="Enter customer name">
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                    <i class="fas fa-phone mr-2 text-gray-400"></i>Phone Number
                </label>
                <input type="tel" id="customerPhone"
                       class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-gray-50 transition-all duration-200"
                       placeholder="Enter phone number">
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                    <i class="fas fa-envelope mr-2 text-gray-400"></i>Email Address
                </label>
                <input type="email" id="customerEmail"
                       class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-gray-50 transition-all duration-200"
                       placeholder="Enter email address">
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                    <i class="fas fa-map-marker-alt mr-2 text-gray-400"></i>Address
                </label>
                <textarea id="customerAddress" rows="3"
                          class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 bg-gray-50 transition-all duration-200"
                          placeholder="Enter address"></textarea>
            </div>
            
            <div class="flex space-x-3 pt-4">
                <button type="submit" class="flex-1 px-4 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 text-white rounded-lg hover:from-emerald-700 hover:to-teal-700 transition font-medium shadow-md">
                    <i class="fas fa-save mr-2"></i>Save Customer
                </button>
                <button type="button" onclick="closeAddCustomerModal()" class="flex-1 px-4 py-3 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition font-medium">
                    <i class="fas fa-times mr-2"></i>Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Barcode Scanner Modal -->
<div id="barcodeScannerModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-2xl w-full mx-4">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold">Barcode Scanner</h3>
            <button onclick="closeBarcodeScanner()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="space-y-4">
            <div id="scannerContainer" class="relative">
                <video id="scannerVideo" class="w-full h-64 bg-black rounded-lg"></video>
                <div class="absolute inset-0 border-2 border-green-500 rounded-lg pointer-events-none"></div>
            </div>
            
            <div class="flex space-x-2">
                <input type="text" id="manualBarcode" placeholder="Enter barcode manually..." 
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button onclick="searchByBarcode()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Search
                </button>
            </div>
            
            <div id="scannerResult" class="hidden p-4 bg-green-50 border border-green-200 rounded-lg">
                <p class="text-green-800 font-medium">Product found!</p>
                <p id="scannerProductName" class="text-green-600"></p>
            </div>
        </div>
    </div>
</div>


<!-- Redeem Points Modal -->
<div id="redeemPointsModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold">Redeem Loyalty Points</h3>
            <button onclick="closeRedeemPointsModal()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="space-y-4">
            <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg">
                <div class="text-sm text-blue-800">Available Points</div>
                <div class="text-2xl font-bold text-blue-600" id="availablePoints">0</div>
                <div class="text-xs text-blue-600 mt-1">100 points = ₹1.00 discount</div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Points to Redeem</label>
                <input type="number" id="pointsToRedeem" placeholder="0" min="0" step="100"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div id="redeemDiscount" class="hidden p-3 bg-green-50 border border-green-200 rounded-lg">
                <div class="text-sm text-green-800">Discount Amount</div>
                <div class="text-xl font-bold text-green-600" id="discountAmount">₹0.00</div>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button onclick="closeRedeemPointsModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button onclick="redeemPoints()" 
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Redeem Points
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Customer Modal -->
<div id="addCustomerModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">Add New Customer</h3>
        
        <form id="addCustomerForm" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Name *</label>
                <input type="text" name="name" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                <input type="tel" name="phone"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" name="email"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                <textarea name="address" rows="2"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeAddCustomerModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                    Add Customer
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Helper functions that were missing
function array_values(arr) {
    return Object.keys(arr).map(key => arr[key]);
}

function showToast(message, type = 'info') {
    // Remove existing toasts
    const existingToast = document.querySelector('.toast-notification');
    if (existingToast) {
        existingToast.remove();
    }
    
    const toast = document.createElement('div');
    toast.className = `toast-notification fixed top-4 right-4 px-6 py-3 rounded-lg text-white font-medium z-50 transform transition-all duration-300 ${
        type === 'success' ? 'bg-green-600' : 
        type === 'error' ? 'bg-red-600' : 
        type === 'warning' ? 'bg-yellow-600' : 'bg-blue-600'
    }`;
    
    toast.innerHTML = `
        <div class="flex items-center space-x-2">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Animate in
    setTimeout(() => {
        toast.classList.add('translate-x-0');
    }, 100);
    
    // Auto-remove after 3 seconds
    setTimeout(() => {
        toast.classList.add('translate-x-full', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function showLoading() {
    const existingLoader = document.querySelector('.loading-overlay');
    if (existingLoader) return;
    
    const loader = document.createElement('div');
    loader.className = 'loading-overlay fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    loader.innerHTML = `
        <div class="bg-white rounded-lg p-6 flex items-center space-x-3">
            <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600"></div>
            <span class="text-gray-700">Loading...</span>
        </div>
    `;
    
    document.body.appendChild(loader);
}

function hideLoading() {
    const loader = document.querySelector('.loading-overlay');
    if (loader) {
        loader.remove();
    }
}

function showConfirmModal(title, message, onConfirm) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4">${title}</h3>
            <p class="text-gray-600 mb-6">${message}</p>
            <div class="flex justify-end space-x-3">
                <button onclick="this.closest('.fixed').remove()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button onclick="confirmAction()" 
                        class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                    Confirm
                </button>
            </div>
        </div>
    `;
    
    window.confirmAction = function() {
        onConfirm();
        modal.remove();
        delete window.confirmAction;
    };
    
    document.body.appendChild(modal);
}

let searchTimeout;
let cart = {};
let barcodeBuffer = '';
let barcodeTimeout;
let currentCustomerLoyalty = null;
let redeemedPoints = 0;
let discountPercentage = 0;

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    initializeBarcodeScanner();
    setupEventListeners();
    loadCart();
});

// Initialize Barcode Auto-Scanner
function initializeBarcodeScanner() {
    document.addEventListener('keydown', function(e) {
        // Barcode scanners typically send numbers quickly followed by Enter (key 13)
        if (e.key >= '0' && e.key <= '9') {
            clearTimeout(barcodeTimeout);
            barcodeBuffer += e.key;
            
            // Reset buffer after 100ms of no input
            barcodeTimeout = setTimeout(() => {
                barcodeBuffer = '';
            }, 100);
        } else if (e.key === 'Enter' && barcodeBuffer.length > 0) {
            e.preventDefault();
            const barcode = barcodeBuffer.trim();
            barcodeBuffer = '';
            
            if (barcode.length >= 8) { // Minimum barcode length
                searchByBarcode(barcode);
            }
        }
    });
}

// Setup Event Listeners
function setupEventListeners() {
    // Product search
    document.getElementById('productSearch').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        
        if (query.length >= 2) {
            searchTimeout = setTimeout(() => searchProducts(query), 300);
        } else {
            hideSearchResults();
        }
    });
    
    // Paid amount change calculation
    document.getElementById('paidAmount').addEventListener('input', calculateChange);
    
    // Discount input
    document.getElementById('discountInput').addEventListener('input', function() {
        discountPercentage = parseFloat(this.value) || 0;
        updateCartDisplay();
    });
    
    // Add customer form
    document.getElementById('addCustomerForm').addEventListener('submit', function(e) {
        e.preventDefault();
        addCustomer(this);
    });
    
    // Hide search results when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#productSearch') && !e.target.closest('#searchResults')) {
            hideSearchResults();
        }
    });
}

// Search Products
function searchProducts(query) {
    const category = document.getElementById('categoryFilter').value;
    
    fetch(`api/billing.php?action=search_products&query=${encodeURIComponent(query)}&category=${encodeURIComponent(category)}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displaySearchResults(data.products);
        } else {
            showToast('Search failed', 'error');
        }
    })
    .catch(error => {
        console.error('Search error:', error);
        showToast('Search error', 'error');
    });
}

// Search by Barcode
function searchByBarcode(barcode) {
    showLoading();
    
    fetch(`api/billing.php?action=search_barcode&barcode=${encodeURIComponent(barcode)}`)
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            if (data.product.stock <= 0) {
                showToast('Product is out of stock!', 'error');
                return;
            }
            addToCart(data.product);
            showToast('Product added to cart', 'success');
        } else {
            showToast('Product not found', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Barcode search failed', 'error');
    });
}

// Display Search Results
function displaySearchResults(products) {
    const resultsDiv = document.getElementById('searchResults');
    
    if (products.length === 0) {
        resultsDiv.innerHTML = '<div class="p-4 text-center text-gray-500"><i class="fas fa-search text-2xl mb-2"></i><p>No products found</p></div>';
        resultsDiv.classList.remove('hidden');
    } else {
        resultsDiv.innerHTML = products.map(product => `
            <div class="p-4 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50 cursor-pointer border-b border-gray-100 last:border-b-0 transition-all duration-200" 
                 onclick="addToCart(${product.id})">
                <div class="flex justify-between items-center">
                    <div class="flex-1">
                        <div class="font-semibold text-gray-900 text-lg">${product.name}</div>
                        <div class="text-sm text-gray-500 flex items-center">
                            <i class="fas fa-barcode mr-2"></i>${product.product_code}
                        </div>
                    </div>
                    <div class="flex items-center space-x-3">
                        <div class="text-sm text-gray-400">Stock: ${product.stock || 0}</div>
                        <div class="text-lg font-bold text-green-600">₹${product.sale_price}</div>
                        <button class="px-3 py-1 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm">
                            <i class="fas fa-plus mr-1"></i>Add
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
        
        resultsDiv.classList.remove('hidden');
    }
}

// Add to Cart with Grouping
function addToCart(productId, productData = null) {
    let product;
    
    if (productData) {
        product = productData;
    } else {
        // Get product from existing data or fetch
        product = { id: productId, name: 'Product ' + productId, price: 0, stock: 999 };
    }
    
    // Check if product already in cart
    if (cart[productId]) {
        // Check stock availability
        if (cart[productId].quantity >= product.stock) {
            showToast('Insufficient stock available!', 'error');
            return;
        }
        cart[productId].quantity += 1;
    } else {
        cart[productId] = {
            product_id: productId,
            name: product.name,
            price: parseFloat(product.sale_price || product.price || 0),
            quantity: 1,
            stock: product.stock || 999
        };
    }
    
    updateCartDisplay();
    saveCart();
}

// Update Cart Display with Table
function updateCartDisplay() {
    const cartTable = document.getElementById('cartTable');
    const cartTableBody = document.getElementById('cartTableBody');
    const emptyCartState = document.getElementById('emptyCartState');
    const cartSummary = document.getElementById('cartSummary');
    
    if (Object.keys(cart).length === 0) {
        cartTable.style.display = 'none';
        emptyCartState.style.display = 'block';
        cartSummary.classList.add('hidden');
        document.getElementById('checkoutBtn').disabled = true;
        document.getElementById('generateBillBtn').disabled = true;
        document.getElementById('whatsappBtn').disabled = true;
        return;
    }
    
    cartTable.style.display = 'table';
    emptyCartState.style.display = 'none';
    cartSummary.classList.remove('hidden');
    
    // Generate cart table rows
    cartTableBody.innerHTML = Object.values(cart).map(item => `
        <tr class="border-b border-gray-100 hover:bg-gray-50">
            <td class="py-3 px-4">
                <div class="font-medium text-gray-900">${item.name}</div>
            </td>
            <td class="py-3 px-4 text-center">
                <span class="font-medium text-gray-700">₹${item.price.toFixed(2)}</span>
            </td>
            <td class="py-3 px-4">
                <div class="flex items-center justify-center space-x-2">
                    <button onclick="updateQuantity(${item.product_id}, ${item.quantity - 1})" 
                            class="w-8 h-8 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition flex items-center justify-center"
                            ${item.quantity <= 1 ? 'disabled' : ''}>
                        <i class="fas fa-minus text-xs"></i>
                    </button>
                    <span class="w-12 text-center font-semibold text-gray-900">${item.quantity}</span>
                    <button onclick="updateQuantity(${item.product_id}, ${item.quantity + 1})" 
                            class="w-8 h-8 bg-green-100 text-green-600 rounded-lg hover:bg-green-200 transition flex items-center justify-center"
                            ${item.quantity >= item.stock ? 'disabled' : ''}>
                        <i class="fas fa-plus text-xs"></i>
                    </button>
                </div>
            </td>
            <td class="py-3 px-4 text-right">
                <span class="font-bold text-gray-900">₹${(item.price * item.quantity).toFixed(2)}</span>
            </td>
            <td class="py-3 px-4 text-center">
                <button onclick="removeFromCart(${item.product_id})" 
                        class="w-8 h-8 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition flex items-center justify-center">
                    <i class="fas fa-trash text-xs"></i>
                </button>
            </td>
        </tr>
    `).join('');
    
    // Calculate totals
    calculateTotals();
    
    // Enable buttons
    document.getElementById('checkoutBtn').disabled = false;
    document.getElementById('generateBillBtn').disabled = false;
    document.getElementById('whatsappBtn').disabled = false;
}

// Update Quantity
function updateQuantity(productId, newQuantity) {
    if (newQuantity <= 0) {
        removeFromCart(productId);
        return;
    }
    
    if (cart[productId] && newQuantity <= cart[productId].stock) {
        cart[productId].quantity = newQuantity;
        updateCartDisplay();
        saveCart();
    } else {
        showToast('Insufficient stock available!', 'error');
    }
}

// Remove from Cart
function removeFromCart(productId) {
    delete cart[productId];
    updateCartDisplay();
    saveCart();
    showToast('Item removed from cart', 'info');
}

// Calculate Totals
function calculateTotals() {
    const items = Object.values(cart);
    const grossSubtotal = items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const discountAmount = grossSubtotal * (discountPercentage / 100);
    const afterDiscount = grossSubtotal - discountAmount;
    const tax = afterDiscount * 0.05; // 5% tax
    const grandTotal = afterDiscount + tax;
    
    // Update display
    document.getElementById('grossSubtotal').textContent = `₹${grossSubtotal.toFixed(2)}`;
    document.getElementById('discountAmount').textContent = `-₹${discountAmount.toFixed(2)}`;
    document.getElementById('tax').textContent = `₹${tax.toFixed(2)}`;
    document.getElementById('grandTotal').textContent = `₹${grandTotal.toFixed(2)}`;
    
    // Calculate change
    calculateChange();
}

// Calculate Change
function calculateChange() {
    const grandTotalText = document.getElementById('grandTotal').textContent;
    const grandTotal = parseFloat(grandTotalText.replace('₹', '').replace(',', ''));
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const changeAmount = document.getElementById('changeAmount');
    const changeDisplay = document.getElementById('changeDisplay');
    
    if (paidAmount >= grandTotal && grandTotal > 0) {
        const change = paidAmount - grandTotal;
        changeAmount.classList.remove('hidden');
        changeDisplay.textContent = `₹${change.toFixed(2)}`;
    } else {
        changeAmount.classList.add('hidden');
    }
}

// Add Customer
function addCustomer(form) {
    const formData = new FormData(form);
    
    fetch('billing.php?action=add_customer', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Add new customer to dropdown
            const select = document.getElementById('customerSelect');
            const option = document.createElement('option');
            option.value = data.customer.id;
            option.textContent = data.customer.name;
            option.selected = true;
            select.appendChild(option);
            
            // Close modal and reset form
            closeAddCustomerModal();
            form.reset();
            
            showToast('Customer added successfully!', 'success');
        } else {
            showToast(data.message || 'Failed to add customer', 'error');
        }
    })
    .catch(error => {
        showToast('Error adding customer', 'error');
    });
}

// Enhanced Checkout with Record Saving
function checkout() {
    const customerId = document.getElementById('customerSelect').value;
    const paymentMethod = document.getElementById('paymentMethod').value;
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const grandTotalText = document.getElementById('grandTotal').textContent;
    const grandTotal = parseFloat(grandTotalText.replace('₹', '').replace(',', ''));
    
    if (Object.keys(cart).length === 0) {
        showToast('🛒 Cart is empty! Add products first.', 'error');
        return;
    }
    
    if (paidAmount < grandTotal && paymentMethod !== 'credit') {
        showToast('💰 Paid amount is insufficient!', 'error');
        return;
    }
    
    // Play processing sound
    playProcessingSound();
    
    // Show processing notification
    showProcessingNotification();
    
    const checkoutData = {
        customer_id: customerId || null,
        payment_method: paymentMethod,
        paid_amount: paidAmount,
        cart_items: Object.values(cart),
        subtotal: document.getElementById('subtotal').textContent.replace('₹', '').replace(',', ''),
        discount_amount: document.getElementById('discountAmount').textContent.replace('₹', '').replace(',', ''),
        tax: document.getElementById('tax').textContent.replace('₹', '').replace(',', ''),
        total: grandTotal,
        discount_percentage: discountPercentage || 0
    };
    
    console.log('Processing checkout with data:', checkoutData);
    
    fetch('api/billing.php?action=checkout', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(checkoutData)
    })
    .then(response => response.json())
    .then(data => {
        hideProcessingNotification();
        
        if (data.success) {
            // Play success sound
            playSuccessSound();
            
            // Show success notification with invoice details
            showSuccessNotification(data);
            
            // Clear cart after successful checkout
            setTimeout(() => {
                cart = {};
                updateCartDisplay();
                
                // Reset customer selection
                document.getElementById('customerSelect').value = '';
                document.getElementById('customerInfo').classList.add('hidden');
                
                // Reset payment fields
                document.getElementById('paidAmount').value = '';
                updatePaymentFields();
                
                showToast(`🎉 Invoice #${data.invoice_number} saved successfully!`, 'success');
            }, 2000);
            
        } else {
            playErrorSound();
            showToast(`❌ Checkout failed: ${data.message}`, 'error');
            console.error('Checkout error:', data);
        }
    })
    .catch(error => {
        hideProcessingNotification();
        playErrorSound();
        showToast('❌ Network error during checkout', 'error');
        console.error('Checkout error:', error);
    });
}

// Play processing sound
function playProcessingSound() {
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioContext.createOscillator();
    const gainNode = audioContext.createGain();
    
    oscillator.connect(gainNode);
    gainNode.connect(audioContext.destination);
    
    oscillator.frequency.value = 600;
    oscillator.type = 'triangle';
    
    gainNode.gain.setValueAtTime(0.1, audioContext.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
    
    oscillator.start(audioContext.currentTime);
    oscillator.stop(audioContext.currentTime + 0.3);
}

// Play success sound
function playSuccessSound() {
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioContext.createOscillator();
    const gainNode = audioContext.createGain();
    
    oscillator.connect(gainNode);
    gainNode.connect(audioContext.destination);
    
    oscillator.frequency.value = 1000;
    oscillator.type = 'sine';
    
    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
    
    oscillator.start(audioContext.currentTime);
    oscillator.stop(audioContext.currentTime + 0.2);
}

// Show processing notification
function showProcessingNotification() {
    const notification = document.createElement('div');
    notification.id = 'processingNotification';
    notification.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    notification.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-sm mx-4 text-center">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
            <h3 class="text-lg font-semibold text-gray-900">Processing Sale...</h3>
            <p class="text-gray-600 mt-2">Saving invoice record</p>
        </div>
    `;
    document.body.appendChild(notification);
}

// Hide processing notification
function hideProcessingNotification() {
    const notification = document.getElementById('processingNotification');
    if (notification) {
        notification.remove();
    }
}

// Show success notification
function showSuccessNotification(data) {
    const notification = document.createElement('div');
    notification.className = 'fixed top-20 right-4 bg-green-600 text-white p-4 rounded-lg shadow-xl z-50 max-w-sm transform translate-x-full transition-transform duration-300';
    notification.innerHTML = `
        <div class="flex items-start space-x-3">
            <div class="flex-shrink-0">
                <div class="w-10 h-10 bg-white rounded-full flex items-center justify-center">
                    <i class="fas fa-check text-green-600"></i>
                </div>
            </div>
            <div class="flex-1">
                <h4 class="font-semibold text-lg">🎉 Sale Completed!</h4>
                <div class="mt-2 space-y-1 text-sm">
                    <p><strong>Invoice:</strong> #${data.invoice_number}</p>
                    <p><strong>Total:</strong> ₹${parseFloat(data.total).toFixed(2)}</p>
                    <p><strong>Payment:</strong> ${data.payment_method}</p>
                    <p><strong>Status:</strong> ${data.payment_status}</p>
                </div>
                <p class="mt-2 text-xs opacity-90">Record saved successfully</p>
            </div>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    // Remove after 5 seconds
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 5000);
}
        discount_percentage: discountPercentage,
        subtotal: document.getElementById('grossSubtotal').textContent,
        discount_amount: document.getElementById('discountAmount').textContent,
        tax: document.getElementById('tax').textContent,
        total: document.getElementById('grandTotal').textContent
    };
    
    showLoading();
    
    fetch('api/billing.php?action=checkout', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(checkoutData)
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            showToast('Sale completed successfully!', 'success');
            
            // Clear cart
            cart = {};
            updateCartDisplay();
            saveCart();
            
            // Reset payment fields
            document.getElementById('paidAmount').value = '';
            document.getElementById('discountInput').value = '';
            discountPercentage = 0;
            
            // Show receipt or print
            if (data.invoice_id) {
                window.open(`invoices.php?action=print&id=${data.invoice_id}`, '_blank');
            }
        } else {
            showToast(data.message || 'Checkout failed', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Checkout error', 'error');
    });
}

// Cart Management Functions
function clearCart() {
    if (Object.keys(cart).length === 0) return;
    
    if (confirm('Are you sure you want to clear the cart?')) {
        cart = {};
        updateCartDisplay();
        saveCart();
        showToast('Cart cleared', 'info');
    }
}

function saveCart() {
    localStorage.setItem('pos_cart', JSON.stringify(cart));
}

function loadCart() {
    const savedCart = localStorage.getItem('pos_cart');
    if (savedCart) {
        try {
            cart = JSON.parse(savedCart);
            updateCartDisplay();
        } catch (e) {
            cart = {};
        }
    }
}

// Modal Functions
function showAddCustomerModal() {
    document.getElementById('addCustomerModal').classList.remove('hidden');
}

function closeAddCustomerModal() {
    document.getElementById('addCustomerModal').classList.add('hidden');
}

function hideSearchResults() {
    document.getElementById('searchResults').innerHTML = '';
    document.getElementById('searchResults').classList.add('hidden');
}

// Utility Functions
function showLoading() {
    // Show loading indicator
    const loading = document.createElement('div');
    loading.id = 'loadingOverlay';
    loading.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    loading.innerHTML = `
        <div class="bg-white rounded-lg p-6 text-center">
            <i class="fas fa-spinner fa-spin text-3xl text-blue-600 mb-3"></i>
            <p class="text-gray-700">Processing...</p>
        </div>
    `;
    document.body.appendChild(loading);
}

function hideLoading() {
    const loading = document.getElementById('loadingOverlay');
    if (loading) {
        loading.remove();
    }
}

function showToast(message, type = 'info') {
    const existingToast = document.querySelector('.toast-notification');
    if (existingToast) {
        existingToast.remove();
    }
    
    const toast = document.createElement('div');
    toast.className = `toast-notification fixed top-4 right-4 px-6 py-3 rounded-lg text-white font-medium z-50 transform transition-all duration-300 ${
        type === 'success' ? 'bg-green-600' : 
        type === 'error' ? 'bg-red-600' : 
        type === 'warning' ? 'bg-yellow-600' : 'bg-blue-600'
    }`;
    
    toast.innerHTML = `
        <div class="flex items-center space-x-2">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('translate-x-0');
    }, 100);
    
    setTimeout(() => {
        toast.classList.add('translate-x-full', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Always-on intelligent scanning
function initializeIntelligentScanning() {
    const searchInput = document.getElementById('productSearch');
    const scanStatus = document.getElementById('scanStatus');
    
    // Create hidden barcode scanner overlay
    const scannerOverlay = document.createElement('div');
    scannerOverlay.id = 'scannerOverlay';
    scannerOverlay.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 hidden';
    scannerOverlay.innerHTML = `
        <div class="bg-white rounded-lg p-4 max-w-md mx-auto mt-20">
            <h3 class="text-lg font-semibold mb-3">Intelligent Scanner Active</h3>
            <p class="text-sm text-gray-600 mb-4">Scan any barcode or type product code. The system will automatically add items to cart.</p>
            <div class="space-y-4">
            <div class="text-center">
                <div class="inline-flex items-center space-x-2 text-green-600">
                    <i class="fas fa-check-circle text-green-500 animate-pulse"></i>
                    <span class="font-medium">Scanner Ready</span>
                </div>
            </div>
            <div class="mt-4 text-center">
                <button onclick="toggleScannerOverlay()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700">
                    Close Scanner
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(scannerOverlay);
    
    // Global keyboard listener for scanning
    document.addEventListener('keypress', function(e) {
        // F2 key to toggle scanner overlay
        if (e.key === 'F2') {
            e.preventDefault();
            toggleScannerOverlay();
        }
        
        // If scanner overlay is visible, capture all input
        if (!scannerOverlay.classList.contains('hidden')) {
            handleScannerInput(e.key);
        }
    });
    
    // Focus management for continuous scanning
    searchInput.addEventListener('focus', function() {
        scanStatus.classList.remove('hidden');
        searchInput.classList.add('ring-2', 'ring-green-500');
    });
    
    searchInput.addEventListener('blur', function() {
        scanStatus.classList.add('hidden');
        searchInput.classList.remove('ring-2', 'ring-green-500');
    });
    
    // Auto-process input after short delay (simulating scanner behavior)
    let inputTimeout;
    searchInput.addEventListener('input', function() {
        clearTimeout(inputTimeout);
        const value = this.value.trim();
        
        if (value.length >= 8) { // Minimum barcode/product code length
            inputTimeout = setTimeout(() => {
                processIntelligentScan(value);
            }, 500);
        }
    });
}

function toggleScannerOverlay() {
    const overlay = document.getElementById('scannerOverlay');
    const searchInput = document.getElementById('productSearch');
    
    if (overlay.classList.contains('hidden')) {
        overlay.classList.remove('hidden');
        searchInput.focus();
        searchInput.classList.add('ring-2', 'ring-green-500');
        document.getElementById('scanStatus').classList.remove('hidden');
    } else {
        overlay.classList.add('hidden');
        searchInput.classList.remove('ring-2', 'ring-green-500');
        document.getElementById('scanStatus').classList.add('hidden');
    }
}

function handleScannerInput(key) {
    if (key.length === 1) { // Single character
        // This would handle actual scanner input character by character
        // For now, we'll rely on the input event above
    }
}

function processIntelligentScan(code) {
    const searchInput = document.getElementById('productSearch');
    
    // First try as barcode
    fetch(`billing.php?action=search_by_barcode&barcode=${encodeURIComponent(code)}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Auto-add to cart with increment logic
            addToCart(data.product.id);
            searchInput.value = '';
            
            // Visual feedback
            showScanFeedback(data.product.name, true);
        } else {
            // Try as product search
            searchProducts(code);
        }
    })
    .catch(error => {
        console.error('Intelligent scan failed:', error);
    });
}

function showScanFeedback(productName, success) {
    const feedback = document.createElement('div');
    feedback.className = `fixed top-4 right-4 px-4 py-2 rounded-lg text-white font-medium z-50 ${
        success ? 'bg-green-600' : 'bg-red-600'
    }`;
    feedback.innerHTML = `
        <div class="flex items-center space-x-2">
            <i class="fas fa-${success ? 'check' : 'times'}"></i>
            <span>${success ? 'Added: ' + productName : 'Not found'}</span>
        </div>
    `;
    
    document.body.appendChild(feedback);
    
    // Auto-remove after 2 seconds
    setTimeout(() => {
        feedback.remove();
    }, 2000);
}

function loadCustomerLoyalty() {
    const customerId = document.getElementById('customerSelect').value;
    const loyaltyInfo = document.getElementById('loyaltyInfo');
    
    if (!customerId) {
        loyaltyInfo.classList.add('hidden');
        currentCustomerLoyalty = null;
        return;
    }
    
    fetch(`billing.php?action=get_customer_loyalty&customer_id=${customerId}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            currentCustomerLoyalty = data.loyalty;
            document.getElementById('loyaltyPoints').textContent = data.loyalty.total_points;
            loyaltyInfo.classList.remove('hidden');
        } else {
            loyaltyInfo.classList.add('hidden');
            currentCustomerLoyalty = null;
        }
    })
    .catch(error => {
        console.error('Failed to load customer loyalty:', error);
        loyaltyInfo.classList.add('hidden');
    });
}

function showRedeemPointsModal() {
    if (!currentCustomerLoyalty) return;
    
    document.getElementById('availablePoints').textContent = currentCustomerLoyalty.total_points;
    document.getElementById('pointsToRedeem').value = '';
    document.getElementById('redeemDiscount').classList.add('hidden');
    document.getElementById('redeemPointsModal').classList.remove('hidden');
}

function closeRedeemPointsModal() {
    document.getElementById('redeemPointsModal').classList.add('hidden');
}

function calculateRedeemDiscount() {
    const points = parseInt(document.getElementById('pointsToRedeem').value) || 0;
    const availablePoints = currentCustomerLoyalty?.total_points || 0;
    
    if (points > availablePoints) {
        document.getElementById('pointsToRedeem').value = availablePoints;
        return;
    }
    
    if (points > 0 && points % 100 === 0) {
        const discount = points / 100;
        document.getElementById('discountAmount').textContent = `$${discount.toFixed(2)}`;
        document.getElementById('redeemDiscount').classList.remove('hidden');
    } else {
        document.getElementById('redeemDiscount').classList.add('hidden');
    }
}

function redeemPoints() {
    const pointsToRedeem = parseInt(document.getElementById('pointsToRedeem').value) || 0;
    
    if (pointsToRedeem <= 0) {
        showToast('Please enter points to redeem', 'error');
        return;
    }
    
    if (pointsToRedeem > currentCustomerLoyalty.total_points) {
        showToast('Insufficient points', 'error');
        return;
    }
    
    if (pointsToRedeem % 100 !== 0) {
        showToast('Points must be in multiples of 100', 'error');
        return;
    }
    
    showLoading();
    
    fetch('billing.php?action=redeem_points', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: `customer_id=${currentCustomerLoyalty.customer_id}&points=${pointsToRedeem}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            redeemedPoints = pointsToRedeem;
            closeRedeemPointsModal();
            
            // Update cart summary with loyalty discount
            cartSummary.loyalty_discount = data.discount_amount;
            updateCartDisplay();
            
            showToast(data.message, 'success');
            
            // Update customer loyalty display
            loadCustomerLoyalty();
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to redeem points', 'error');
    });
}

function startBarcodeScanner() {
    document.getElementById('barcodeScannerModal').classList.remove('hidden');
    initializeScanner();
}

function closeBarcodeScanner() {
    document.getElementById('barcodeScannerModal').classList.add('hidden');
    stopScanner();
}

function initializeScanner() {
    const video = document.getElementById('scannerVideo');
    
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
            .then(function(stream) {
                scannerStream = stream;
                video.srcObject = stream;
                video.play();
                
                // Start barcode detection simulation
                setTimeout(() => {
                    simulateBarcodeScan();
                }, 2000);
            })
            .catch(function(error) {
                console.error('Camera access denied:', error);
                showToast('Camera access denied. Please enter barcode manually.', 'error');
            });
    } else {
        showToast('Camera not supported. Please enter barcode manually.', 'error');
    }
}

function stopScanner() {
    if (scannerStream) {
        scannerStream.getTracks().forEach(track => track.stop());
        scannerStream = null;
    }
}

function simulateBarcodeScan() {
    // Simulate barcode detection
    const mockBarcodes = ['1234567890123', '9876543210987', '5555555555555'];
    const randomBarcode = mockBarcodes[Math.floor(Math.random() * mockBarcodes.length)];
    
    document.getElementById('manualBarcode').value = randomBarcode;
    searchByBarcode();
}

function searchByBarcode() {
    const barcode = document.getElementById('manualBarcode').value.trim();
    console.log('Searching by barcode:', barcode);
    
    if (!barcode) {
        showToast('Please enter a barcode', 'error');
        return;
    }
    
    showLoading();
    
    fetch(`billing.php?action=search_by_barcode&barcode=${encodeURIComponent(barcode)}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => {
        console.log('Barcode search response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Barcode search response data:', data);
        hideLoading();
        if (data.success) {
            const resultDiv = document.getElementById('scannerResult');
            const productName = document.getElementById('scannerProductName');
            
            resultDiv.classList.remove('hidden');
            productName.textContent = `${data.product.name} - $${data.product.sale_price}`;
            
            // Auto add to cart after 1 second
            setTimeout(() => {
                addToCart(data.product.id);
                closeBarcodeScanner();
            }, 1000);
        } else {
            showToast(data.message, 'error');
            document.getElementById('scannerResult').classList.add('hidden');
        }
    })
    .catch(error => {
        console.error('Barcode search error:', error);
        hideLoading();
        showToast('Barcode search failed', 'error');
    });
}

    // Product search with category filter
    document.getElementById('productSearch').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value.trim();
        const category = document.getElementById('categoryFilter').value;
        
        if (query.length >= 2) {
            searchTimeout = setTimeout(() => searchProducts(query, category), 300);
        } else {
            hideSearchResults();
        }
    });
    
    // Category filter change
    document.getElementById('categoryFilter').addEventListener('change', function() {
        const query = document.getElementById('productSearch').value.trim();
        const category = this.value;
        
        if (query.length >= 2) {
            searchProducts(query, category);
        } else {
            hideSearchResults();
        }
    });
    
    function searchProducts(query, category = '') {
        showLoading();
        
        let url = `billing.php?action=search_products&q=${encodeURIComponent(query)}`;
        if (category) {
            url += `&category=${encodeURIComponent(category)}`;
        }
        
        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                displaySearchResults(data.products);
            } else {
                showToast(data.message || 'Search failed', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showToast('Search error', 'error');
        });
    }
    
    function displaySearchResults(products) {
        const resultsDiv = document.getElementById('searchResults');
        
        if (products.length === 0) {
            resultsDiv.innerHTML = '<div class="p-4 text-center text-gray-500"><i class="fas fa-search text-2xl mb-2"></i><p>No products found</p></div>';
            resultsDiv.classList.remove('hidden');
        } else {
            resultsDiv.innerHTML = products.map(product => `
                <div class="p-4 hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50 cursor-pointer border-b border-gray-100 last:border-b-0 transition-all duration-200" 
                     onclick="addToCart(${product.id})">
                    <div class="flex justify-between items-center">
                        <div class="flex-1">
                            <div class="font-semibold text-gray-900 text-lg">${product.name}</div>
                            <div class="text-sm text-gray-500 flex items-center">
                                <i class="fas fa-barcode mr-2"></i>${product.product_code}
                            </div>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="text-sm text-gray-400">Stock: ${product.stock || 0}</div>
                            <div class="text-lg font-bold text-green-600">₹${product.sale_price}</div>
                            <button class="px-3 py-1 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm">
                                <i class="fas fa-plus mr-1"></i>Add
                            </button>
                        </div>
                    </div>
                </div>
            `).join('');
            
            resultsDiv.classList.remove('hidden');
        }
    }
    
    function hideSearchResults() {
        document.getElementById('searchResults').innerHTML = '';
        document.getElementById('searchResults').classList.add('hidden');
    }
}

function addToCart(productId, quantity = 1) {
    showLoading();
    
    // Check if product already exists in cart
    if (cart[productId]) {
        // Auto-increment existing item
        const currentQuantity = cart[productId].quantity;
        const newQuantity = currentQuantity + 1;
        
        fetch('billing.php?action=update_cart', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `product_id=${productId}&quantity=${newQuantity}`
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                cart = data.cart;
                cartSummary = data.cart_summary;
                updateCartDisplay();
                hideSearchResults();
                document.getElementById('productSearch').value = '';
                showToast(`${cart[productId].name} quantity updated to ${newQuantity}`, 'success');
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showToast('Failed to update cart', 'error');
        });
    } else {
        // Add new item to cart
        fetch('billing.php?action=add_to_cart', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `product_id=${productId}&quantity=${quantity}`
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                cart = data.cart;
                cartSummary = data.cart_summary;
                updateCartDisplay();
                hideSearchResults();
                document.getElementById('productSearch').value = '';
                showToast(data.message, 'success');
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showToast('Failed to add to cart', 'error');
        });
    }
}

function updateCartItem(productId, quantity) {
    showLoading();
    
    fetch('billing.php?action=update_cart', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            cart = data.cart;
            cartSummary = data.cart_summary;
            updateCartDisplay();
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to update cart', 'error');
    });
}

function removeFromCart(productId) {
    showConfirmModal(
        'Remove Item',
        'Are you sure you want to remove this item from the cart?',
        function() {
            showLoading();
            
            fetch('billing.php?action=remove_from_cart', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `product_id=${productId}`
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    cart = data.cart;
                    cartSummary = data.cart_summary;
                    updateCartDisplay();
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showToast('Failed to remove item', 'error');
            });
        }
    );
}

function clearCart() {
    showConfirmModal(
        'Clear Cart',
        'Are you sure you want to clear the entire cart?',
        function() {
            showLoading();
            
            fetch('billing.php?action=clear_cart', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    cart = data.cart;
                    cartSummary = data.cart_summary;
                    updateCartDisplay();
                    showToast(data.message, 'success');
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showToast('Failed to clear cart', 'error');
            });
        }
    );
}

function applyDiscount() {
    const discount = parseFloat(document.getElementById('discountInput').value) || 0;
    
    if (discount < 0 || discount > 100) {
        showToast('Discount must be between 0 and 100', 'error');
        return;
    }
    
    showLoading();
    
    fetch('billing.php?action=apply_discount', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: `discount=${discount}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            cartSummary = data.cart_summary;
            updateCartDisplay();
            showToast(data.message, 'success');
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to apply discount', 'error');
    });
}

function updateCartDisplay() {
    const cartItemsDiv = document.getElementById('cartItems');
    const cartSummaryDiv = document.getElementById('cartSummary');
    const checkoutBtn = document.getElementById('checkoutBtn');
    const generateBillBtn = document.getElementById('generateBillBtn');
    const whatsappBtn = document.getElementById('whatsappBtn');
    
    if (Object.keys(cart).length === 0) {
        cartItemsDiv.innerHTML = `
            <div class="text-center text-gray-500 py-8">
                <i class="fas fa-shopping-cart text-4xl mb-3"></i>
                <p>Cart is empty</p>
            </div>
        `;
        cartSummaryDiv.classList.add('hidden');
        checkoutBtn.disabled = true;
        generateBillBtn.disabled = true;
        whatsappBtn.disabled = true;
    } else {
        cartItemsDiv.innerHTML = Object.values(cart).map(item => `
            <div class="flex items-center justify-between p-4 bg-gradient-to-r from-gray-50 to-gray-100 rounded-lg border border-gray-200 hover:shadow-md transition-all duration-200">
                <div class="flex-1">
                    <div class="font-semibold text-gray-900 text-lg">${item.name}</div>
                    <div class="text-sm text-gray-500">₹${item.price} each</div>
                </div>
                <div class="flex items-center space-x-3">
                    <input type="number" value="${item.quantity}" min="1" max="99"
                           onchange="updateCartItem(${item.product_id}, this.value)"
                           class="w-20 px-3 py-2 border-2 border-gray-300 rounded-lg text-center font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <div class="w-24 text-right font-bold text-lg text-gray-900">₹${item.total.toFixed(2)}</div>
                    <button onclick="removeFromCart(${item.product_id})" 
                            class="text-red-500 hover:text-red-700 hover:bg-red-50 p-2 rounded-lg transition-all duration-200">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `).join('');
        
        cartSummaryDiv.classList.remove('hidden');
        document.getElementById('subtotal').textContent = `$${cartSummary.subtotal.toFixed(2)}`;
        document.getElementById('discount').textContent = `$${(cartSummary.discount_amount || 0).toFixed(2)}`;
        
        // Add loyalty discount row if applicable
        const loyaltyDiscountRow = document.getElementById('loyaltyDiscountRow');
        if (cartSummary.loyalty_discount > 0) {
            if (!loyaltyDiscountRow) {
                const loyaltyRow = document.createElement('div');
                loyaltyRow.id = 'loyaltyDiscountRow';
                loyaltyRow.className = 'flex justify-between text-sm';
                loyaltyRow.innerHTML = `
                    <span class="text-blue-600">Loyalty Discount:</span>
                    <span class="text-blue-600" id="loyaltyDiscount">$0.00</span>
                `;
                document.getElementById('discount').parentNode.parentNode.insertBefore(loyaltyRow, document.getElementById('tax').parentNode);
            }
            document.getElementById('loyaltyDiscount').textContent = `$${cartSummary.loyalty_discount.toFixed(2)}`;
        } else if (loyaltyDiscountRow) {
            loyaltyDiscountRow.remove();
        }
        
        document.getElementById('tax').textContent = `$${cartSummary.tax.toFixed(2)}`;
        document.getElementById('total').textContent = `$${cartSummary.total.toFixed(2)}`;
        
        checkoutBtn.disabled = false;
        generateBillBtn.disabled = false;
        whatsappBtn.disabled = false;
        
        // Auto-fill paid amount
        document.getElementById('paidAmount').value = cartSummary.total.toFixed(2);
        calculateChange();
    }
}

    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const total = cartSummary.total || 0;
    const change = paidAmount - total;
    
    const changeDiv = document.getElementById('changeAmount');
    const changeDisplay = document.getElementById('changeDisplay');
    
    if (paidAmount >= total && total > 0) {
        changeDiv.classList.remove('hidden');
        changeDisplay.textContent = `₹${Math.abs(change).toFixed(2)}`;
    } else {
        changeDiv.classList.add('hidden');
    }
}

function checkout() {
    console.log('Checkout function called');
    console.log('Cart:', cart);
    console.log('Cart Summary:', cartSummary);
    
    if (Object.keys(cart).length === 0) {
        console.log('Cart is empty - showing error');
        showToast('Cart is empty', 'error');
        return;
    }
    
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    console.log('Paid Amount:', paidAmount, 'Total:', cartSummary.total);
    
    if (paidAmount < cartSummary.total) {
        console.log('Insufficient amount - showing error');
        showToast('Paid amount is insufficient', 'error');
        return;
    }
    
    console.log('Proceeding with checkout...');
    showLoading();
    
    // First sync cart with session
    const formData = new FormData();
    formData.append('action', 'sync_cart');
    formData.append('cart', JSON.stringify(cart));
    formData.append('cart_summary', JSON.stringify(cartSummary));
    
    console.log('Syncing cart with session...');
    
    fetch('billing.php?action=sync_cart', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => {
        console.log('Sync response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Sync response data:', data);
        if (data.success) {
            console.log('Cart synced successfully, proceeding with checkout...');
            // Now proceed with checkout
            const checkoutData = new FormData();
            checkoutData.append('customer_id', document.getElementById('customerSelect').value);
            checkoutData.append('payment_method', document.getElementById('paymentMethod').value);
            checkoutData.append('paid_amount', paidAmount);
            
            console.log('Sending checkout request...');
            
            fetch('api/billing.php?action=checkout', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: checkoutData
            })
            .then(response => {
                console.log('Checkout response status:', response.status);
                return response.json();
            })
            .then(checkoutData => {
                console.log('Checkout response data:', checkoutData);
                hideLoading();
                if (checkoutData.success) {
                    showToast(`Invoice ${checkoutData.invoice_number} created successfully!`, 'success');
                    
                    // Clear local cart
                    cart = {};
                    cartSummary = {};
                    updateCartDisplay();
                    
                    // Generate and show bill
                    setTimeout(() => {
                        const billUrl = `billing.php?action=generate_bill&id=${checkoutData.invoice_id}`;
                        window.open(billUrl, '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
                        
                        // Also redirect to invoice view after a delay
                        setTimeout(() => {
                            window.location.href = `invoices.php?action=view&id=${checkoutData.invoice_id}`;
                        }, 1000);
                    }, 1000);
                } else {
                    console.log('Checkout failed:', checkoutData.message);
                    showToast(checkoutData.message, 'error');
                }
            })
            .catch(error => {
                console.error('Checkout fetch error:', error);
                hideLoading();
                showToast('Checkout failed', 'error');
            });
        } else {
            console.log('Cart sync failed:', data.message);
            hideLoading();
            showToast('Failed to sync cart', 'error');
        }
    })
    .catch(error => {
        console.error('Cart sync fetch error:', error);
        hideLoading();
        showToast('Cart sync failed', 'error');
    });
}

function sendBillViaWhatsApp() {
    if (Object.keys(cart).length === 0) {
        showToast('Cart is empty', 'error');
        return;
    }
    
    const customerSelect = document.getElementById('customerSelect');
    const customerId = customerSelect.value;
    
    if (!customerId) {
        showToast('Please select a customer first', 'error');
        return;
    }
    
    // Get customer phone number
    const selectedOption = customerSelect.options[customerSelect.selectedIndex];
    const customerPhone = selectedOption.getAttribute('data-phone');
    
    if (!customerPhone) {
        showToast('Customer phone number not available', 'error');
        return;
    }
    
    showLoading();
    
    // First sync cart with session
    const formData = new FormData();
    formData.append('action', 'sync_cart');
    formData.append('cart', JSON.stringify(cart));
    formData.append('cart_summary', JSON.stringify(cartSummary));
    
    fetch('billing.php?action=sync_cart', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Create a temporary invoice for WhatsApp message
            const tempInvoiceData = {
                'customer_id': customerId,
                'subtotal': cartSummary.subtotal,
                'discount': cartSummary.discount,
                'loyalty_discount': cartSummary.loyalty_discount || 0,
                'tax': cartSummary.tax,
                'total': cartSummary.total,
                'profit': cartSummary.profit || 0,
                'items': array_values(cart)
            };
            
            // Generate WhatsApp message
            const whatsappMessage = generateWhatsAppMessage(tempInvoiceData);
            
            // Format phone number (remove +, spaces, dashes)
            const formattedPhone = customerPhone.replace(/[\s\-\+]/g, '');
            
            // Create WhatsApp URL
            const whatsappUrl = `https://wa.me/${formattedPhone}?text=${encodeURIComponent(whatsappMessage)}`;
            
            // Open WhatsApp
            window.open(whatsappUrl, '_blank');
            
            hideLoading();
            showToast('Bill sent via WhatsApp!', 'success');
        } else {
            hideLoading();
            showToast('Failed to prepare bill', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to prepare bill', 'error');
    });
}

function generateWhatsAppMessage(invoiceData) {
    const customerName = document.getElementById('customerSelect').options[document.getElementById('customerSelect').selectedIndex].text;
    const company = 'Manzar Computer';
    const date = new Date().toLocaleDateString();
    const time = new Date().toLocaleTimeString();
    
    let message = `🧾 *BILL FROM ${company.toUpperCase()}*\n\n`;
    message += `📅 Date: ${date}\n`;
    message += `⏰ Time: ${time}\n`;
    message += `👤 Customer: ${customerName}\n\n`;
    
    message += `📦 *ITEMS:*\n`;
    let serial = 1;
    for (const [productId, item] of Object.values(invoiceData.items)) {
        message += `${serial}. ${item.name}\n`;
        message += `   Qty: ${item.quantity} × $${parseFloat(item.price).toFixed(2)} = $${parseFloat(item.total).toFixed(2)}\n`;
        serial++;
    }
    
    message += `\n💰 *PAYMENT SUMMARY:*\n`;
    message += `Subtotal: $${parseFloat(invoiceData.subtotal).toFixed(2)}\n`;
    
    if (invoiceData.discount > 0) {
        message += `Discount: -$${parseFloat(invoiceData.discount).toFixed(2)}\n`;
    }
    
    if (invoiceData.loyalty_discount > 0) {
        message += `Loyalty Discount: -$${parseFloat(invoiceData.loyalty_discount).toFixed(2)}\n`;
    }
    
    if (invoiceData.tax > 0) {
        message += `Tax: $${parseFloat(invoiceData.tax).toFixed(2)}\n`;
    }
    
    message += `*TOTAL: $${parseFloat(invoiceData.total).toFixed(2)}*\n\n`;
    
    message += `🙏 Thank you for your business!\n`;
    message += `📞 For queries: +92 300 1234567`;
    
    return message;
}

function generateCurrentBill() {
    if (Object.keys(cart).length === 0) {
        showToast('Cart is empty', 'error');
        return;
    }
    
    showLoading();
    
    // First sync cart with session
    const formData = new FormData();
    formData.append('action', 'sync_cart');
    formData.append('cart', JSON.stringify(cart));
    formData.append('cart_summary', JSON.stringify(cartSummary));
    
    fetch('billing.php?action=sync_cart', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Create a temporary invoice for bill preview
            const tempInvoiceData = {
                'customer_id': document.getElementById('customerSelect').value,
                'subtotal': cartSummary.subtotal,
                'discount': cartSummary.discount,
                'loyalty_discount': cartSummary.loyalty_discount || 0,
                'tax': cartSummary.tax,
                'total': cartSummary.total,
                'profit': cartSummary.profit || 0,
                'items': array_values(cart)
            };
            
            // Generate bill preview
            const billHtml = generateBillPreview(tempInvoiceData);
            const billWindow = window.open('', '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
            billWindow.document.write(billHtml);
            billWindow.document.close();
            
            hideLoading();
        } else {
            hideLoading();
            showToast('Failed to sync cart', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Cart sync failed', 'error');
    });
}

function generateBillPreview(invoiceData) {
    const company = {
        'name': 'Manzar Computer',
        'address': 'Your Business Address',
        'phone': '+92 300 1234567',
        'email': 'info@manzarpos.com',
        'gst_number': 'GST1234567890'
    };
    
    let html = '<!DOCTYPE html>
<html>
<head>
    <title>Bill Preview</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .bill-container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .bill-header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 30px; }
        .company-name { font-size: 28px; font-weight: bold; color: #333; margin-bottom: 10px; }
        .company-details { font-size: 14px; color: #666; line-height: 1.6; }
        .bill-info { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .bill-number { font-size: 18px; font-weight: bold; }
        .bill-date { font-size: 14px; color: #666; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .items-table th { background: #f8f9fa; padding: 12px; text-align: left; border-bottom: 2px solid #333; font-weight: bold; }
        .items-table td { padding: 12px; border-bottom: 1px solid #ddd; }
        .items-table .text-right { text-align: right; }
        .items-table .text-center { text-align: center; }
        .summary-section { margin-top: 30px; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 16px; }
        .summary-row.total { font-weight: bold; font-size: 18px; border-top: 2px solid #333; padding-top: 10px; }
        .summary-label { color: #666; }
        .summary-value { font-weight: bold; }
        .bill-footer { text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; }
        .footer-text { font-size: 14px; color: #666; }
        .thank-you { font-size: 16px; font-weight: bold; color: #333; margin-bottom: 10px; }
        .preview-notice { background: #fff3cd; color: #856404; padding: 10px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
        .print-btn { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; margin: 20px auto; display: block; }
        .print-btn:hover { background: #0056b3; }
        @media print { body { background: white; } .print-btn { display: none; } .bill-container { box-shadow: none; } .preview-notice { display: none; } }
    </style>
</head>
<body>
    <div class="bill-container">
        <div class="preview-notice">
            <strong>📋 BILL PREVIEW</strong> - This is a preview. Complete sale to generate final bill.
        </div>
        
        <div class="bill-header">
            <div class="company-name">' + company.name + '</div>
            <div class="company-details">
                ' + company.address + '<br>
                Phone: ' + company.phone + '<br>
                Email: ' + company.email + '<br>
                GST: ' + company.gst_number + '
            </div>
        </div>
        
        <div class="bill-info">
            <div>
                <div class="bill-number">Bill Preview</div>
                <div class="bill-date">Date: ' + new Date().toLocaleDateString() + '</div>
            </div>
            <div class="text-right">
                <div class="bill-date">Time: ' + new Date().toLocaleTimeString() + '</div>
            </div>
        </div>
        
        <table class="items-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th class="text-center">Qty</th>
                    <th class="text-right">Price</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>';
    
    let serial = 1;
    for (const [productId, item] of Object.values(invoiceData.items)) {
        html += '
                <tr>
                    <td>' + serial++ + '</td>
                    <td>' + item.name + '</td>
                    <td class="text-center">' + item.quantity + '</td>
                    <td class="text-right">' + parseFloat(item.price).toFixed(2) + '</td>
                    <td class="text-right">' + parseFloat(item.total).toFixed(2) + '</td>
                </tr>';
    }
    
    html += '
            </tbody>
        </table>
        
        <div class="summary-section">
            <div class="summary-row">
                <span class="summary-label">Subtotal:</span>
                <span class="summary-value">' + parseFloat(invoiceData.subtotal).toFixed(2) + '</span>
            </div>';
    
    if (invoiceData.discount > 0) {
        html += '
            <div class="summary-row">
                <span class="summary-label">Discount:</span>
                <span class="summary-value">-' + parseFloat(invoiceData.discount).toFixed(2) + '</span>
            </div>';
    }
    
    if (invoiceData.loyalty_discount > 0) {
        html += '
            <div class="summary-row">
                <span class="summary-label">Loyalty Discount:</span>
                <span class="summary-value">-' + parseFloat(invoiceData.loyalty_discount).toFixed(2) + '</span>
            </div>';
    }
    
    if (invoiceData.tax > 0) {
        html += '
            <div class="summary-row">
                <span class="summary-label">Tax:</span>
                <span class="summary-value">' + parseFloat(invoiceData.tax).toFixed(2) + '</span>
            </div>';
    }
    
    html += '
            <div class="summary-row total">
                <span class="summary-label">Total:</span>
                <span class="summary-value">' + parseFloat(invoiceData.total).toFixed(2) + '</span>
            </div>
        </div>
        
        <div class="bill-footer">
            <div class="thank-you">Thank you for your business!</div>
            <div class="footer-text">
                This is a computer-generated bill preview.<br>
                For any queries, please contact us at ' + company.phone + '
            </div>
        </div>
        
        <button class="print-btn" onclick="window.print()">Print Bill</button>
    </div>
</body>
</html>';
    
    return html;
}

function showAddCustomerModal() {
    document.getElementById('addCustomerModal').classList.remove('hidden');
}

function closeAddCustomerModal() {
    document.getElementById('addCustomerModal').classList.add('hidden');
    document.getElementById('addCustomerForm').reset();
}

function addCustomer(form) {
    showLoading();
    
    const formData = new FormData(form);
    
    fetch('billing.php?action=create_customer', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            const select = document.getElementById('customerSelect');
            const option = new Option(data.customer.name + (data.customer.phone ? ' (' + data.customer.phone + ')' : ''), data.customer.id);
            option.setAttribute('data-phone', data.customer.phone || '');
            select.add(option);
            select.value = data.customer.id;
            
            closeAddCustomerModal();
            showToast(data.message, 'success');
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to add customer', 'error');
    });
}

function loadCart() {
    fetch('billing.php?action=get_cart', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            cart = data.cart;
            cartSummary = data.cart_summary;
            updateCartDisplay();
        }
    })
    .catch(error => {
        console.error('Failed to load cart:', error);
    });
}

// Enhanced JavaScript for billing functionality
echo '<script>
// Initialize Select2 and auto-focus
$(document).ready(function() {
    // Initialize Select2 for customer dropdown
    $("#customerSelect").select2({
        placeholder: "Search or select customer...",
        allowClear: true,
        width: "100%"
    });
    
    // Auto-focus search field
    $("#productSearch").focus();
    
    // Initialize barcode scanner
    initializeBarcodeScanner();
    setupEventListeners();
    loadCart();
});

// Enhanced barcode scanner
function initializeBarcodeScanner() {
    let barcodeBuffer = "";
    let barcodeTimeout;
    
    $(document).on("keypress", function(e) {
        // Physical barcode scanner detection
        if (e.which >= 48 && e.which <= 57) { // Numbers 0-9
            clearTimeout(barcodeTimeout);
            barcodeBuffer += String.fromCharCode(e.which);
            
            barcodeTimeout = setTimeout(() => {
                barcodeBuffer = "";
            }, 100);
        } else if (e.which === 13 && barcodeBuffer.length >= 8) { // Enter key
            e.preventDefault();
            const barcode = barcodeBuffer.trim();
            barcodeBuffer = "";
            
            if (barcode.length >= 8) {
                searchByBarcode(barcode);
            }
        }
    });
}

// Update payment fields based on payment method
function updatePaymentFields() {
    const paymentMethod = $("#paymentMethod").val();
    const paidAmountField = $("#paidAmountField");
    const balanceAmountField = $("#balanceAmountField");
    const paidAmount = $("#paidAmount");
    
    // Hide all fields first
    paidAmountField.addClass("hidden");
    balanceAmountField.addClass("hidden");
    
    if (paymentMethod === "credit") {
        // Show balance field for credit sales
        balanceAmountField.removeClass("hidden");
        paidAmount.val("0.00");
    } else if (paymentMethod === "partial") {
        // Show both fields for partial payment
        paidAmountField.removeClass("hidden");
        balanceAmountField.removeClass("hidden");
    } else {
        // Show only paid amount for cash/card/mobile
        paidAmountField.removeClass("hidden");
    }
    
    calculateChange();
}

// Enhanced cart display with editable quantities
function updateCartDisplay() {
    const cartTable = $("#cartTable");
    const cartTableBody = $("#cartTableBody");
    const emptyCartState = $("#emptyCartState");
    const cartSummary = $("#cartSummary");
    
    if (Object.keys(cart).length === 0) {
        cartTable.hide();
        emptyCartState.show();
        cartSummary.addClass("hidden");
        $("#checkoutBtn, #generateBillBtn, #whatsappBtn, #printBtn").prop("disabled", true);
        return;
    }
    
    cartTable.show();
    emptyCartState.hide();
    cartSummary.removeClass("hidden");
    
    // Generate cart table rows with editable quantities
    let cartHTML = "";
    let subtotal = 0;
    
    $.each(cart, function(productId, item) {
        const itemSubtotal = item.price * item.quantity;
        subtotal += itemSubtotal;
        
        cartHTML += `
            <tr class="border-b border-gray-100 hover:bg-gray-50">
                <td class="py-3 px-4">
                    <div class="font-medium text-gray-900">${item.name}</div>
                </td>
                <td class="py-3 px-4 text-center">
                    <span class="font-medium text-gray-700">₹${item.price.toFixed(2)}</span>
                </td>
                <td class="py-3 px-4">
                    <div class="flex items-center justify-center space-x-2">
                        <button onclick="updateQuantity(${productId}, ${item.quantity - 1})" 
                                class="w-8 h-8 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition flex items-center justify-center"
                                ${item.quantity <= 1 ? "disabled" : ""}>
                            <i class="fas fa-minus text-xs"></i>
                        </button>
                        <input type="number" value="${item.quantity}" min="1" max="${item.stock}"
                               onchange="updateQuantity(${productId}, this.value)"
                               class="w-16 text-center font-semibold text-gray-900 border border-gray-300 rounded px-2 py-1">
                        <button onclick="updateQuantity(${productId}, ${item.quantity + 1})" 
                                class="w-8 h-8 bg-green-100 text-green-600 rounded-lg hover:bg-green-200 transition flex items-center justify-center"
                                ${item.quantity >= item.stock ? "disabled" : ""}>
                            <i class="fas fa-plus text-xs"></i>
                        </button>
                    </div>
                </td>
                <td class="py-3 px-4 text-right">
                    <span class="font-bold text-gray-900">₹${itemSubtotal.toFixed(2)}</span>
                </td>
                <td class="py-3 px-4 text-center">
                    <button onclick="removeFromCart(${productId})" 
                            class="w-8 h-8 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition flex items-center justify-center">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </td>
            </tr>
        `;
    });
    
    cartTableBody.html(cartHTML);
    
    // Calculate totals
    calculateTotals();
    
    // Enable buttons
    $("#checkoutBtn, #generateBillBtn, #whatsappBtn, #printBtn").prop("disabled", false);
}

// Enhanced quantity update with stock validation
function updateQuantity(productId, newQuantity) {
    if (newQuantity <= 0) {
        removeFromCart(productId);
        return;
    }
    
    if (cart[productId]) {
        const item = cart[productId];
        if (newQuantity > item.stock) {
            showToast(`Insufficient stock! Only ${item.stock} units available.`, "error");
            return;
        }
        
        cart[productId].quantity = parseInt(newQuantity);
        updateCartDisplay();
        saveCart();
    }
}

// Enhanced change calculation
function calculateChange() {
    const grandTotalText = $("#grandTotal").text();
    const grandTotal = parseFloat(grandTotalText.replace("₹", "").replace(",", ""));
    const paidAmount = parseFloat($("#paidAmount").val()) || 0;
    const paymentMethod = $("#paymentMethod").val();
    
    const changeAmount = $("#changeAmount");
    const balanceAmount = $("#balanceAmountField");
    const changeDisplay = $("#changeDisplay");
    const balanceDisplay = $("#balanceDisplay");
    
    if (paymentMethod === "credit") {
        // For credit sales, entire amount becomes balance
        changeAmount.addClass("hidden");
        balanceAmount.removeClass("hidden");
        balanceDisplay.text(`₹${grandTotal.toFixed(2)}`);
    } else if (paymentMethod === "partial") {
        // For partial payments, calculate remaining balance
        const balance = grandTotal - paidAmount;
        changeAmount.addClass("hidden");
        balanceAmount.removeClass("hidden");
        balanceDisplay.text(`₹${balance.toFixed(2)}`);
    } else {
        // For full payments, calculate change
        if (paidAmount >= grandTotal && grandTotal > 0) {
            const change = paidAmount - grandTotal;
            changeAmount.removeClass("hidden");
            balanceAmount.addClass("hidden");
            changeDisplay.text(`₹${change.toFixed(2)}`);
        } else {
            changeAmount.addClass("hidden");
            balanceAmount.addClass("hidden");
        }
    }
}

// Enhanced checkout with credit support
function checkout() {
    const customerId = $("#customerSelect").val();
    const paymentMethod = $("#paymentMethod").val();
    const paidAmount = parseFloat($("#paidAmount").val()) || 0;
    const grandTotalText = $("#grandTotal").text();
    const grandTotal = parseFloat(grandTotalText.replace("₹", "").replace(",", ""));
    
    if (Object.keys(cart).length === 0) {
        showToast("Cart is empty!", "error");
        return;
    }
    
    // Validate payment
    if (paymentMethod === "credit" && !customerId) {
        showToast("Customer must be selected for credit sales!", "error");
        return;
    }
    
    if (paymentMethod !== "credit" && paidAmount < grandTotal) {
        showToast("Paid amount is insufficient!", "error");
        return;
    }
    
    const checkoutData = {
        customer_id: customerId || null,
        payment_method: paymentMethod,
        paid_amount: paidAmount,
        cart_items: Object.values(cart),
        discount_percentage: discountPercentage,
        subtotal: $("#grossSubtotal").text(),
        discount_amount: $("#discountAmount").text(),
        tax: $("#tax").text(),
        total: $("#grandTotal").text()
    };
    
    showLoading();
    
    $.ajax({
        url: "api/billing.php?action=checkout",
        method: "POST",
        contentType: "application/json",
        data: JSON.stringify(checkoutData),
        success: function(data) {
            hideLoading();
            if (data.success) {
                showToast("Sale completed successfully!", "success");
                
                // Auto-print thermal receipt
                printThermalReceipt(data.invoice_id);
                
                // Auto-clear cart for next customer
                cart = {};
                updateCartDisplay();
                saveCart();
                
                // Reset payment fields
                $("#paidAmount").val("");
                $("#discountInput").val("");
                discountPercentage = 0;
                
                // Auto-focus search field for next customer
                $("#productSearch").focus();
                
                // Show WhatsApp share option
                if (customerId) {
                    setTimeout(() => {
                        if (confirm("Send receipt via WhatsApp?")) {
                            sendBillViaWhatsApp(data.invoice_id);
                        }
                    }, 1000);
                }
            } else {
                showToast(data.message || "Checkout failed", "error");
            }
        },
        error: function() {
            hideLoading();
            showToast("Checkout error", "error");
        }
    });
}

// Thermal receipt printing
function printThermalReceipt(invoiceId) {
    if (!invoiceId) {
        showToast("No invoice to print", "error");
        return;
    }
    
    // Create thermal receipt window
    const receiptWindow = window.open("", "_blank", "width=300,height=600");
    
    $.ajax({
        url: `api/billing.php?action=get_receipt&invoice_id=${invoiceId}`,
        method: "GET",
        success: function(receiptData) {
            if (receiptData.success) {
                receiptWindow.document.write(receiptData.receipt_html);
                receiptWindow.document.close();
                receiptWindow.print();
            } else {
                showToast("Failed to generate receipt", "error");
            }
        },
        error: function() {
            receiptWindow.close();
            showToast("Error generating receipt", "error");
        }
    });
}

// WhatsApp sharing
function sendBillViaWhatsApp(invoiceId) {
    if (!invoiceId) {
        showToast("No invoice to share", "error");
        return;
    }
    
    const customerId = $("#customerSelect").val();
    const customerOption = $("#customerSelect option:selected");
    const customerPhone = customerOption.data("phone");
    
    if (!customerPhone) {
        showToast("Customer phone number not available", "error");
        return;
    }
    
    $.ajax({
        url: `api/billing.php?action=get_whatsapp_message&invoice_id=${invoiceId}`,
        method: "GET",
        success: function(data) {
            if (data.success) {
                const whatsappUrl = `https://api.whatsapp.com/send?phone=${customerPhone.replace(/[^0-9]/g, "")}&text=${encodeURIComponent(data.message)}`;
                window.open(whatsappUrl, "_blank");
            } else {
                showToast("Failed to generate WhatsApp message", "error");
            }
        },
        error: function() {
            showToast("Error generating WhatsApp message", "error");
        }
    });
}

// Load customer balance
function loadCustomerLoyalty() {
    const customerId = $("#customerSelect").val();
    const customerOption = $("#customerSelect option:selected");
    const balance = customerOption.data("balance") || 0;
    
    const balanceInfo = $("#customerBalanceInfo");
    const currentBalance = $("#currentCustomerBalance");
    
    if (customerId && balance > 0) {
        balanceInfo.removeClass("hidden");
        currentBalance.text(`₹${parseFloat(balance).toFixed(2)}`);
    } else {
        balanceInfo.addClass("hidden");
    }
}

// QR Code Scanner Functions
function showQRScannerModal() {
    document.getElementById('qrScannerModal').classList.remove('hidden');
}

function closeQRScannerModal() {
    document.getElementById('qrScannerModal').classList.add('hidden');
    stopQRScanner();
}

function startQRScanner() {
    const videoContainer = document.getElementById('qrVideoContainer');
    const video = document.getElementById('qrVideo');
    
    videoContainer.classList.remove('hidden');
    
    // Request camera access
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
        .then(function(stream) {
            video.srcObject = stream;
            video.play();
            
            // Start QR code scanning simulation
            // In production, use a proper QR code scanning library
            setTimeout(() => {
                processQRData();
            }, 3000);
        })
        .catch(function(err) {
            console.error('Camera access denied:', err);
            showToast('Camera access denied. Please use manual data entry.', 'error');
        });
}

function stopQRScanner() {
    const video = document.getElementById('qrVideo');
    if (video.srcObject) {
        video.srcObject.getTracks().forEach(track => track.stop());
    }
    document.getElementById('qrVideoContainer').classList.add('hidden');
}

function processQRData() {
    const qrDataInput = document.getElementById('qrDataInput').value.trim();
    
    if (!qrDataInput) {
        showToast('Please enter QR code data or scan with camera', 'error');
        return;
    }
    
    try {
        const qrData = JSON.parse(qrDataInput);
        
        // Validate QR data structure
        if (!qrData.product_id || !qrData.name || !qrData.sale_price) {
            showToast('Invalid QR code data format', 'error');
            return;
        }
        
        // Add product from QR code to cart
        addProductToCart({
            id: qrData.product_id,
            name: qrData.name,
            category: qrData.category,
            sale_price: parseFloat(qrData.sale_price),
            stock: parseInt(qrData.stock) || 999,
            product_code: qrData.product_code
        });
        
        closeQRScannerModal();
        document.getElementById('qrDataInput').value = '';
        
        showToast(`Product "${qrData.name}" added to cart from QR code`, 'success');
        
    } catch (e) {
        showToast('Invalid QR code format', 'error');
        console.error('QR Data parsing error:', e);
    }
}

// Manual Product Addition Functions
function showManualProductModal() {
    document.getElementById('manualProductModal').classList.remove('hidden');
    document.getElementById('manualProductSearch').focus();
}

function closeManualProductModal() {
    document.getElementById('manualProductModal').classList.add('hidden');
    document.getElementById('manualProductForm').reset();
    document.getElementById('selectedProductInfo').classList.add('hidden');
    document.getElementById('manualProductResults').classList.add('hidden');
}

let selectedManualProduct = null;

function searchManualProducts() {
    const query = document.getElementById('manualProductSearch').value.trim();
    const resultsDiv = document.getElementById('manualProductResults');
    
    if (query.length < 2) {
        resultsDiv.classList.add('hidden');
        return;
    }
    
    showLoading();
    
    fetch(`api/billing.php?action=search_products&query=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success && data.products.length > 0) {
                let html = '';
                data.products.forEach(product => {
                    html += `
                        <div onclick="selectManualProduct(${JSON.stringify(product).replace(/"/g, '&quot;')})" 
                             class="p-3 hover:bg-blue-50 cursor-pointer border-b border-gray-100">
                            <div class="flex justify-between items-center">
                                <div>
                                    <div class="font-semibold text-gray-900">${product.name}</div>
                                    <div class="text-sm text-gray-600">${product.category} | Stock: ${product.stock}</div>
                                </div>
                                <div class="text-lg font-bold text-green-600">₹${parseFloat(product.sale_price).toFixed(2)}</div>
                            </div>
                        </div>`;
                });
                
                resultsDiv.innerHTML = html;
                resultsDiv.classList.remove('hidden');
            } else {
                resultsDiv.innerHTML = '<div class="p-3 text-gray-500 text-center">No products found</div>';
                resultsDiv.classList.remove('hidden');
            }
        })
        .catch(error => {
            hideLoading();
            showToast('Error searching products', 'error');
            console.error('Search error:', error);
        });
}

function selectManualProduct(product) {
    selectedManualProduct = product;
    
    // Update selected product info
    document.getElementById('selectedProductName').textContent = product.name;
    document.getElementById('selectedProductPrice').textContent = `₹${parseFloat(product.sale_price).toFixed(2)}`;
    document.getElementById('selectedProductStock').textContent = product.stock;
    document.getElementById('selectedProductCategory').textContent = product.category;
    
    // Show selected product info
    document.getElementById('selectedProductInfo').classList.remove('hidden');
    
    // Hide search results
    document.getElementById('manualProductResults').classList.add('hidden');
    
    // Update quantity max
    document.getElementById('manualQuantity').max = product.stock;
    document.getElementById('manualQuantity').value = Math.min(1, product.stock);
}

function addManualProduct() {
    if (!selectedManualProduct) {
        showToast('Please select a product first', 'error');
        return;
    }
    
    const quantity = parseInt(document.getElementById('manualQuantity').value);
    
    if (quantity <= 0) {
        showToast('Quantity must be greater than 0', 'error');
        return;
    }
    
    if (quantity > selectedManualProduct.stock) {
        showToast(`Only ${selectedManualProduct.stock} units available`, 'error');
        return;
    }
    
    // Add to cart
    addProductToCart(selectedManualProduct, quantity);
    
    closeManualProductModal();
    showToast(`${selectedManualProduct.name} (${quantity} units) added to cart`, 'success');
}

// Enhanced product addition to cart
function addProductToCart(product, quantity = 1) {
    const cartKey = product.id.toString();
    
    if (cart[cartKey]) {
        // Update existing item
        const newQuantity = cart[cartKey].quantity + quantity;
        if (newQuantity > product.stock) {
            showToast(`Insufficient stock! Only ${product.stock} units available.`, 'error');
            return;
        }
        cart[cartKey].quantity = newQuantity;
    } else {
        // Add new item
        cart[cartKey] = {
            id: product.id,
            name: product.name,
            category: product.category,
            price: parseFloat(product.sale_price),
            stock: product.stock,
            quantity: quantity,
            product_code: product.product_code
        };
    }
    
    updateCartDisplay();
    saveCart();
    showToast(`${product.name} added to cart`, 'success');
}

// Cart management functions
function saveCart() {
    localStorage.setItem('billing_cart', JSON.stringify(cart));
}

function loadCart() {
    const savedCart = localStorage.getItem('billing_cart');
    if (savedCart) {
        cart = JSON.parse(savedCart);
        updateCartDisplay();
    }
}

function updateQuantity(productId, newQuantity) {
    if (newQuantity <= 0) {
        removeFromCart(productId);
        return;
    }
    
    if (cart[productId]) {
        const item = cart[productId];
        if (newQuantity > item.stock) {
            showToast(`Insufficient stock! Only ${item.stock} units available.`, 'error');
            return;
        }
        
        cart[productId].quantity = parseInt(newQuantity);
        updateCartDisplay();
        saveCart();
    }
}

function removeFromCart(productId) {
    delete cart[productId];
    updateCartDisplay();
    saveCart();
    showToast('Product removed from cart', 'success');
}

function clearCart() {
    cart = {};
    updateCartDisplay();
    saveCart();
    showToast('Cart cleared', 'success');
}

// Product search functions
function searchProducts(query) {
    showLoading();
    
    fetch(`api/billing.php?action=search_products&query=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            hideLoading();
            
            if (data.success && data.products.length > 0) {
                let html = '';
                data.products.forEach(product => {
                    html += `
                        <div onclick="addProductToCart(${JSON.stringify(product).replace(/"/g, '&quot;')})" 
                             class="p-3 hover:bg-blue-50 cursor-pointer border-b border-gray-100">
                            <div class="flex justify-between items-center">
                                <div>
                                    <div class="font-semibold text-gray-900">${product.name}</div>
                                    <div class="text-sm text-gray-600">${product.category} | Stock: ${product.stock}</div>
                                </div>
                                <div class="text-lg font-bold text-green-600">₹${parseFloat(product.sale_price).toFixed(2)}</div>
                            </div>
                        </div>`;
                });
                
                document.getElementById('searchResults').innerHTML = html;
                document.getElementById('searchResults').classList.remove('hidden');
            } else {
                document.getElementById('searchResults').innerHTML = '<div class="p-3 text-gray-500 text-center">No products found</div>';
                document.getElementById('searchResults').classList.remove('hidden');
            }
        })
        .catch(error => {
            hideLoading();
            showToast('Error searching products', 'error');
            console.error('Search error:', error);
        });
}

function calculateTotals() {
    const cartTable = document.getElementById('cartTable');
    const cartTableBody = document.getElementById('cartTableBody');
    const emptyCartState = document.getElementById('emptyCartState');
    const cartSummary = document.getElementById('cartSummary');
    
    if (Object.keys(cart).length === 0) {
        cartTable.style.display = 'none';
        emptyCartState.style.display = 'block';
        cartSummary.classList.add('hidden');
        document.getElementById('checkoutBtn').disabled = true;
        document.getElementById('generateBillBtn').disabled = true;
        document.getElementById('whatsappBtn').disabled = true;
        document.getElementById('printBtn').disabled = true;
        return;
    }
    
    cartTable.style.display = 'table';
    emptyCartState.style.display = 'none';
    cartSummary.classList.remove('hidden');
    
    // Generate cart table rows with editable quantities
    let cartHTML = '';
    let subtotal = 0;
    
    Object.values(cart).forEach(item => {
        const itemSubtotal = item.price * item.quantity;
        subtotal += itemSubtotal;
        
        cartHTML += `
            <tr class="border-b border-gray-100 hover:bg-gray-50">
                <td class="py-3 px-4">
                    <div class="font-medium text-gray-900">${item.name}</div>
                </td>
                <td class="py-3 px-4 text-center">
                    <span class="font-medium text-gray-700">₹${item.price.toFixed(2)}</span>
                </td>
                <td class="py-3 px-4">
                    <div class="flex items-center justify-center space-x-2">
                        <button onclick="updateQuantity(${item.id}, ${item.quantity - 1})" 
                                class="w-8 h-8 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition flex items-center justify-center"
                                ${item.quantity <= 1 ? "disabled" : ""}>
                            <i class="fas fa-minus text-xs"></i>
                        </button>
                        <input type="number" value="${item.quantity}" min="1" max="${item.stock}"
                               onchange="updateQuantity(${item.id}, this.value)"
                               class="w-16 text-center font-semibold text-gray-900 border border-gray-300 rounded px-2 py-1">
                        <button onclick="updateQuantity(${item.id}, ${item.quantity + 1})" 
                                class="w-8 h-8 bg-green-100 text-green-600 rounded-lg hover:bg-green-200 transition flex items-center justify-center"
                                ${item.quantity >= item.stock ? "disabled" : ""}>
                            <i class="fas fa-plus text-xs"></i>
                        </button>
                    </div>
                </td>
                <td class="py-3 px-4 text-right">
                    <span class="font-bold text-gray-900">₹${itemSubtotal.toFixed(2)}</span>
                </td>
                <td class="py-3 px-4 text-center">
                    <button onclick="removeFromCart(${item.id})" 
                            class="w-8 h-8 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition flex items-center justify-center">
                        <i class="fas fa-trash text-xs"></i>
                    </button>
                </td>
            </tr>`;
    });
    
    cartTableBody.innerHTML = cartHTML;
    
    // Calculate totals
    const discountPercentage = parseFloat(document.getElementById('discountInput').value) || 0;
    const discountAmount = subtotal * (discountPercentage / 100);
    const subtotalAfterDiscount = subtotal - discountAmount;
    const tax = subtotalAfterDiscount * 0.05; // 5% tax
    const grandTotal = subtotalAfterDiscount + tax;
    
    // Update summary
    document.getElementById('grossSubtotal').textContent = `₹${subtotal.toFixed(2)}`;
    document.getElementById('discountAmount').textContent = `-₹${discountAmount.toFixed(2)}`;
    document.getElementById('tax').textContent = `₹${tax.toFixed(2)}`;
    document.getElementById('grandTotal').textContent = `₹${grandTotal.toFixed(2)}`;
    
    // Enable buttons
    document.getElementById('checkoutBtn').disabled = false;
    document.getElementById('generateBillBtn').disabled = false;
    document.getElementById('whatsappBtn').disabled = false;
    document.getElementById('printBtn').disabled = false;
    
    // Calculate change
    calculateChange();
}

function calculateChange() {
    const grandTotalText = document.getElementById('grandTotal').textContent;
    const grandTotal = parseFloat(grandTotalText.replace('₹', '').replace(',', ''));
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const paymentMethod = document.getElementById('paymentMethod').value;
    
    const changeAmount = document.getElementById('changeAmount');
    const balanceAmountField = document.getElementById('balanceAmountField');
    const changeDisplay = document.getElementById('changeDisplay');
    const balanceDisplay = document.getElementById('balanceDisplay');
    
    if (paymentMethod === 'credit') {
        // Show balance field for credit sales
        balanceAmountField.classList.remove('hidden');
        changeAmount.classList.add('hidden');
        balanceDisplay.textContent = `₹${grandTotal.toFixed(2)}`;
        document.getElementById('paidAmount').value = '0.00';
    } else if (paymentMethod === 'partial') {
        // Show both fields for partial payment
        balanceAmountField.classList.remove('hidden');
        changeAmount.classList.add('hidden');
        const balance = grandTotal - paidAmount;
        balanceDisplay.textContent = `₹${balance.toFixed(2)}`;
    } else {
        // Show only change for full payments
        balanceAmountField.classList.add('hidden');
        changeAmount.classList.remove('hidden');
        if (paidAmount >= grandTotal && grandTotal > 0) {
            const change = paidAmount - grandTotal;
            changeDisplay.textContent = `₹${change.toFixed(2)}`;
            changeAmount.classList.remove('hidden');
        } else {
            changeAmount.classList.add('hidden');
        }
    }
}

// Enhanced checkout with credit support
function checkout() {
    const customerId = document.getElementById('customerSelect').value;
    const paymentMethod = document.getElementById('paymentMethod').value;
    const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
    const grandTotalText = document.getElementById('grandTotal').textContent;
    const grandTotal = parseFloat(grandTotalText.replace('₹', '').replace(',', ''));
    
    if (Object.keys(cart).length === 0) {
        showToast('Cart is empty!', 'error');
        return;
    }
    
    // Validate payment
    if (paymentMethod === 'credit' && !customerId) {
        showToast('Customer must be selected for credit sales!', 'error');
        return;
    }
    
    if (paymentMethod !== 'credit' && paidAmount < grandTotal) {
        showToast('Paid amount is insufficient!', 'error');
        return;
    }
    
    const checkoutData = {
        customer_id: customerId || null,
        payment_method: paymentMethod,
        paid_amount: paidAmount,
        cart_items: Object.values(cart).map(item => ({
            product_id: item.id,
            quantity: item.quantity,
            price: item.price,
            cost_price: item.price * 0.7, // Estimated cost price
            total: item.price * item.quantity
        })),
        discount_percentage: parseFloat(document.getElementById('discountInput').value) || 0,
        subtotal: document.getElementById('grossSubtotal').textContent,
        discount_amount: document.getElementById('discountAmount').textContent.replace('-', ''),
        tax: document.getElementById('tax').textContent,
        total: document.getElementById('grandTotal').textContent
    };
    
    showLoading();
    
    fetch('api/billing.php?action=checkout', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(checkoutData)
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            showToast('Sale completed successfully!', 'success');
            
            // Auto-print thermal receipt
            if (data.invoice_id) {
                printThermalReceipt(data.invoice_id);
            }
            
            // Auto-clear cart for next customer
            cart = {};
            updateCartDisplay();
            saveCart();
            
            // Reset payment fields
            document.getElementById('paidAmount').value = '';
            document.getElementById('discountInput').value = '';
            document.getElementById('paymentMethod').value = 'cash';
            
            // Auto-focus search field for next customer
            document.getElementById('productSearch').focus();
            
            // Show WhatsApp share option
            if (customerId) {
                setTimeout(() => {
                    if (confirm('Send receipt via WhatsApp?')) {
                        sendBillViaWhatsApp(data.invoice_id);
                    }
                }, 1000);
            }
        } else {
            showToast(data.message || 'Checkout failed', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Checkout error', 'error');
    });
}

// Thermal receipt printing
function printThermalReceipt(invoiceId) {
    if (!invoiceId) {
        showToast('No invoice to print', 'error');
        return;
    }
    
    fetch(`api/billing.php?action=get_receipt&invoice_id=${invoiceId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const printWindow = window.open('', '_blank', 'width=300,height=600');
                printWindow.document.write(data.receipt_html);
                printWindow.document.close();
                printWindow.print();
            } else {
                showToast('Failed to generate receipt', 'error');
            }
        })
        .catch(error => {
            showToast('Error generating receipt', 'error');
        });
}

// WhatsApp sharing
function sendBillViaWhatsApp(invoiceId) {
    if (!invoiceId) {
        showToast('No invoice to share', 'error');
        return;
    }
    
    fetch(`api/billing.php?action=get_whatsapp_message&invoice_id=${invoiceId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const whatsappUrl = `https://api.whatsapp.com/send?phone=&text=${encodeURIComponent(data.message)}`;
                window.open(whatsappUrl, '_blank');
            } else {
                showToast('Failed to generate WhatsApp message', 'error');
            }
        })
        .catch(error => {
            showToast('Error generating WhatsApp message', 'error');
        });
}

// Enhanced barcode scanner to handle both barcodes and QR codes
function initializeBarcodeScanner() {
    let barcodeBuffer = "";
    let barcodeTimeout;
    
    $(document).on("keypress", function(e) {
        // Physical barcode scanner detection
        if (e.which >= 48 && e.which <= 57) { // Numbers 0-9
            clearTimeout(barcodeTimeout);
            barcodeBuffer += String.fromCharCode(e.which);
            
            barcodeTimeout = setTimeout(() => {
                barcodeBuffer = "";
            }, 100);
        } else if (e.which === 13 && barcodeBuffer.length >= 8) { // Enter key
            e.preventDefault();
            const barcode = barcodeBuffer.trim();
            barcodeBuffer = "";
            
            if (barcode.length >= 8) {
                searchByBarcode(barcode);
            }
        }
    });
}

// Enhanced search by barcode to handle QR codes
function searchByBarcode(barcode) {
    showLoading();
    
    // First try to find by barcode
    fetch(`api/billing.php?action=search_barcode&barcode=${encodeURIComponent(barcode)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.product) {
                addProductToCart(data.product);
                hideLoading();
                showToast(`${data.product.name} added to cart`, 'success');
            } else {
                // Try to parse as QR data if barcode lookup fails
                try {
                    const qrData = JSON.parse(barcode);
                    if (qrData.product_id && qrData.name) {
                        addProductToCart(qrData);
                        hideLoading();
                        showToast(`${qrData.name} added to cart from QR code`, 'success');
                    } else {
                        hideLoading();
                        showToast('Product not found', 'error');
                    }
                } catch (e) {
                    hideLoading();
                    showToast('Product not found', 'error');
                }
            }
        })
        .catch(error => {
            hideLoading();
            showToast('Error searching product', 'error');
            console.error('Search error:', error);
        });
}

// Setup event listeners
function setupEventListeners() {
    // Manual product search
    $('#manualProductSearch').on('input', function() {
        searchManualProducts();
    });
    
    // Product search
    $('#productSearch').on('input', function() {
        const query = $(this).val().trim();
        if (query.length >= 2) {
            searchProducts(query);
        } else {
            $('#searchResults').addClass('hidden');
        }
    });
    
    // Payment method change
    $('#paymentMethod').on('change', function() {
        updatePaymentFields();
    });
    
    // Discount input
    $('#discountInput').on('input', function() {
        calculateTotals();
    });
    
    // Paid amount input
    $('#paidAmount').on('input', function() {
        calculateChange();
    });
    
    // Close modals on escape key
    $(document).on('keydown', function(e) {
        if (e.which === 27) { // Escape key
            closeAddCustomerModal();
            closeManualProductModal();
            closeQRScannerModal();
        }
    });
}

// Show loading indicator
function showLoading() {
    // You can implement a loading overlay here
    console.log('Loading...');
}

// Hide loading indicator
function hideLoading() {
    // You can hide the loading overlay here
    console.log('Loading complete');
}

// Toast notification function
function showToast(message, type = 'info') {
    // Create toast notification
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 z-50 px-6 py-3 rounded-lg shadow-lg text-white font-medium transform transition-all duration-300 ${
        type === 'success' ? 'bg-green-600' : 
        type === 'error' ? 'bg-red-600' : 'bg-blue-600'
    }`;
    toast.textContent = message;
    
    document.body.appendChild(toast);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}
</script>';

// Thermal Receipt CSS
echo '<style>
@media print {
    body * {
        visibility: hidden;
    }
    .thermal-receipt, .thermal-receipt * {
        visibility: visible;
    }
    .thermal-receipt {
        position: absolute;
        left: 0;
        top: 0;
        width: 80mm;
        font-family: "Courier New", monospace;
        font-size: 12px;
        background: white;
        padding: 10px;
    }
    .thermal-receipt .header {
        text-align: center;
        font-weight: bold;
        margin-bottom: 10px;
    }
    .thermal-receipt .item {
        display: flex;
        justify-content: space-between;
        margin: 5px 0;
    }
    .thermal-receipt .total {
        border-top: 1px dashed #000;
        margin-top: 10px;
        padding-top: 5px;
        font-weight: bold;
    }
    .thermal-receipt .footer {
        text-align: center;
        margin-top: 15px;
        font-size: 10px;
    }
}
</style>';

<?php
$content = ob_get_clean();
$layoutPath = __DIR__ . '/../layouts/main.php';
include $layoutPath;
?>
