<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MANZAR COMPUTER - Point of Sale System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            body * { visibility: hidden; }
            .receipt, .receipt * { visibility: visible; }
            .receipt { 
                position: absolute; 
                left: 0; 
                top: 0; 
                width: 80mm; 
                font-family: "Courier New", monospace; 
                font-size: 12px; 
                background: white; 
                padding: 10px; 
            }
        }
        
        .scanner-active {
            animation: pulse 1.5s infinite;
        }
        
        @keyframes pulse {
            0% { background-color: rgb(239, 68, 68); }
            50% { background-color: rgb(220, 38, 38); }
            100% { background-color: rgb(239, 68, 68); }
        }
        
        .low-stock {
            background-color: #fef2f2;
            border: 1px solid #fca5a5;
        }
        
        .out-of-stock {
            background-color: #fee2e2;
            border: 1px solid #fca5a5;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-gradient-to-r from-blue-600 to-blue-800 text-white shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-cash-register text-2xl"></i>
                    <h1 class="text-2xl font-bold">MANZAR COMPUTER POS</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm">User: <strong><?php echo $_SESSION['user_name'] ?? 'Admin'; ?></strong></span>
                    <span class="text-sm" id="currentTime"></span>
                    <button onclick="window.location.href='logout.php'" class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded text-sm">
                        <i class="fas fa-sign-out-alt mr-1"></i>Logout
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container mx-auto px-4 py-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Panel - Product Search & Scanner -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-md p-4">
                    <h2 class="text-lg font-semibold mb-4 text-gray-800">
                        <i class="fas fa-search mr-2"></i>Product Scanner
                    </h2>
                    
                    <!-- Scanner Status -->
                    <div id="scannerStatus" class="mb-4 p-3 bg-gray-100 rounded text-center text-sm">
                        <i class="fas fa-barcode mr-2"></i>
                        <span id="scannerText">Scanner Ready - Scan or Enter Product Code</span>
                    </div>
                    
                    <!-- Manual Product Entry -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Product Search</label>
                        <div class="flex space-x-2">
                            <input type="text" id="productSearch" placeholder="Scan barcode or search product..." 
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <button onclick="clearSearch()" class="px-3 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Search Results -->
                    <div id="searchResults" class="hidden mb-4 max-h-48 overflow-y-auto border border-gray-200 rounded-lg">
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="grid grid-cols-2 gap-2">
                        <button onclick="showManualEntry()" class="bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700">
                            <i class="fas fa-keyboard mr-2"></i>Manual Entry
                        </button>
                        <button onclick="showStockInfo()" class="bg-green-600 text-white px-3 py-2 rounded hover:bg-green-700">
                            <i class="fas fa-boxes mr-2"></i>Stock Info
                        </button>
                    </div>
                </div>
            </div>

            <!-- Center Panel - Shopping Cart -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-md p-4">
                    <h2 class="text-lg font-semibold mb-4 text-gray-800">
                        <i class="fas fa-shopping-cart mr-2"></i>Shopping Cart
                    </h2>
                    
                    <!-- Cart Items -->
                    <div id="cartContainer">
                        <div id="emptyCart" class="text-center py-8 text-gray-500">
                            <i class="fas fa-shopping-cart text-4xl mb-4"></i>
                            <p class="text-lg">Cart is empty</p>
                            <p class="text-sm">Add products to get started</p>
                        </div>
                        
                        <div id="cartItems" class="hidden">
                            <div class="mb-4">
                                <div class="flex justify-between items-center mb-2">
                                    <input type="text" id="discountInput" placeholder="Discount %" 
                                           class="w-24 px-2 py-1 border border-gray-300 rounded">
                                    <button onclick="applyDiscount()" class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600">
                                        Apply Discount
                                    </button>
                                </div>
                            </div>
                            
                            <table class="w-full">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="px-4 py-2 text-left">Product</th>
                                        <th class="px-4 py-2 text-center">Price</th>
                                        <th class="px-4 py-2 text-center">Qty</th>
                                        <th class="px-4 py-2 text-right">Subtotal</th>
                                        <th class="px-4 py-2 text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="cartTableBody">
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Cart Summary -->
                        <div id="cartSummary" class="hidden mt-4 pt-4 border-t border-gray-200">
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span class="font-medium">Gross Total:</span>
                                    <span class="font-bold" id="grossTotal">₹0.00</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium">Discount:</span>
                                    <span class="font-bold text-red-600" id="discountAmount">₹0.00</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium">Grand Total:</span>
                                    <span class="font-bold text-xl" id="grandTotal">₹0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Panel - Customer & Payment -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-md p-4">
                    <h2 class="text-lg font-semibold mb-4 text-gray-800">
                        <i class="fas fa-user mr-2"></i>Customer & Payment
                    </h2>
                    
                    <!-- Customer Selection -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Customer</label>
                        <select id="customerSelect" onchange="loadCustomerInfo()" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            <option value="">Walk-in Customer</option>
                            <option value="">+ Add New Customer +</option>
                        </select>
                        <button onclick="showAddCustomerModal()" class="mt-2 w-full bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700">
                            <i class="fas fa-plus mr-2"></i>Add New Customer
                        </button>
                    </div>
                    
                    <!-- Customer Info Display -->
                    <div id="customerInfo" class="hidden mb-4 p-3 bg-blue-50 rounded">
                        <div class="text-sm">
                            <div><strong>Current Balance:</strong> <span id="customerBalance">₹0.00</span></div>
                            <div><strong>Total Purchases:</strong> <span id="customerPurchases">0</span></div>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method</label>
                        <select id="paymentMethod" onchange="updatePaymentFields()" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="mobile">Mobile Payment</option>
                            <option value="credit">Credit</option>
                            <option value="partial">Partial Payment</option>
                        </select>
                    </div>
                    
                    <!-- Payment Fields -->
                    <div id="paymentFields" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Paid Amount</label>
                            <input type="number" id="paidAmount" placeholder="0.00" step="0.01"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        </div>
                        
                        <div id="changeAmount" class="hidden">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Change</label>
                            <div class="w-full px-3 py-2 bg-green-100 border border-green-300 rounded-lg font-bold text-green-800">
                                ₹0.00
                            </div>
                        </div>
                        
                        <div id="balanceAmount" class="hidden">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Balance Due</label>
                            <div class="w-full px-3 py-2 bg-red-100 border border-red-300 rounded-lg font-bold text-red-800">
                                ₹0.00
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="grid grid-cols-1 gap-2">
                        <button onclick="completeSale()" id="completeSaleBtn" disabled
                                class="bg-green-600 text-white px-4 py-3 rounded-lg hover:bg-green-700 disabled:bg-gray-400 disabled:cursor-not-allowed">
                            <i class="fas fa-check-circle mr-2"></i>Complete Sale
                        </button>
                        
                        <button onclick="printReceipt()" id="printBtn" disabled
                                class="bg-blue-600 text-white px-4 py-3 rounded-lg hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed">
                            <i class="fas fa-print mr-2"></i>Print Receipt
                        </button>
                        
                        <button onclick="sendWhatsApp()" id="whatsappBtn" disabled
                                class="bg-green-500 text-white px-4 py-3 rounded-lg hover:bg-green-600 disabled:bg-gray-400 disabled:cursor-not-allowed">
                            <i class="fab fa-whatsapp mr-2"></i>Send WhatsApp
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Manual Entry Modal -->
    <div id="manualEntryModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="bg-white rounded-lg p-6 w-96 max-w-full mx-4">
            <h3 class="text-lg font-semibold mb-4">Manual Product Entry</h3>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Product Name/Code</label>
                    <input type="text" id="manualProductName" placeholder="Enter product name or code..."
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Quantity</label>
                    <input type="number" id="manualQuantity" value="1" min="1"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                
                <div id="manualSearchResults" class="max-h-48 overflow-y-auto border border-gray-200 rounded-lg">
                </div>
            </div>
            
            <div class="mt-4 flex justify-end space-x-2">
                <button onclick="closeManualEntryModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                    Cancel
                </button>
                <button onclick="addManualProduct()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    Add to Cart
                </button>
            </div>
        </div>
    </div>

    <!-- Add Customer Modal -->
    <div id="addCustomerModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="bg-white rounded-lg p-6 w-96 max-w-full mx-4">
            <h3 class="text-lg font-semibold mb-4">Add New Customer</h3>
            
            <form id="addCustomerForm" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Name *</label>
                    <input type="text" name="customerName" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                    <input type="tel" name="customerPhone"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                    <input type="email" name="customerEmail"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                    <textarea name="customerAddress" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg"></textarea>
                </div>
            </form>
            
            <div class="mt-4 flex justify-end space-x-2">
                <button onclick="closeAddCustomerModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                    Cancel
                </button>
                <button onclick="addNewCustomer()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    Add Customer
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Notifications -->
    <div id="toastContainer" class="fixed top-4 right-4 z-50 space-y-2"></div>

    <!-- Receipt Modal -->
    <div id="receiptModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="bg-white rounded-lg p-6 w-96 max-w-full mx-4 receipt">
            <div id="receiptContent">
                <!-- Receipt content will be generated here -->
            </div>
            <div class="mt-4 flex justify-end">
                <button onclick="closeReceiptModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400">
                    Close
                </button>
                <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-print mr-2"></i>Print
                </button>
            </div>
        </div>
    </div>

    <script src="pos_logic.js"></script>
</body>
</html>
