<?php
require_once 'config/database.php';

// Set JSON header for AJAX responses
header('Content-Type: application/json');

// Handle AJAX requests
if (isset($_POST['action'])) {
    try {
        // Direct PDO connection to avoid Database class issues
        $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $action = $_POST['action'];
        
        switch ($action) {
            case 'search_product':
                $search = trim($_POST['search'] ?? '');
                $products = [];
                
                if (!empty($search)) {
                    $stmt = $conn->prepare("
                        SELECT id, name, product_code, sale_price, stock 
                        FROM products 
                        WHERE (name LIKE ? OR product_code LIKE ?) 
                        AND stock > 0 
                        ORDER BY name 
                        LIMIT 10
                    ");
                    $searchParam = "%$search%";
                    $stmt->execute([$searchParam, $searchParam]);
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $products[] = [
                            'id' => $row['id'],
                            'name' => $row['name'],
                            'code' => $row['product_code'],
                            'price' => number_format($row['sale_price'], 2),
                            'stock' => $row['stock']
                        ];
                    }
                }
                
                echo json_encode(['success' => true, 'products' => $products]);
                break;
                
            case 'search_customer':
                $search = trim($_POST['search'] ?? '');
                $customers = [];
                
                if (!empty($search)) {
                    $stmt = $conn->prepare("
                        SELECT id, name, phone, address 
                        FROM customers 
                        WHERE name LIKE ? OR phone LIKE ? 
                        ORDER BY name 
                        LIMIT 10
                    ");
                    $searchParam = "%$search%";
                    $stmt->execute([$searchParam, $searchParam]);
                    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                echo json_encode(['success' => true, 'customers' => $customers]);
                break;
                
            case 'add_customer':
                $name = trim($_POST['name'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $address = trim($_POST['address'] ?? '');
                
                if (empty($name) || empty($phone)) {
                    echo json_encode(['success' => false, 'message' => 'Name and phone are required']);
                    break;
                }
                
                // Check if customer already exists
                $stmt = $conn->prepare("SELECT id FROM customers WHERE phone = ?");
                $stmt->execute([$phone]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existing) {
                    echo json_encode(['success' => true, 'customer' => $existing, 'message' => 'Customer already exists']);
                } else {
                    $stmt = $conn->prepare("INSERT INTO customers (name, phone, address) VALUES (?, ?, ?)");
                    
                    if ($stmt->execute([$name, $phone, $address])) {
                        $customer_id = $conn->lastInsertId();
                        echo json_encode([
                            'success' => true, 
                            'customer' => ['id' => $customer_id, 'name' => $name, 'phone' => $phone, 'address' => $address],
                            'message' => 'Customer added successfully'
                        ]);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Failed to add customer']);
                    }
                }
                break;
                
            case 'save_sale':
                $cart = json_decode($_POST['cart'] ?? '[]', true);
                $customer_id = intval($_POST['customer_id'] ?? 0);
                $total_amount = floatval($_POST['total_amount'] ?? 0);
                $paid_amount = floatval($_POST['paid_amount'] ?? 0);
                $payment_status = ($paid_amount >= $total_amount) ? 'Paid' : 'Pending';
                
                if (empty($cart)) {
                    echo json_encode(['success' => false, 'message' => 'Cart is empty']);
                    break;
                }
                
                $conn->beginTransaction();
                
                try {
                    // Insert sale record
                    $stmt = $conn->prepare("
                        INSERT INTO sales (customer_id, total_amount, paid_amount, payment_status, created_at) 
                        VALUES (?, ?, ?, ?, NOW())
                    ");
                    $stmt->execute([$customer_id, $total_amount, $paid_amount, $payment_status]);
                    $sale_id = $conn->lastInsertId();
                    
                    // Insert sale items and update stock
                    foreach ($cart as $item) {
                        $product_id = intval($item['id']);
                        $quantity = intval($item['quantity']);
                        $unit_price = floatval($item['price']);
                        $subtotal = $unit_price * $quantity;
                        
                        // Insert sale item
                        $stmt = $conn->prepare("
                            INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$sale_id, $product_id, $quantity, $unit_price, $subtotal]);
                        
                        // Update product stock
                        $stmt = $conn->prepare("
                            UPDATE products 
                            SET stock = stock - ? 
                            WHERE id = ? AND stock >= ?
                        ");
                        $stmt->execute([$quantity, $product_id, $quantity]);
                        
                        if ($stmt->rowCount() === 0) {
                            throw new Exception("Insufficient stock for product ID: $product_id");
                        }
                    }
                    
                    $conn->commit();
                    
                    // Get sale details for receipt
                    $stmt = $conn->prepare("
                        SELECT s.*, c.name as customer_name, c.phone as customer_phone
                        FROM sales s
                        LEFT JOIN customers c ON s.customer_id = c.id
                        WHERE s.id = ?
                    ");
                    $stmt->execute([$sale_id]);
                    $sale = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    echo json_encode([
                        'success' => true, 
                        'sale_id' => $sale_id,
                        'sale' => $sale,
                        'message' => 'Sale completed successfully'
                    ]);
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    
    exit;
}

// Get current date for display
$current_date = date('Y-m-d H:i:s');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manzar POS - Billing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-dark: #1a1a2e;
            --secondary-dark: #16213e;
            --accent-dark: #0f3460;
            --accent-light: #533483;
            --text-light: #e8e8e8;
            --text-muted: #a8a8a8;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--secondary-dark) 100%);
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        .main-container {
            padding: 20px;
        }
        
        .card {
            background: rgba(22, 33, 62, 0.9);
            border: 1px solid rgba(83, 52, 131, 0.3);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--accent-dark) 0%, var(--accent-light) 100%);
            border-bottom: 1px solid rgba(83, 52, 131, 0.5);
            border-radius: 15px 15px 0 0 !important;
            color: white;
            font-weight: 600;
        }
        
        .form-control, .form-select {
            background: rgba(26, 26, 46, 0.8);
            border: 1px solid rgba(83, 52, 131, 0.5);
            color: var(--text-light);
            border-radius: 8px;
        }
        
        .form-control:focus, .form-select:focus {
            background: rgba(26, 26, 46, 0.9);
            border-color: var(--accent-light);
            color: var(--text-light);
            box-shadow: 0 0 0 0.2rem rgba(83, 52, 131, 0.25);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-light) 0%, var(--accent-dark) 100%);
            border: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(83, 52, 131, 0.4);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            border-radius: 8px;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
            border: none;
            border-radius: 8px;
        }
        
        .table {
            color: var(--text-light);
        }
        
        .table thead th {
            border-bottom: 2px solid var(--accent-light);
            color: var(--text-light);
            font-weight: 600;
        }
        
        .table tbody tr {
            border-bottom: 1px solid rgba(83, 52, 131, 0.2);
        }
        
        .table tbody tr:hover {
            background: rgba(83, 52, 131, 0.1);
        }
        
        .search-result {
            cursor: pointer;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 5px;
            background: rgba(26, 26, 46, 0.6);
            border: 1px solid rgba(83, 52, 131, 0.3);
            transition: all 0.2s ease;
        }
        
        .search-result:hover {
            background: rgba(83, 52, 131, 0.2);
            transform: translateX(5px);
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-paid {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }
        
        .status-pending {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
            color: white;
        }
        
        .qr-scanner-status {
            background: rgba(40, 167, 69, 0.2);
            border: 1px solid #28a745;
            border-radius: 8px;
            padding: 10px;
        }
        
        .receipt-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
        }
        
        .receipt-content {
            background: white;
            color: black;
            max-width: 400px;
            margin: 50px auto;
            padding: 20px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            border-radius: 10px;
        }
        
        @media print {
            body * { visibility: hidden; }
            .receipt-content, .receipt-content * { visibility: visible; }
            .receipt-content { position: absolute; left: 0; top: 0; }
        }
        
        .header-title {
            background: linear-gradient(135deg, var(--accent-light) 0%, var(--accent-dark) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }
        
        .quantity-btn {
            width: 25px;
            height: 25px;
            border: none;
            border-radius: 4px;
            background: var(--accent-light);
            color: white;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .quantity-btn:hover {
            background: var(--accent-dark);
            transform: scale(1.1);
        }
        
        .quantity-display {
            min-width: 30px;
            text-align: center;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Header -->
        <div class="text-center mb-4">
            <h1 class="header-title display-4">Manzar POS - Billing System</h1>
            <p class="text-muted">Current Date: <?php echo $current_date; ?></p>
        </div>

        <div class="row">
            <!-- Left Column - Product Entry (70%) -->
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-box-seam"></i> Product Entry</h5>
                    </div>
                    <div class="card-body">
                        <!-- Product Search -->
                        <div class="mb-3">
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-secondary">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" id="productSearch" class="form-control" placeholder="Search products by name or code...">
                            </div>
                            <div id="productResults" class="mt-2" style="max-height: 200px; overflow-y: auto; display: none;"></div>
                        </div>
                        
                        <!-- QR Scanner Status -->
                        <div class="qr-scanner-status mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">QR Scanner Status:</span>
                                <span class="badge bg-success">Active</span>
                            </div>
                            <small class="text-muted">Ready to scan QR codes...</small>
                        </div>
                        
                        <!-- Cart Table -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th class="text-center">Price</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Subtotal</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="cartTable">
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            No items in cart. Scan QR codes or search for products.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Customer & Payment (30%) -->
            <div class="col-lg-4">
                <!-- Customer Info -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-people"></i> Customer Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-secondary">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" id="customerSearch" class="form-control" placeholder="Search customer by name or phone...">
                            </div>
                            <div id="customerResults" class="mt-2" style="max-height: 200px; overflow-y: auto; display: none;"></div>
                        </div>
                        
                        <div id="selectedCustomer" class="alert alert-info" style="display: none;">
                            <strong id="customerName"></strong><br>
                            <small id="customerPhone"></small><br>
                            <small id="customerAddress"></small>
                        </div>
                        
                        <button id="newCustomerBtn" class="btn btn-outline-light w-100">
                            <i class="bi bi-person-plus"></i> Add New Customer
                        </button>
                    </div>
                </div>

                <!-- Payment Summary -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-credit-card"></i> Payment Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Subtotal:</span>
                                <span id="subtotal" class="fw-bold">Rs0.00</span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span>Discount:</span>
                                <input type="number" id="discount" class="form-control form-control-sm" value="0" min="0" step="0.01" style="width: 100px;">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold">Total:</span>
                                <span id="total" class="fw-bold fs-5">Rs0.00</span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span>Amount Paid:</span>
                                <input type="number" id="paidAmount" class="form-control form-control-sm" value="0" min="0" step="0.01" style="width: 100px;">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Balance:</span>
                                <span id="balance" class="fw-bold">Rs0.00</span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span>Status:</span>
                                <span id="paymentStatus" class="status-badge status-pending">Pending</span>
                            </div>
                        </div>
                        
                        <button id="completeSaleBtn" class="btn btn-success w-100 btn-lg">
                            <i class="bi bi-check-circle"></i> Complete Sale
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- New Customer Modal -->
    <div class="modal fade" id="customerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-dark text-light">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title">Add New Customer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="customerForm">
                        <div class="mb-3">
                            <label class="form-label">Customer Name</label>
                            <input type="text" id="newCustomerName" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" id="newCustomerPhone" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea id="newCustomerAddress" class="form-control" rows="2"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="saveCustomerBtn" class="btn btn-primary">Save Customer</button>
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
            <button onclick="shareWhatsApp()" class="btn btn-success me-2">
                <i class="bi bi-whatsapp"></i> Share on WhatsApp
            </button>
            <button onclick="closeReceipt()" class="btn btn-secondary">
                <i class="bi bi-x-circle"></i> Close
            </button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global state
        let cart = [];
        let selectedCustomer = null;
        let currentSale = null;

        // QR Scanner Listener
        let scanBuffer = '';
        let scanTimeout;
        
        document.addEventListener('keydown', function(event) {
            // Detect QR scanner input (rapid keystrokes)
            clearTimeout(scanTimeout);
            
            if (event.key.length === 1 && !event.ctrlKey && !event.altKey && !event.metaKey) {
                scanBuffer += event.key;
                
                scanTimeout = setTimeout(() => {
                    if (scanBuffer.includes('{') && scanBuffer.includes('}')) {
                        try {
                            const jsonData = JSON.parse(scanBuffer);
                            addProductFromQR(jsonData);
                        } catch (e) {
                            console.error('Invalid QR data:', e);
                        }
                    }
                    scanBuffer = '';
                }, 100);
            } else if (event.key === 'Enter') {
                // Handle Enter key for QR scanner
                if (scanBuffer.includes('{') && scanBuffer.includes('}')) {
                    try {
                        const jsonData = JSON.parse(scanBuffer);
                        addProductFromQR(jsonData);
                        scanBuffer = '';
                    } catch (e) {
                        console.error('Invalid QR data:', e);
                    }
                }
            }
        });

        // Add product from QR code
        function addProductFromQR(qrData) {
            const existingItem = cart.find(item => item.id == qrData.id);
            
            if (existingItem) {
                if (existingItem.quantity < parseInt(qrData.stock)) {
                    existingItem.quantity++;
                    updateCartDisplay();
                    showNotification('Product quantity updated', 'success');
                } else {
                    showNotification('Insufficient stock available', 'error');
                }
            } else {
                if (parseInt(qrData.stock) > 0) {
                    cart.push({
                        id: qrData.id,
                        name: qrData.name,
                        code: qrData.code,
                        price: parseFloat(qrData.price),
                        quantity: 1,
                        stock: parseInt(qrData.stock)
                    });
                    updateCartDisplay();
                    showNotification('Product added to cart', 'success');
                } else {
                    showNotification('Product out of stock', 'error');
                }
            }
        }

        // Product search
        let productSearchTimeout;
        document.getElementById('productSearch').addEventListener('input', function(e) {
            clearTimeout(productSearchTimeout);
            const search = e.target.value.trim();
            
            productSearchTimeout = setTimeout(() => {
                if (search.length > 0) {
                    fetch('billing.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=search_product&search=${encodeURIComponent(search)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            displayProductResults(data.products);
                        }
                    });
                } else {
                    document.getElementById('productResults').style.display = 'none';
                }
            }, 300);
        });

        function displayProductResults(products) {
            const resultsDiv = document.getElementById('productResults');
            
            if (products.length > 0) {
                resultsDiv.innerHTML = products.map(product => `
                    <div class="search-result" onclick="addProductToCart(${product.id}, '${product.name}', '${product.code}', ${product.price}, ${product.stock})">
                        <div class="fw-bold">${product.name}</div>
                        <small class="text-muted">Code: ${product.code} | Stock: ${product.stock} | Price: Rs${product.price}</small>
                    </div>
                `).join('');
                resultsDiv.style.display = 'block';
            } else {
                resultsDiv.innerHTML = '<div class="text-muted text-center p-3">No products found</div>';
                resultsDiv.style.display = 'block';
            }
        }

        function addProductToCart(id, name, code, price, stock) {
            const existingItem = cart.find(item => item.id == id);
            
            if (existingItem) {
                if (existingItem.quantity < stock) {
                    existingItem.quantity++;
                    updateCartDisplay();
                    showNotification('Product quantity updated', 'success');
                } else {
                    showNotification('Insufficient stock available', 'error');
                }
            } else {
                cart.push({ id, name, code, price, quantity: 1, stock });
                updateCartDisplay();
                showNotification('Product added to cart', 'success');
            }
            
            document.getElementById('productSearch').value = '';
            document.getElementById('productResults').style.display = 'none';
        }

        // Customer search
        let customerSearchTimeout;
        document.getElementById('customerSearch').addEventListener('input', function(e) {
            clearTimeout(customerSearchTimeout);
            const search = e.target.value.trim();
            
            customerSearchTimeout = setTimeout(() => {
                if (search.length > 0) {
                    fetch('billing.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=search_customer&search=${encodeURIComponent(search)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            displayCustomerResults(data.customers);
                        }
                    });
                } else {
                    document.getElementById('customerResults').style.display = 'none';
                }
            }, 300);
        });

        function displayCustomerResults(customers) {
            const resultsDiv = document.getElementById('customerResults');
            
            if (customers.length > 0) {
                resultsDiv.innerHTML = customers.map(customer => `
                    <div class="search-result" onclick="selectCustomer(${customer.id}, '${customer.name}', '${customer.phone}', '${customer.address || ''}')">
                        <div class="fw-bold">${customer.name}</div>
                        <small class="text-muted">${customer.phone}</small>
                        ${customer.address ? `<br><small class="text-muted">${customer.address}</small>` : ''}
                    </div>
                `).join('');
                resultsDiv.style.display = 'block';
            } else {
                resultsDiv.innerHTML = '<div class="text-muted text-center p-3">No customers found</div>';
                resultsDiv.style.display = 'block';
            }
        }

        function selectCustomer(id, name, phone, address) {
            selectedCustomer = { id, name, phone, address };
            document.getElementById('customerName').textContent = name;
            document.getElementById('customerPhone').textContent = phone;
            document.getElementById('customerAddress').textContent = address;
            document.getElementById('selectedCustomer').style.display = 'block';
            document.getElementById('customerSearch').value = '';
            document.getElementById('customerResults').style.display = 'none';
            showNotification('Customer selected', 'success');
        }

        // New customer modal
        const customerModal = new bootstrap.Modal(document.getElementById('customerModal'));
        
        document.getElementById('newCustomerBtn').addEventListener('click', function() {
            customerModal.show();
        });

        document.getElementById('saveCustomerBtn').addEventListener('click', function() {
            const name = document.getElementById('newCustomerName').value.trim();
            const phone = document.getElementById('newCustomerPhone').value.trim();
            const address = document.getElementById('newCustomerAddress').value.trim();
            
            if (name && phone) {
                fetch('billing.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=add_customer&name=${encodeURIComponent(name)}&phone=${encodeURIComponent(phone)}&address=${encodeURIComponent(address)}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        selectCustomer(data.customer.id, data.customer.name, data.customer.phone, data.customer.address);
                        customerModal.hide();
                        document.getElementById('customerForm').reset();
                        showNotification(data.message, 'success');
                    } else {
                        showNotification(data.message, 'error');
                    }
                });
            } else {
                showNotification('Please fill all required fields', 'error');
            }
        });

        // Cart management
        function updateCartDisplay() {
            const cartTable = document.getElementById('cartTable');
            
            if (cart.length === 0) {
                cartTable.innerHTML = `
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            No items in cart. Scan QR codes or search for products.
                        </td>
                    </tr>
                `;
            } else {
                cartTable.innerHTML = cart.map((item, index) => `
                    <tr>
                        <td>
                            <div class="fw-bold">${item.name}</div>
                            <small class="text-muted">${item.code}</small>
                        </td>
                        <td class="text-center">Rs${item.price.toFixed(2)}</td>
                        <td class="text-center">
                            <div class="quantity-controls">
                                <button class="quantity-btn" onclick="updateQuantity(${index}, -1)">-</button>
                                <span class="quantity-display">${item.quantity}</span>
                                <button class="quantity-btn" onclick="updateQuantity(${index}, 1)">+</button>
                            </div>
                        </td>
                        <td class="text-end fw-bold">Rs${(item.price * item.quantity).toFixed(2)}</td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-danger" onclick="removeFromCart(${index})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                `).join('');
            }
            
            updatePaymentSummary();
        }

        function updateQuantity(index, change) {
            const item = cart[index];
            const newQuantity = item.quantity + change;
            
            if (newQuantity > 0 && newQuantity <= item.stock) {
                item.quantity = newQuantity;
                updateCartDisplay();
            } else if (newQuantity > item.stock) {
                showNotification('Insufficient stock available', 'error');
            }
        }

        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartDisplay();
            showNotification('Item removed from cart', 'info');
        }

        // Payment summary
        function updatePaymentSummary() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const discount = parseFloat(document.getElementById('discount').value) || 0;
            const total = Math.max(0, subtotal - discount);
            const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
            const balance = paidAmount - total;
            
            document.getElementById('subtotal').textContent = `Rs${subtotal.toFixed(2)}`;
            document.getElementById('total').textContent = `Rs${total.toFixed(2)}`;
            document.getElementById('balance').textContent = `Rs${Math.abs(balance).toFixed(2)}`;
            
            // Update payment status
            const statusElement = document.getElementById('paymentStatus');
            if (paidAmount >= total && total > 0) {
                statusElement.textContent = 'Fully Paid';
                statusElement.className = 'status-badge status-paid';
            } else {
                statusElement.textContent = 'Pending';
                statusElement.className = 'status-badge status-pending';
            }
            
            // Auto-update paid amount to total when total changes
            if (paidAmount === 0 || paidAmount === parseFloat(document.getElementById('paidAmount').dataset.previousTotal)) {
                document.getElementById('paidAmount').value = total.toFixed(2);
                document.getElementById('paidAmount').dataset.previousTotal = total.toFixed(2);
            }
        }

        document.getElementById('discount').addEventListener('input', updatePaymentSummary);
        document.getElementById('paidAmount').addEventListener('input', updatePaymentSummary);

        // Complete sale
        document.getElementById('completeSaleBtn').addEventListener('click', function() {
            if (cart.length === 0) {
                showNotification('Cart is empty', 'error');
                return;
            }
            
            const total = parseFloat(document.getElementById('total').textContent.replace('Rs', ''));
            const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
            
            if (paidAmount <= 0) {
                showNotification('Please enter a valid paid amount', 'error');
                return;
            }
            
            const customerId = selectedCustomer ? selectedCustomer.id : 0;
            
            fetch('billing.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=save_sale&cart=${encodeURIComponent(JSON.stringify(cart))}&customer_id=${customerId}&total_amount=${total}&paid_amount=${paidAmount}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentSale = data.sale;
                    generateReceipt(data.sale_id, data.sale);
                    showNotification('Sale completed successfully', 'success');
                    
                    // Reset form
                    cart = [];
                    selectedCustomer = null;
                    document.getElementById('selectedCustomer').style.display = 'none';
                    document.getElementById('discount').value = 0;
                    updateCartDisplay();
                } else {
                    showNotification(data.message, 'error');
                }
            });
        });

        // Receipt generation
        function generateReceipt(saleId, saleData) {
            const receiptContent = document.getElementById('receiptContent');
            const items = cart.map(item => ({
                name: item.name,
                qty: item.quantity,
                price: item.price,
                total: item.price * item.quantity
            }));
            
            const receiptHTML = `
                <div style="text-align: center; margin-bottom: 20px;">
                    <h2 style="margin: 0; font-size: 18px;">MANZAR COMPUTER</h2>
                    <p style="margin: 5px 0; font-size: 12px;">POS Billing System</p>
                    <p style="margin: 5px 0; font-size: 10px;">Receipt #${saleId}</p>
                    <p style="margin: 5px 0; font-size: 10px;">${new Date().toLocaleString()}</p>
                </div>
                
                ${saleData.customer_name ? `
                <div style="margin-bottom: 15px; font-size: 11px;">
                    <p><strong>Customer:</strong> ${saleData.customer_name}</p>
                    <p><strong>Phone:</strong> ${saleData.customer_phone}</p>
                </div>
                ` : ''}
                
                <div style="margin-bottom: 15px;">
                    <table style="width: 100%; font-size: 11px; border-collapse: collapse;">
                        <thead>
                            <tr style="border-bottom: 1px dashed #000;">
                                <th style="text-align: left; padding: 2px;">Item</th>
                                <th style="text-align: center; padding: 2px;">Qty</th>
                                <th style="text-align: right; padding: 2px;">Price</th>
                                <th style="text-align: right; padding: 2px;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${items.map(item => `
                                <tr style="border-bottom: 1px dotted #ccc;">
                                    <td style="padding: 2px;">${item.name}</td>
                                    <td style="text-align: center; padding: 2px;">${item.qty}</td>
                                    <td style="text-align: right; padding: 2px;">Rs${item.price.toFixed(2)}</td>
                                    <td style="text-align: right; padding: 2px;">Rs${item.total.toFixed(2)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
                
                <div style="border-top: 1px dashed #000; padding-top: 10px; font-size: 12px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span>Subtotal:</span>
                        <span>Rs${saleData.total_amount}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span>Paid:</span>
                        <span>Rs${saleData.paid_amount}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 14px;">
                        <span>Balance:</span>
                        <span>Rs${(saleData.paid_amount - saleData.total_amount).toFixed(2)}</span>
                    </div>
                    <div style="text-align: center; margin-top: 10px; padding: 5px; background: ${saleData.payment_status === 'Paid' ? '#28a745' : '#dc3545'}; color: white; font-weight: bold;">
                        ${saleData.payment_status}
                    </div>
                </div>
                
                <div style="text-align: center; margin-top: 20px; font-size: 10px;">
                    <p>Thank you for your purchase!</p>
                    <p>Visit Again</p>
                </div>
            `;
            
            receiptContent.innerHTML = receiptHTML;
            document.getElementById('receiptModal').style.display = 'block';
        }

        function closeReceipt() {
            document.getElementById('receiptModal').style.display = 'none';
        }

        function shareWhatsApp() {
            if (!currentSale) return;
            
            const items = cart.map(item => 
                `${item.name} x${item.quantity} = Rs${(item.price * item.quantity).toFixed(2)}`
            ).join('\n');
            
            const message = `*MANZAR COMPUTER - BILLING RECEIPT*\n` +
                `Invoice #${currentSale.id}\n` +
                `Date: ${new Date().toLocaleString()}\n\n` +
                `${currentSale.customer_name ? `Customer: ${currentSale.customer_name}\nPhone: ${currentSale.customer_phone}\n\n` : ''}` +
                `*Items:*\n${items}\n\n` +
                `*Total:* Rs${currentSale.total_amount}\n` +
                `*Paid:* Rs${currentSale.paid_amount}\n` +
                `*Balance:* Rs${(currentSale.paid_amount - currentSale.total_amount).toFixed(2)}\n` +
                `*Status:* ${currentSale.payment_status}\n\n` +
                `Thank you for your purchase!`;
            
            const phoneNumber = currentSale.customer_phone || '';
            const whatsappUrl = `https://wa.me/${phoneNumber}?text=${encodeURIComponent(message)}`;
            window.open(whatsappUrl, '_blank');
        }

        // Notification system
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} position-fixed top-0 end-0 m-3`;
            notification.style.zIndex = '9999';
            notification.style.minWidth = '300px';
            notification.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <span>${message}</span>
                    <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
                </div>
            `;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 3000);
        }

        // Initialize
        updatePaymentSummary();
    </script>
</body>
</html>
