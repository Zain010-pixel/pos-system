<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post-Sale UI Actions Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #1a1a2e; color: #e8e8e8; padding: 20px; }
        .card { background: rgba(22, 33, 62, 0.9); border: 1px solid rgba(83, 52, 131, 0.3); margin-bottom: 20px; }
        .card-header { background: linear-gradient(135deg, #0f3460 0%, #533483 100%); }
        .success-toast { position: fixed; top: 20px; right: 20px; z-index: 9999; }
        .receipt-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 1000; }
        .receipt-content { background: white; color: black; max-width: 400px; margin: 50px auto; padding: 20px; border-radius: 10px; }
        .table { color: #e8e8e8; }
        .btn-success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none; }
        .btn-primary { background: linear-gradient(135deg, #533483 0%, #0f3460 100%); border: none; }
        @media print { body * { visibility: hidden; } .receipt-content, .receipt-content * { visibility: visible; } .receipt-content { position: absolute; left: 0; top: 0; } }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="text-center mb-4">🎯 Post-Sale UI Actions Test</h1>
        
        <!-- Success Toast Container -->
        <div id="toastContainer" class="success-toast"></div>
        
        <!-- Test Controls -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-gear"></i> Test Controls</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <button onclick="testSuccessNotification()" class="btn btn-success w-100 mb-2">
                            <i class="bi bi-check-circle"></i> Test Success Toast
                        </button>
                    </div>
                    <div class="col-md-4">
                        <button onclick="testCartReset()" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-arrow-clockwise"></i> Test Cart Reset
                        </button>
                    </div>
                    <div class="col-md-4">
                        <button onclick="testReceiptGeneration()" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-receipt"></i> Test Receipt
                        </button>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <button onclick="simulateSuccessfulSale()" class="btn btn-success w-100 mb-2">
                            <i class="bi bi-bag-check"></i> Simulate Complete Sale
                        </button>
                    </div>
                    <div class="col-md-6">
                        <button onclick="fetchTodaySales()" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-refresh"></i> Refresh Today's Sales
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Cart Status -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-cart"></i> Cart Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <label>Cart Items:</label>
                        <div id="cartCount" class="badge bg-primary">0</div>
                    </div>
                    <div class="col-md-3">
                        <label>Total Amount:</label>
                        <div id="totalAmount" class="badge bg-success">₹0.00</div>
                    </div>
                    <div class="col-md-3">
                        <label>Customer:</label>
                        <div id="customerStatus" class="badge bg-info">None</div>
                    </div>
                    <div class="col-md-3">
                        <label>Payment:</label>
                        <div id="paymentStatus" class="badge bg-warning">₹0.00</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Today's Recent Sales -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-graph-up"></i> Today's Recent Sales</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Paid</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody id="todaySalesTable">
                            <tr>
                                <td colspan="7" class="text-center text-muted">Loading today's sales...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Features Implemented -->
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-check2-square"></i> Post-Sale Features Implemented</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>✅ Success Notifications</h6>
                        <ul>
                            <li>Toast notifications with emojis</li>
                            <li>Auto-dismiss after 3 seconds</li>
                            <li>Success/error/info types</li>
                            <li>Fade-in/out animations</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>✅ Cart & Form Reset</h6>
                        <ul>
                            <li>Clear cart array completely</li>
                            <li>Reset payment fields to 0</li>
                            <li>Clear customer selection</li>
                            <li>Clear search inputs</li>
                        </ul>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <h6>✅ Today's Sales Table</h6>
                        <ul>
                            <li>Auto-refresh on page load</li>
                            <li>Auto-refresh after sale</li>
                            <li>Real-time data fetching</li>
                            <li>No page reload needed</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>✅ Receipt Generation</h6>
                        <ul>
                            <li>Printable receipt layout</li>
                            <li>Complete transaction details</li>
                            <li>Auto-open after sale</li>
                            <li>Print-optimized CSS</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Receipt Modal -->
    <div id="receiptModal" class="receipt-modal">
        <div class="receipt-content" id="receiptContent">
            <!-- Receipt will be generated here -->
        </div>
        <div class="text-center mt-3">
            <button onclick="window.print()" class="btn btn-primary me-2">
                <i class="bi bi-printer"></i> Print Receipt
            </button>
            <button onclick="closeReceipt()" class="btn btn-secondary">
                <i class="bi bi-x-circle"></i> Close
            </button>
        </div>
    </div>

    <script>
        // Test state
        let cart = [];
        let selectedCustomer = null;
        let currentSaleId = null;
        
        // Show success toast notification
        function showNotification(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `alert alert-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} alert-dismissible fade show`;
            toast.style.minWidth = '300px';
            toast.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="bi bi-${type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'info-circle'} me-2"></i>
                    <span>${message}</span>
                    <button type="button" class="btn-close ms-auto" onclick="this.parentElement.parentElement.remove()"></button>
                </div>
            `;
            
            document.getElementById('toastContainer').appendChild(toast);
            
            setTimeout(() => {
                if (toast.parentElement) {
                    toast.remove();
                }
            }, 3000);
        }
        
        // Test success notification
        function testSuccessNotification() {
            showNotification('✅ Sale completed successfully! Invoice #12345', 'success');
        }
        
        // Test cart reset
        function testCartReset() {
            cart = [];
            selectedCustomer = null;
            updateCartStatus();
            showNotification('🔄 Cart and form reset successfully', 'info');
        }
        
        // Update cart status display
        function updateCartStatus() {
            document.getElementById('cartCount').textContent = cart.length;
            document.getElementById('totalAmount').textContent = `₹${cart.reduce((sum, item) => sum + (item.price * item.quantity), 0).toFixed(2)}`;
            document.getElementById('customerStatus').textContent = selectedCustomer ? selectedCustomer.name : 'None';
            document.getElementById('paymentStatus').textContent = '₹0.00';
        }
        
        // Test receipt generation
        function testReceiptGeneration() {
            const receiptContent = `
                <div class="text-center mb-4">
                    <h2 class="text-xl font-bold">MANZAR COMPUTER</h2>
                    <p class="text-sm">Computer & Electronics Shop</p>
                </div>
                
                <div class="border-t border-b border-gray-300 py-2 mb-4">
                    <p class="text-sm"><strong>Invoice:</strong> #TEST123</p>
                    <p class="text-sm"><strong>Date:</strong> ${new Date().toLocaleDateString()}</p>
                    <p class="text-sm"><strong>Customer:</strong> Test Customer</p>
                </div>
                
                <table class="w-full mb-4">
                    <thead>
                        <tr class="border-b">
                            <th class="text-left text-sm">Item</th>
                            <th class="text-center text-sm">Qty</th>
                            <th class="text-right text-sm">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b">
                            <td class="text-xs py-1">Test Product</td>
                            <td class="text-center text-xs py-1">1</td>
                            <td class="text-right text-xs py-1">₹500.00</td>
                        </tr>
                    </tbody>
                </table>
                
                <div class="border-t pt-2">
                    <div class="flex justify-between text-sm font-bold">
                        <span><strong>Total:</strong></span>
                        <span>₹500.00</span>
                    </div>
                </div>
                
                <div class="text-center mt-4 text-xs">
                    <p>Thank you for your purchase!</p>
                </div>
            `;
            
            document.getElementById('receiptContent').innerHTML = receiptContent;
            document.getElementById('receiptModal').style.display = 'block';
        }
        
        // Close receipt
        function closeReceipt() {
            document.getElementById('receiptModal').style.display = 'none';
        }
        
        // Simulate complete sale
        function simulateSuccessfulSale() {
            // Show success notification
            showNotification('✅ Sale completed successfully! Invoice #' + Math.floor(Math.random() * 10000), 'success');
            
            // Generate receipt
            testReceiptGeneration();
            
            // Reset cart
            setTimeout(() => {
                testCartReset();
                fetchTodaySales();
            }, 1000);
        }
        
        // Fetch today's sales
        function fetchTodaySales() {
            const tbody = document.getElementById('todaySalesTable');
            
            // Simulate API call
            setTimeout(() => {
                const mockSales = [
                    { id: 1001, customer_name: 'John Doe', total_amount: 1500, paid_amount: 1500, balance: 0, payment_status: 'Paid', created_at: '10:30 AM' },
                    { id: 1002, customer_name: 'Jane Smith', total_amount: 800, paid_amount: 500, balance: 300, payment_status: 'Pending', created_at: '10:15 AM' },
                    { id: 1003, customer_name: 'Walk-in', total_amount: 1200, paid_amount: 1200, balance: 0, payment_status: 'Paid', created_at: '09:45 AM' }
                ];
                
                if (mockSales.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No sales found</td></tr>';
                    return;
                }
                
                tbody.innerHTML = mockSales.map(sale => `
                    <tr>
                        <td>#${sale.id}</td>
                        <td>${sale.customer_name}</td>
                        <td class="text-end">₹${sale.total_amount.toFixed(2)}</td>
                        <td class="text-end">₹${sale.paid_amount.toFixed(2)}</td>
                        <td class="text-end">₹${sale.balance.toFixed(2)}</td>
                        <td class="text-center">
                            <span class="badge ${sale.payment_status === 'Paid' ? 'bg-success' : 'bg-warning'}">
                                ${sale.payment_status}
                            </span>
                        </td>
                        <td>${sale.created_at}</td>
                    </tr>
                `).join('');
                
                showNotification('📊 Today\'s sales refreshed', 'info');
            }, 500);
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateCartStatus();
            fetchTodaySales();
            console.log('🚀 Post-Sale UI Actions Test initialized');
        });
    </script>
</body>
</html>
