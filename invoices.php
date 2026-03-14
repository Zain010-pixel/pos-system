<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'models/Invoice.php';
require_once 'models/Customer.php';
require_once 'includes/functions.php';

$invoiceModel = new Invoice();
$customerModel = new Customer();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'delete':
            $id = intval($_POST['id']);
            $result = $invoiceModel->delete($id);
            
            if ($result['success']) {
                logActivity('Invoice Deleted', "Invoice ID: $id");
                $_SESSION['success'] = 'Invoice deleted successfully';
            } else {
                $_SESSION['error'] = $result['message'];
            }
            redirect('invoices.php');
            break;
            
        case 'update_payment':
            $id = intval($_POST['id']);
            $paidAmount = floatval($_POST['paid_amount']);
            
            if ($id > 0 && $paidAmount >= 0) {
                $result = $invoiceModel->updatePayment($id, $paidAmount);
                
                if ($result['success']) {
                    logActivity('Payment Updated', "Invoice ID: $id, New Paid Amount: $paidAmount");
                    echo json_encode(['success' => true, 'message' => 'Payment updated successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => $result['message']]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid invoice ID or payment amount']);
            }
            exit;
            
        case 'update_invoice':
            $id = intval($_POST['id']);
            $returnData = json_decode($_POST['return_data'] ?? '[]', true);
            $returnReason = $_POST['return_reason'] ?? '';
            
            if ($id > 0 && !empty($returnData)) {
                $result = $invoiceModel->updateInvoiceReturns($id, $returnData, $returnReason);
                
                if ($result['success']) {
                    logActivity('Invoice Updated', "Invoice ID: $id, Returns processed");
                    echo json_encode(['success' => true, 'message' => 'Invoice updated successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => $result['message']]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid invoice ID or return data']);
            }
            exit;
    }
}

// Handle GET requests for various actions
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    $id = intval($_GET['id'] ?? 0);
    
    // Handle CSV export
    if (isset($_GET['export']) && $_GET['export'] === 'csv') {
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        $search = $_GET['search'] ?? '';
        
        $result = $invoiceModel->getAll(1, 10000, $search, $dateFrom, $dateTo, 'all', 'date_desc');
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="invoices_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // CSV headers
        fputcsv($output, [
            'Invoice ID', 
            'Invoice Number', 
            'Customer Name', 
            'Customer Phone', 
            'Date', 
            'Items Count', 
            'Total Amount', 
            'Paid Amount', 
            'Balance'
        ]);
        
        // CSV data
        foreach ($result['invoices'] as $invoice) {
            fputcsv($output, [
                $invoice['id'],
                'INV-' . str_pad($invoice['id'], 6, '0', STR_PAD_LEFT),
                $invoice['customer_name'] ?? 'Walk-in',
                $invoice['customer_phone'] ?? 'N/A',
                date('M d, Y H:i A', strtotime($invoice['created_at'])),
                $invoice['item_count'] ?? 0,
                $invoice['total_amount'],
                $invoice['paid_amount'],
                ($invoice['paid_amount'] - $invoice['total_amount'])
            ]);
        }
        
        fclose($output);
        exit;
    }
    
    if ($action) {
    
    switch ($action) {
        case 'get_invoice_data':
            header('Content-Type: application/json');
            $invoiceData = $invoiceModel->getById($id);
            if ($invoiceData) {
                echo json_encode([
                    'success' => true,
                    'invoice' => $invoiceData,
                    'items' => $invoiceData['items'] ?? []
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invoice not found']);
            }
            exit;
            
        case 'view':
            // Show invoice details page
            error_log("VIEW ACTION - ID parameter: $id");
            
            if (empty($id) || !is_numeric($id)) {
                error_log("VIEW ACTION - Invalid ID provided");
                $_SESSION['error'] = 'Invalid invoice ID';
                redirect('invoices.php');
                exit;
            }
            
            $invoiceData = $invoiceModel->getById($id);
            
            // Debug: Log what we received
            error_log("VIEW ACTION - Invoice data received: " . json_encode($invoiceData));
            
            if ($invoiceData) {
                // Create a simple invoice view
                echo '
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Invoice #' . $id . '</title>
                    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .invoice-header { text-align: center; margin-bottom: 30px; }
                        .invoice-details { margin-bottom: 20px; }
                        .invoice-items { width: 100%; border-collapse: collapse; }
                        .invoice-items th, .invoice-items td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        .invoice-items th { background-color: #f2f2f2; }
                        .total-section { margin-top: 20px; text-align: right; }
                        @media print { body { margin: 0; }
                            .no-print { display: none !important; }
                        }
                    </style>
                </head>
                <body>
                    <div class="invoice-header">
                        <h1>MANZAR COMPUTER</h1>
                        <h2>Invoice #' . $id . '</h2>
                        <p>Date: ' . date('M d, Y', strtotime($invoiceData['created_at'])) . '</p>
                    </div>
                    
                    <div class="invoice-details">
                        <p><strong>Customer:</strong> ' . htmlspecialchars($invoiceData['customer_name'] ?? 'Walk-in') . '</p>
                        <p><strong>Phone:</strong> ' . htmlspecialchars($invoiceData['customer_phone'] ?? 'N/A') . '</p>
                    </div>
                    
                    <table class="invoice-items">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>';
                        
                $runningTotal = 0;
                foreach ($invoiceData['items'] as $item) {
                    $itemPrice = $item['unit_price'] ?? $item['price'] ?? 0;
                    $itemTotal = $itemPrice * $item['quantity'];
                    $runningTotal += $itemTotal;
                    echo '
                            <tr>
                                <td>' . htmlspecialchars($item['product_name'] ?? 'Unknown Product') . '</td>
                                <td>' . $item['quantity'] . '</td>
                                <td>Rs' . number_format($itemPrice, 2) . '</td>
                                <td>Rs' . number_format($itemTotal, 2) . '</td>
                            </tr>';
                }
                
                echo '
                        </tbody>
                    </table>
                    
                    <div class="total-section">
                        <p><strong>Subtotal: Rs' . number_format($runningTotal, 2) . '</strong></p>
                        <p><strong>Paid Amount: Rs' . number_format($runningTotal, 2) . '</strong></p>
                        <p><strong>Balance: Rs' . number_format($runningTotal - $runningTotal, 2) . '</strong></p>
                        <p><strong>Payment Status: Paid</strong></p>
                    </div>
                    
                    <div class="no-print" style="text-align: center; margin-top: 30px;">
                        <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">Print Invoice</button>
                        <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">Close</button>
                    </div>
                    
                    </script>
                </body>
                </html>';
            } else {
                $_SESSION['error'] = 'Invoice not found';
                redirect('invoices.php');
            }
            exit;
            
        case 'download':
            // Generate PDF download (for now, create a downloadable HTML file)
            $invoiceData = $invoiceModel->getById($id);
            if ($invoiceData) {
                // Create HTML content for download
                $htmlContent = '
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Invoice #' . $id . '</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .invoice-header { text-align: center; margin-bottom: 30px; }
                        .invoice-details { margin-bottom: 20px; }
                        .invoice-items { width: 100%; border-collapse: collapse; }
                        .invoice-items th, .invoice-items td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        .invoice-items th { background-color: #f2f2f2; }
                        .total-section { margin-top: 20px; text-align: right; }
                    </style>
                </head>
                <body>
                    <div class="invoice-header">
                        <h1>MANZAR COMPUTER</h1>
                        <h2>Invoice #' . $id . '</h2>
                        <p>Date: ' . date('M d, Y', strtotime($invoiceData['created_at'])) . '</p>
                    </div>
                    
                    <div class="invoice-details">
                        <p><strong>Customer:</strong> ' . htmlspecialchars($invoiceData['customer_name'] ?? 'Walk-in') . '</p>
                        <p><strong>Phone:</strong> ' . htmlspecialchars($invoiceData['customer_phone'] ?? 'N/A') . '</p>
                    </div>
                    
                    <table class="invoice-items">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>';
                        
                foreach ($invoiceData['items'] as $item) {
                    $itemTotal = $item['unit_price'] * $item['quantity'];
                    $htmlContent .= '
                            <tr>
                                <td>' . htmlspecialchars($item['product_name']) . '</td>
                                <td>' . $item['quantity'] . '</td>
                                <td>Rs' . number_format($item['unit_price'], 2) . '</td>
                                <td>Rs' . number_format($itemTotal, 2) . '</td>
                            </tr>';
                }
                
                $htmlContent .= '
                        </tbody>
                    </table>
                    
                    <div class="total-section">
                        <p><strong>Subtotal: Rs' . number_format($invoiceData['total_amount'], 2) . '</strong></p>
                        <p><strong>Paid Amount: Rs' . number_format($invoiceData['paid_amount'], 2) . '</strong></p>
                        <p><strong>Balance: Rs' . number_format($invoiceData['paid_amount'] - $invoiceData['total_amount'], 2) . '</strong></p>
                        <p><strong>Payment Status: ' . (($invoiceData['paid_amount'] >= $invoiceData['total_amount']) ? 'Paid' : 'Pending') . '</strong></p>
                    </div>
                </body>
                </html>';
                
                // Set headers for download
                header('Content-Type: text/html');
                header('Content-Disposition: attachment; filename="invoice_' . $id . '.html"');
                header('Content-Length: ' . strlen($htmlContent));
                echo $htmlContent;
            } else {
                $_SESSION['error'] = 'Invoice not found';
                redirect('invoices.php');
            }
            exit;
    }
    }
}

$page = $_GET['page'] ?? 1;
$search = $_GET['search'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? 'all';
$sortBy = $_GET['sort'] ?? 'date_desc';

// Debug: Log the received parameters
error_log("Invoice Filter Params - Page: $page, Search: $search, DateFrom: $dateFrom, DateTo: $dateTo, Status: $status, Sort: $sortBy");

$result = $invoiceModel->getAll($page, 10, $search, $dateFrom, $dateTo, $status, $sortBy);

// Get overall stats for the summary cards
$allTimeStats = $invoiceModel->getStats('year'); // Get all-time stats
$todayStats = $invoiceModel->getStats('today'); // Get today's stats

// Debug: Log the result
error_log("Invoice Result - Total: " . $result['total'] . ", Invoices count: " . count($result['invoices']));

$title = 'Invoices';
$pageTitle = 'Invoice Management';
ob_start();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Invoice Management</h1>
    <p class="text-gray-600 mt-1">View and manage sales invoices with detailed analytics</p>
</div>

<!-- Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium">Total Invoices</p>
                    <p class="text-2xl font-bold text-white"><?php echo $result['total'] ?? 0; ?></p>
                </div>
                <i class="fas fa-file-invoice text-3xl text-blue-200"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium">Total Revenue</p>
                    <p class="text-2xl font-bold text-white"><?php echo formatCurrency($allTimeStats['total_revenue'] ?? 0); ?></p>
                </div>
                <i class="fas fa-coins text-3xl text-green-200"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="bg-gradient-to-r from-purple-600 to-indigo-600 px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm font-medium">Total Profit</p>
                    <p class="text-2xl font-bold text-white"><?php echo formatCurrency($allTimeStats['total_profit'] ?? 0); ?></p>
                </div>
                <i class="fas fa-chart-line text-3xl text-purple-200"></i>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="bg-gradient-to-r from-orange-600 to-red-600 px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-orange-100 text-sm font-medium">Today's Sales</p>
                    <p class="text-2xl font-bold text-white"><?php echo formatCurrency($todayStats['total_sales'] ?? 0); ?></p>
                </div>
                <i class="fas fa-calendar-day text-3xl text-orange-200"></i>
            </div>
        </div>
    </div>
</div>

<!-- Action Buttons -->
<div class="flex flex-wrap gap-3 mb-6">
    <button onclick="showDateFilterModal()" class="px-4 py-2 bg-gradient-to-r from-green-600 to-emerald-600 text-white rounded-lg hover:from-green-700 hover:to-emerald-700 transition flex items-center font-medium shadow-md">
        <i class="fas fa-calendar mr-2"></i>
        Date Filter
    </button>
    <button onclick="exportInvoices()" class="px-4 py-2 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg hover:from-indigo-700 hover:to-purple-700 transition flex items-center font-medium shadow-md">
        <i class="fas fa-download mr-2"></i>
        Export CSV
    </button>
    <a href="sale_clean_new.php" class="px-4 py-2 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-lg hover:from-blue-700 hover:to-blue-800 transition flex items-center font-medium shadow-md">
        <i class="fas fa-plus mr-2"></i>
        New Sale
    </a>
</div>

<!-- Search and Filter -->
<div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
    <div class="bg-gradient-to-r from-gray-700 to-gray-800 px-6 py-4">
        <h2 class="text-xl font-semibold text-white flex items-center">
            <i class="fas fa-filter mr-3"></i>Search & Filter
        </h2>
    </div>
    
    <div class="p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="lg:col-span-2">
                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                    <i class="fas fa-search mr-2 text-gray-400"></i>Search Invoices
                </label>
                <div class="relative">
                    <input type="text" name="search" placeholder="Search by invoice number, customer..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full pl-12 pr-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-gray-500 focus:border-gray-500 bg-gray-50 transition-all duration-200">
                    <i class="fas fa-search absolute left-4 top-4 text-gray-400"></i>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                    <i class="fas fa-calendar-alt mr-2 text-gray-400"></i>From Date
                </label>
                <input type="date" name="date_from" placeholder="From" 
                       value="<?php echo htmlspecialchars($dateFrom); ?>"
                       class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-gray-500 focus:border-gray-500 bg-gray-50 transition-all duration-200">
            </div>
            
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                    <i class="fas fa-calendar-check mr-2 text-gray-400"></i>To Date
                </label>
                <input type="date" name="date_to" placeholder="To" 
                       value="<?php echo htmlspecialchars($dateTo); ?>"
                       class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-gray-500 focus:border-gray-500 bg-gray-50 transition-all duration-200">
            </div>
            
            <div class="lg:col-span-4 flex items-center space-x-3 pt-2">
                <button type="submit" class="px-6 py-3 bg-gradient-to-r from-gray-700 to-gray-800 text-white rounded-lg hover:from-gray-800 hover:to-gray-900 transition flex items-center font-medium shadow-md">
                    <i class="fas fa-search mr-2"></i>Filter Results
                </button>
                
                <?php if (!empty($search) || !empty($dateFrom) || !empty($dateTo)): ?>
                    <a href="invoices.php" class="px-6 py-3 bg-gradient-to-r from-red-600 to-orange-600 text-white rounded-lg hover:from-red-700 hover:to-orange-700 transition flex items-center font-medium shadow-md">
                        <i class="fas fa-times mr-2"></i>Clear Filters
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Status Filter Buttons -->
<div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
    <div class="bg-gradient-to-r from-purple-600 to-pink-600 px-6 py-4">
        <h2 class="text-xl font-semibold text-white flex items-center">
            <i class="fas fa-filter-circle mr-3"></i>Payment Status Filter
        </h2>
    </div>
    
    <div class="p-6">
        <div class="flex flex-wrap gap-3">
            <a href="invoices.php?status=all<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($dateFrom) ? '&date_from=' . urlencode($dateFrom) : ''; ?><?php echo !empty($dateTo) ? '&date_to=' . urlencode($dateTo) : ''; ?><?php echo !empty($sortBy) ? '&sort=' . urlencode($sortBy) : ''; ?>" 
               class="px-6 py-3 rounded-lg font-medium transition-all duration-200 flex items-center <?php echo $status === 'all' ? 'bg-gradient-to-r from-blue-600 to-blue-700 text-white shadow-lg' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 border border-gray-300'; ?>">
                <i class="fas fa-list mr-2"></i>All Invoices
                <?php if ($status === 'all'): ?>
                    <span class="ml-2 bg-white bg-opacity-20 px-2 py-1 rounded-full text-xs">Active</span>
                <?php endif; ?>
            </a>
            
            <a href="invoices.php?status=paid<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($dateFrom) ? '&date_from=' . urlencode($dateFrom) : ''; ?><?php echo !empty($dateTo) ? '&date_to=' . urlencode($dateTo) : ''; ?><?php echo !empty($sortBy) ? '&sort=' . urlencode($sortBy) : ''; ?>" 
               class="px-6 py-3 rounded-lg font-medium transition-all duration-200 flex items-center <?php echo $status === 'paid' ? 'bg-gradient-to-r from-green-600 to-emerald-700 text-white shadow-lg' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 border border-gray-300'; ?>">
                <i class="fas fa-check-circle mr-2"></i>Paid Invoices
                <?php if ($status === 'paid'): ?>
                    <span class="ml-2 bg-white bg-opacity-20 px-2 py-1 rounded-full text-xs">Active</span>
                <?php endif; ?>
            </a>
            
            <a href="invoices.php?status=pending<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($dateFrom) ? '&date_from=' . urlencode($dateFrom) : ''; ?><?php echo !empty($dateTo) ? '&date_to=' . urlencode($dateTo) : ''; ?><?php echo !empty($sortBy) ? '&sort=' . urlencode($sortBy) : ''; ?>" 
               class="px-6 py-3 rounded-lg font-medium transition-all duration-200 flex items-center <?php echo $status === 'pending' ? 'bg-gradient-to-r from-orange-600 to-red-600 text-white shadow-lg' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 border border-gray-300'; ?>">
                <i class="fas fa-clock mr-2"></i>Pending Invoices
                <?php if ($status === 'pending'): ?>
                    <span class="ml-2 bg-white bg-opacity-20 px-2 py-1 rounded-full text-xs">Active</span>
                <?php endif; ?>
            </a>
        </div>
        
        <div class="mt-4 text-sm text-gray-600">
            <i class="fas fa-info-circle mr-2"></i>
            <strong>Filter Status:</strong> 
            <?php 
            switch($status) {
                case 'paid':
                    echo 'Showing fully paid invoices (paid amount ≥ total amount)';
                    break;
                case 'pending':
                    echo 'Showing pending invoices (paid amount < total amount)';
                    break;
                default:
                    echo 'Showing all invoices regardless of payment status';
                    break;
            }
            ?>
        </div>
    </div>
</div>

<!-- Invoices Table -->
<div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
    <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4">
        <h2 class="text-xl font-semibold text-white flex items-center justify-between">
            <span><i class="fas fa-list mr-3"></i>Invoice Records</span>
            <span class="text-sm font-normal text-indigo-100">
                Showing <?php echo count($result['invoices']); ?> of <?php echo $result['total'] ?? 0; ?> invoices
            </span>
        </h2>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Invoice #</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Customer</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Date & Time</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Items</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Total</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Paid Amount</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Payment Status</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($result['invoices'])): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-16 text-center text-gray-500">
                            <i class="fas fa-file-invoice text-6xl mb-4 text-gray-300"></i>
                            <p class="text-lg font-medium">No invoices found</p>
                            <p class="text-sm text-gray-400 mt-2">Try adjusting your search or filter criteria</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($result['invoices'] as $invoice): ?>
                        <tr class="hover:bg-gradient-to-r hover:from-blue-50 hover:to-indigo-50 transition-all duration-200 border-b border-gray-100">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-indigo-500 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-receipt text-white text-xs"></i>
                                    </div>
                                    <div>
                                        <div class="text-sm font-bold text-gray-900">INV-<?php echo str_pad($invoice['id'], 6, '0', STR_PAD_LEFT); ?></div>
                                        <div class="text-xs text-gray-500">ID: #<?php echo $invoice['id']; ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-gradient-to-r from-emerald-500 to-teal-500 rounded-full flex items-center justify-center mr-3">
                                        <i class="fas fa-user text-white text-xs"></i>
                                    </div>
                                    <div>
                                        <div class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($invoice['customer_name'] ?? 'Walk-in'); ?></div>
                                        <div class="text-xs text-gray-500"><?php echo htmlspecialchars($invoice['customer_phone'] ?? 'No phone'); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900 font-medium"><?php echo formatDate($invoice['created_at'], 'M d, Y'); ?></div>
                                <div class="text-xs text-gray-500"><?php echo formatDate($invoice['created_at'], 'H:i A'); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <span class="w-8 h-8 bg-gradient-to-r from-purple-500 to-pink-500 rounded-lg flex items-center justify-center mr-2">
                                        <span class="text-white text-xs font-bold"><?php echo $invoice['item_count'] ?? 0; ?></span>
                                    </span>
                                    <div>
                                        <span class="text-sm text-gray-600">items</span>
                                        <?php if ($invoice['item_count'] > 0): ?>
                                            <div class="text-xs text-gray-500">
                                                <?php 
                                                // Get first few items for preview using the Invoice object
                                                $itemStmt = $invoiceModel->getConnection()->prepare("
                                                    SELECT p.name, si.quantity 
                                                    FROM sale_items si 
                                                    JOIN products p ON si.product_id = p.id 
                                                    WHERE si.sale_id = ? 
                                                    LIMIT 2
                                                ");
                                                $itemStmt->execute([$invoice['id']]);
                                                $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
                                                $itemNames = array_map(function($item) {
                                                    return $item['name'] . ' x' . $item['quantity'];
                                                }, $items);
                                                echo implode(', ', $itemNames);
                                                if ($invoice['item_count'] > 2) {
                                                    echo ' +' . ($invoice['item_count'] - 2) . ' more';
                                                }
                                                ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-lg font-bold text-green-600"><?php echo formatCurrency($invoice['total_amount']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-lg font-bold text-blue-600"><?php echo formatCurrency($invoice['paid_amount']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php 
                                $isPaid = $invoice['paid_amount'] >= $invoice['total_amount'];
                                if ($isPaid): ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Paid
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                        <i class="fas fa-clock mr-1"></i>
                                        Pending
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex items-center justify-center space-x-2">
                                    <button onclick="viewInvoice(<?php echo $invoice['id']; ?>)" 
                                            class="p-2 bg-blue-100 text-blue-600 rounded-lg hover:bg-blue-200 transition-colors" title="View Invoice">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="printInvoice(<?php echo $invoice['id']; ?>)" 
                                            class="p-2 bg-gray-100 text-gray-600 rounded-lg hover:bg-gray-200 transition-colors" title="Print Invoice">
                                        <i class="fas fa-print"></i>
                                    </button>
                                    <button onclick="sendInvoiceWhatsApp(<?php echo $invoice['id']; ?>)" 
                                            class="p-2 bg-green-100 text-green-600 rounded-lg hover:bg-green-200 transition-colors" title="Share via WhatsApp">
                                        <i class="fas fa-whatsapp"></i>
                                    </button>
                                    <button onclick="downloadInvoice(<?php echo $invoice['id']; ?>)" 
                                            class="p-2 bg-purple-100 text-purple-600 rounded-lg hover:bg-purple-200 transition-colors" title="Download PDF">
                                        <i class="fas fa-download"></i>
                                    </button>
                                    <button onclick="editInvoice(<?php echo $invoice['id']; ?>)" 
                                            class="p-2 bg-yellow-100 text-yellow-600 rounded-lg hover:bg-yellow-200 transition-colors" title="Edit Invoice (Returns)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php 
                                    $isPaid = $invoice['paid_amount'] >= $invoice['total_amount'];
                                    if (!$isPaid): ?>
                                    <button onclick="editPayment(<?php echo $invoice['id']; ?>, <?php echo $invoice['total_amount']; ?>, <?php echo $invoice['paid_amount']; ?>)" 
                                            class="p-2 bg-orange-100 text-orange-600 rounded-lg hover:bg-orange-200 transition-colors" title="Edit Payment">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button onclick="deleteInvoice(<?php echo $invoice['id']; ?>, 'INV-<?php echo str_pad($invoice['id'], 6, '0', STR_PAD_LEFT); ?>')" 
                                            class="p-2 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition-colors" title="Delete Invoice">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($result['total_pages'] > 1): ?>
        <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
            <div class="flex-1 flex justify-between sm:hidden">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>" 
                       class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Previous
                    </a>
                <?php endif; ?>
                <?php if ($page < $result['total_pages']): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>" 
                       class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Next
                    </a>
                <?php endif; ?>
            </div>
            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm text-gray-700">
                        Showing <span class="font-medium"><?php echo (($page - 1) * 10) + 1; ?></span> to 
                        <span class="font-medium"><?php echo min($page * 10, $result['total']); ?></span> of 
                        <span class="font-medium"><?php echo $result['total']; ?></span> results
                    </p>
                </div>
                <div>
                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>" 
                               class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($result['total_pages'], $page + 2); $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>" 
                               class="relative inline-flex items-center px-4 py-2 border text-sm font-medium <?php echo $i == $page ? 'z-10 bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $result['total_pages']): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>" 
                               class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Test Button for Debugging -->

<script>
// Invoice Action Functions
function formatCurrency(amount) {
    return 'Rs' + parseFloat(amount).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

// Print and WhatsApp functions (same as sale_clean_new.php)
function printInvoice(invoiceId) {
    // Fetch invoice data first
    fetch('invoices.php?action=get_invoice_data&id=' + invoiceId)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store current bill data globally for printBill function
            window.currentBillData = {
                invoiceNo: 'INV' + str_pad(data.invoice.id, 6, '0', '0'),
                saleId: data.invoice.id,
                total: parseFloat(data.invoice.total_amount),
                discount: 0, // No discount in existing invoices
                paid: parseFloat(data.invoice.paid_amount),
                balance: parseFloat(data.invoice.paid_amount) - parseFloat(data.invoice.total_amount),
                items: data.items.map(item => ({
                    name: item.product_name,
                    code: item.product_code || 'N/A',
                    unit_price: parseFloat(item.unit_price || item.price),
                    quantity: parseInt(item.quantity)
                }))
            };
            
            window.selectedCustomer = {
                name: data.invoice.customer_name || 'Walk-in Customer',
                phone: data.invoice.customer_phone || null
            };
            
            printBill(); // Directly call printBill
        } else {
            alert('Error loading invoice data: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error loading invoice data');
    });
}

function sendInvoiceWhatsApp(invoiceId) {
    // Fetch invoice data first
    fetch('invoices.php?action=get_invoice_data&id=' + invoiceId)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store data globally for WhatsApp functions
            window.currentBillData = {
                invoiceNo: 'INV' + str_pad(data.invoice.id, 6, '0', '0'),
                saleId: data.invoice.id,
                total: parseFloat(data.invoice.total_amount),
                discount: 0, // No discount in existing invoices
                paid: parseFloat(data.invoice.paid_amount),
                balance: parseFloat(data.invoice.paid_amount) - parseFloat(data.invoice.total_amount),
                items: data.items.map(item => ({
                    name: item.product_name,
                    code: item.product_code || 'N/A',
                    unit_price: parseFloat(item.unit_price || item.price),
                    quantity: parseInt(item.quantity)
                }))
            };
            
            // Set selected customer for WhatsApp
            window.selectedCustomer = {
                name: data.invoice.customer_name || 'Walk-in Customer',
                phone: data.invoice.customer_phone || null
            };
            
            // Directly share bill image
            shareBillImage();
        } else {
            alert('Error loading invoice data: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error loading invoice data');
    });
}

function showBillPreview(invoice, items) {
    // Create bill preview modal similar to sale_clean_new.php
    const total = parseFloat(invoice.total_amount);
    const paid = parseFloat(invoice.paid_amount);
    const balance = paid - total;
    
    // Store current bill data globally
    window.currentBillData = {
        invoiceNo: 'INV' + str_pad(invoice.id, 6, '0', '0'),
        saleId: invoice.id,
        total: total,
        discount: 0,
        paid: paid,
        balance: balance,
        items: items.map(item => ({
            name: item.product_name,
            code: item.product_code || 'N/A',
            unit_price: parseFloat(item.unit_price || item.price),
            quantity: parseInt(item.quantity)
        }))
    };
    
    window.selectedCustomer = {
        name: invoice.customer_name || 'Walk-in Customer',
        phone: invoice.customer_phone || null
    };
    
    // Create bill preview HTML
    const billHTML = createBillHTML();
    
    // Create modal
    const modalHtml = `
        <div id="billPreviewModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center mb-4 p-6 border-b">
                    <h3 class="text-xl font-bold text-gray-800">🧾 Bill Preview</h3>
                    <button onclick="closeBillPreview()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <div id="billPreviewContent" class="overflow-y-auto max-h-[75vh] p-6">
                    ${billHTML}
                </div>
                <div class="flex justify-center space-x-4 p-6 border-t">
                    <button onclick="shareBillImage()" class="px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded-lg font-medium flex items-center text-sm">
                        <i class="fab fa-whatsapp mr-2"></i>Share via WhatsApp
                    </button>
                    <button onclick="downloadBillImage()" class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg font-medium flex items-center text-sm">
                        <i class="fas fa-download mr-2"></i>Download Image
                    </button>
                    <button onclick="printBill()" class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white rounded-lg font-medium flex items-center text-sm">
                        <i class="fas fa-print mr-2"></i>Print
                    </button>
                    <button onclick="closeBillPreview()" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg font-medium flex items-center text-sm">
                        <i class="fas fa-times mr-2"></i>Close
                    </button>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if present
    const existingModal = document.getElementById('billPreviewModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHtml);
}

function createBillHTML() {
    const data = window.currentBillData;
    const customer = window.selectedCustomer;
    
    let billHTML = `
        <div id="billContent" style="font-family: Arial, sans-serif; padding: 20px; max-width: 600px; margin: 0 auto; background: white; border: 2px solid #000; border-radius: 8px;">
            <div style="text-align: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #000;">
                <div style="margin-bottom: 10px;">
                    <img src="logo-01.png" alt="Manzar Computer Logo" style="max-width: 100px; height: auto; display: block; margin: 0 auto;">
                </div>
                <div style="font-size: 24px; font-weight: bold; margin: 8px 0; color: #000;">MANZAR COMPUTER</div>
                <div style="font-size: 14px; color: #666; margin-bottom: 10px;">OFFICIAL INVOICE</div>
                <div style="background: #000; color: white; padding: 8px 20px; border-radius: 4px; display: inline-block; margin: 8px 0;">
                    <h3 style="margin: 0; font-size: 18px; font-weight: bold;">#${data.invoiceNo}</h3>
                </div>
                <div style="margin-top: 10px; font-size: 12px; color: #666;">
                    <div><strong>Sale ID:</strong> #${data.saleId}</div>
                    <div><strong>Date:</strong> ${new Date().toLocaleDateString()}</div>
                </div>
                <div style="margin-top: 10px; padding: 10px; background: #f9f9f9; border-radius: 4px; text-align: left; width: 100%; border: 1px solid #ddd;">
                    <div style="font-size: 12px; color: #666; margin-bottom: 4px;"><strong>BILL TO:</strong></div>
                    <div style="font-size: 14px; font-weight: bold; color: #000;">${customer.name}</div>
                    ${customer.phone ? `<div style="font-size: 11px; color: #666;">📞 ${customer.phone}</div>` : ''}
                </div>
            </div>
            <table style="width: 100%; border-collapse: collapse; margin: 15px 0; border: 2px solid #000;">
                <thead>
                    <tr style="background: #000; color: white;">
                        <th style="padding: 10px; text-align: center; font-weight: bold; border: 1px solid #000;">#</th>
                        <th style="padding: 10px; text-align: left; font-weight: bold; border: 1px solid #000;">PRODUCT</th>
                        <th style="padding: 10px; text-align: right; font-weight: bold; border: 1px solid #000;">PRICE</th>
                        <th style="padding: 10px; text-align: center; font-weight: bold; border: 1px solid #000;">QTY</th>
                        <th style="padding: 10px; text-align: right; font-weight: bold; border: 1px solid #000;">TOTAL</th>
                    </tr>
                </thead>
                <tbody>`;
    
    // Add items
    data.items.forEach((item, index) => {
        billHTML += `
                    <tr style="${index % 2 === 0 ? 'background: #f9f9f9;' : 'background: white;'}">
                        <td style="padding: 8px; text-align: center; border: 1px solid #000; font-weight: bold;">${index + 1}</td>
                        <td style="padding: 8px; border: 1px solid #000;">
                            <div style="font-weight: bold; margin-bottom: 3px;">${item.name}</div>
                            <div style="font-size: 10px; color: #666;">Code: ${item.code}</div>
                        </td>
                        <td style="padding: 8px; text-align: right; border: 1px solid #000;">Rs.${item.unit_price.toFixed(2)}</td>
                        <td style="padding: 8px; text-align: center; border: 1px solid #000; font-weight: bold;">${item.quantity}</td>
                        <td style="padding: 8px; text-align: right; border: 1px solid #000; font-weight: bold;">Rs.${(item.unit_price * item.quantity).toFixed(2)}</td>
                    </tr>`;
    });
    
    billHTML += `
                </tbody>
            </table>
            <div style="margin: 15px 0; padding: 15px; background: #f9f9f9; border: 2px solid #000; border-radius: 5px;">
                <div style="font-size: 16px; font-weight: bold; text-align: center; margin-bottom: 15px; color: #000;">PAYMENT SUMMARY</div>
                <div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0; border-bottom: 1px solid #000;">
                    <div style="font-size: 14px; color: #000; font-weight: 600;">Subtotal</div>
                    <div style="font-size: 14px; font-weight: bold; color: #000;">Rs.${data.total.toFixed(2)}</div>
                </div>
                <div style="display: flex; justify-content: space-between; margin: 15px 0; padding: 10px 0; border-top: 2px solid #000; border-bottom: 2px solid #000;">
                    <div style="font-size: 16px; font-weight: bold; color: #000;">Net Amount</div>
                    <div style="font-size: 16px; font-weight: bold; color: #000;">Rs.${data.total.toFixed(2)}</div>
                </div>
                <div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0;">
                    <div style="font-size: 14px; color: #000; font-weight: 600;">Paid</div>
                    <div style="font-size: 14px; font-weight: bold; color: #000;">Rs.${data.paid.toFixed(2)}</div>
                </div>
                <div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0;">
                    <div style="font-size: 14px; color: #000; font-weight: 600;">Balance</div>
                    <div style="font-size: 14px; font-weight: bold; color: #000;">Rs.${data.balance.toFixed(2)}</div>
                </div>
                <div style="margin-top: 20px; padding: 15px; background: white; border: 2px solid #000; border-radius: 5px;">
                    <div style="font-size: 16px; font-weight: bold; text-align: center; margin-bottom: 10px; color: #000;">
                        ${data.balance >= 0 ? '✅ PAYMENT COMPLETED' : '⏳ PAYMENT PENDING'}
                    </div>
                    <div style="font-size: 14px; color: #000; margin-top: 5px;">
                        ${data.balance >= 0 ? 'Thank you for your payment!' : 'Remaining balance: Rs.' + Math.abs(data.balance).toFixed(2)}
                    </div>
                </div>
                <div style="margin-top: 20px; text-align: center; padding: 15px; background: white; border: 2px solid #000; border-radius: 5px;">
                    <div style="font-size: 16px; font-weight: bold; margin-bottom: 10px; color: #000;">THANK YOU FOR YOUR BUSINESS!</div>
                    <div style="font-size: 13px; margin-bottom: 8px; color: #000;">We appreciate your trust in Manzar Computer</div>
                    <div style="font-size: 12px; margin-bottom: 6px; color: #000;">📞 +92 311 5281027 | +92 333 5280228</div>
                    <div style="font-size: 11px; margin-top: 10px; padding-top: 10px; border-top: 1px solid #000; color: #000;">📍 City Trade Center Tehsil Chowk, Chakwal</div>
                    <div style="font-size: 11px; margin-top: 8px; color: #000;">Developed by: Devlyx Solution | +923345182049 / +923395129192</div>
                </div>
            </div>
        </div>`;
    
    return billHTML;
}

function closeBillPreview() {
    const modal = document.getElementById('billPreviewModal');
    if (modal) {
        modal.remove();
    }
}

function str_pad(str, pad_length, pad_string, pad_type) {
    str = str.toString();
    pad_string = pad_string.toString();
    
    if (pad_type === 'STR_PAD_LEFT') {
        while (str.length < pad_length) {
            str = pad_string + str;
        }
    } else {
        while (str.length < pad_length) {
            str += pad_string;
        }
    }
    
    return str;
}

// WhatsApp and Print functions (copied from sale_clean_new.php for consistency)
function shareBillImage() {
    if (!window.currentBillData) return;
    
    // Silent notification - no alert popup
    console.log('📸 Generating bill image...');
    
    // Create a simplified bill element for WhatsApp sharing
    const simplifiedBillHTML = createSimplifiedBillHTML();
    
    // Create a temporary container for the simplified bill
    const tempContainer = document.createElement('div');
    tempContainer.innerHTML = simplifiedBillHTML;
    tempContainer.style.position = 'absolute';
    tempContainer.style.left = '-9999px';
    tempContainer.style.top = '-9999px';
    document.body.appendChild(tempContainer);
    
    const billElement = tempContainer.querySelector('#billContent');
    if (!billElement) {
        console.error('❌ Bill content not found');
        document.body.removeChild(tempContainer);
        return;
    }
    
    html2canvas(billElement, {
        backgroundColor: '#ffffff',
        scale: 2,
        logging: false,
        useCORS: true
    }).then(function(canvas) {
        canvas.toBlob(function(blob) {
            const file = new File([blob], 'invoice_' + window.currentBillData.invoiceNo + '.png', { type: 'image/png' });
            
            // Clean up temporary container
            document.body.removeChild(tempContainer);
            
            // Try Web Share API first
            if (navigator.share && navigator.canShare && navigator.canShare({ files: [file] })) {
                navigator.share({
                    title: 'Invoice #' + window.currentBillData.invoiceNo,
                    text: 'Invoice from Manzar Computer',
                    files: [file]
                }).then(function() {
                    console.log('✅ Bill shared successfully!');
                }).catch(function(error) {
                    console.log('Share cancelled, trying WhatsApp...', error);
                    shareViaWhatsAppImage(file);
                });
            } else {
                shareViaWhatsAppImage(file);
            }
        });
    }).catch(function(error) {
        console.error('Error generating image:', error);
        console.log('❌ Failed to generate bill image');
        // Clean up temporary container
        if (tempContainer.parentNode) {
            document.body.removeChild(tempContainer);
        }
    });
}

function createSimplifiedBillHTML() {
    // Use stored bill data instead of cart to ensure values are available
    const total = window.currentBillData.total;
    const discount = window.currentBillData.discount;
    const paid = window.currentBillData.paid;
    const balance = window.currentBillData.balance;
    const items = window.currentBillData.items || []; // Use stored items
    
    let simplifiedHTML = 
        '<div id="billContent" style="font-family: Arial, sans-serif; padding: 15px; max-width: 500px; margin: 0 auto; background: white; border: 2px solid #000; border-radius: 8px; font-size: 14px;">' +
            '<div style="text-align: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #000; display: flex; flex-direction: column; align-items: center; background: white;">' +
                '<div style="margin-bottom: 10px;">' +
                    '<img src="logo-01.png" alt="Manzar Computer Logo" style="max-width: 80px; height: auto; display: block; margin: 0 auto;">' +
                '</div>' +
                '<div style="font-size: 18px; font-weight: bold; margin: 8px 0; color: #000;">MANZAR COMPUTER</div>' +
                '<div style="font-size: 12px; color: #000; margin-bottom: 10px;">OFFICIAL INVOICE</div>' +
                '<div style="background: #000; color: white; padding: 6px 15px; border-radius: 4px; display: inline-block; margin: 8px 0;">' +
                    '<h3 style="margin: 0; font-size: 16px; font-weight: bold;">#' + window.currentBillData.invoiceNo + '</h3>' +
                '</div>' +
                '<div style="margin-top: 10px; font-size: 11px; color: #000;">' +
                    '<div><strong>Sale ID:</strong> #' + window.currentBillData.saleId + '</div>' +
                    '<div><strong>Date:</strong> ' + new Date().toLocaleDateString() + '</div>' +
                '</div>' +
                '<div style="margin-top: 10px; padding: 10px; background: white; border-radius: 4px; text-align: left; width: 100%; border: 1px solid #000;">' +
                    '<div style="font-size: 12px; color: #000; margin-bottom: 4px;"><strong>BILL TO:</strong></div>' +
                    '<div style="font-size: 14px; font-weight: bold; color: #000;">' + (window.selectedCustomer ? window.selectedCustomer.name : 'Walk-in Customer') + '</div>' +
                    (window.selectedCustomer && window.selectedCustomer.phone ? '<div style="font-size: 11px; color: #000;">📞 ' + window.selectedCustomer.phone + '</div>' : '') +
                '</div>' +
            '</div>' +
            '<table style="width: 100%; border-collapse: collapse; margin: 15px 0; border: 2px solid #000; background: white; font-size: 12px;">' +
                '<thead>' +
                    '<tr style="background: #000; color: white;">' +
                        '<th style="padding: 8px; text-align: center; font-weight: bold; border: 1px solid #000; background: #000; color: white; font-size: 12px;">#</th>' +
                        '<th style="padding: 8px; text-align: left; font-weight: bold; border: 1px solid #000; background: #000; color: white; font-size: 12px;">PRODUCT</th>' +
                        '<th style="padding: 8px; text-align: right; font-weight: bold; border: 1px solid #000; background: #000; color: white; font-size: 12px;">PRICE</th>' +
                        '<th style="padding: 8px; text-align: center; font-weight: bold; border: 1px solid #000; background: #000; color: white; font-size: 12px;">QTY</th>' +
                        '<th style="padding: 8px; text-align: right; font-weight: bold; border: 1px solid #000; background: #000; color: white; font-size: 12px;">TOTAL</th>' +
                    '</tr>' +
                '</thead>' +
                '<tbody style="background: white;">';
    
    for (let i = 0; i < items.length; i++) {
        const item = items[i];
        simplifiedHTML += 
            '<tr style="' + (i % 2 === 0 ? 'background: #f9f9f9;' : 'background: white;') + '">' +
                '<td style="padding: 8px; text-align: center; border: 1px solid #000; font-weight: bold; color: #000; font-size: 12px;">' + (i + 1) + '</td>' +
                '<td style="padding: 8px; border: 1px solid #000; color: #000; font-size: 12px;">' +
                    '<div style="font-weight: bold; margin-bottom: 3px; color: #000;">' + item.name + '</div>' +
                    '<div style="font-size: 10px; color: #666;">Code: ' + item.code + '</div>' +
                '</td>' +
                '<td style="padding: 8px; text-align: right; border: 1px solid #000; color: #000; font-size: 12px;">Rs.' + item.unit_price.toFixed(2) + '</td>' +
                '<td style="padding: 8px; text-align: center; border: 1px solid #000; font-weight: bold; color: #000; font-size: 12px;">' + item.quantity + '</td>' +
                '<td style="padding: 8px; text-align: right; border: 1px solid #000; font-weight: bold; color: #000; font-size: 12px;">Rs.' + (item.unit_price * item.quantity).toFixed(2) + '</td>' +
            '</tr>';
    }
    
    simplifiedHTML += 
                '</tbody>' +
            '</table>' +
            '<div style="margin: 15px 0; padding: 15px; background: white; border: 2px solid #000; border-radius: 5px;">' +
                '<div style="font-size: 16px; font-weight: bold; text-align: center; margin-bottom: 15px; color: #000;">PAYMENT SUMMARY</div>' +
                '<div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0; border-bottom: 1px solid #000;">' +
                    '<div style="font-size: 14px; color: #000; font-weight: 600;">Subtotal</div>' +
                    '<div style="font-size: 14px; font-weight: bold; color: #000;">Rs.' + total.toFixed(2) + '</div>' +
                '</div>';
    if (discount > 0) {
        simplifiedHTML += '<div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0; border-bottom: 1px solid #000;">' +
                    '<div style="font-size: 14px; color: #000; font-weight: 600;">Discount</div>' +
                    '<div style="font-size: 14px; font-weight: bold; color: #000;">-Rs.' + discount.toFixed(2) + '</div>' +
                '</div>';
    }
    simplifiedHTML += 
                '<div style="display: flex; justify-content: space-between; margin: 15px 0; padding: 10px 0; border-top: 2px solid #000; border-bottom: 2px solid #000;">' +
                    '<div style="font-size: 16px; font-weight: bold; color: #000;">Net Amount</div>' +
                    '<div style="font-size: 16px; font-weight: bold; color: #000;">Rs.' + (total - discount).toFixed(2) + '</div>' +
                '</div>' +
                '<div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0;">' +
                    '<div style="font-size: 14px; color: #000; font-weight: 600;">Paid</div>' +
                    '<div style="font-size: 14px; font-weight: bold; color: #000;">Rs.' + paid.toFixed(2) + '</div>' +
                '</div>' +
                '<div style="display: flex; justify-content: space-between; margin: 10px 0; padding: 8px 0;">' +
                    '<div style="font-size: 14px; color: #000; font-weight: 600;">Balance</div>' +
                    '<div style="font-size: 14px; font-weight: bold; color: #000;">Rs.' + balance.toFixed(2) + '</div>' +
                '</div>' +
                '<div style="margin-top: 20px; padding: 15px; background: white; border: 2px solid #000; border-radius: 5px;">' +
                    '<div style="font-size: 16px; font-weight: bold; text-align: center; margin-bottom: 10px; color: #000;">' +
                        (balance >= 0 ? '✅ PAYMENT COMPLETED' : '⏳ PAYMENT PENDING') +
                    '</div>' +
                    '<div style="font-size: 14px; color: #000; margin-top: 5px;">' +
                        (balance >= 0 ? 'Thank you for your payment!' : 'Remaining balance: Rs.' + Math.abs(balance).toFixed(2)) +
                    '</div>' +
                '</div>' +
                '<div style="margin-top: 20px; text-align: center; padding: 15px; background: white; border: 2px solid #000; border-radius: 5px;">' +
                    '<div style="font-size: 16px; font-weight: bold; margin-bottom: 10px; color: #000;">THANK YOU FOR YOUR BUSINESS!</div>' +
                    '<div style="font-size: 13px; margin-bottom: 8px; color: #000;">We appreciate your trust in Manzar Computer</div>' +
                    '<div style="font-size: 12px; margin-bottom: 6px; color: #000;">📞 +92 311 5281027 | +92 333 5280228</div>' +
                    '<div style="font-size: 11px; margin-top: 10px; padding-top: 10px; border-top: 1px solid #000; color: #000;">📍 City Trade Center Tehsil Chowk, Chakwal</div>' +
                    '<div style="font-size: 11px; margin-top: 8px; color: #000;">Developed by: Devlyx Solution | +923345182049 / +923395129192</div>' +
                '</div>' +
            '</div>' +
        '</div>'; return simplifiedHTML;
}

function shareViaWhatsAppImage(file) {
    const reader = new FileReader();
    reader.onload = function(e) {
        const dataUrl = e.target.result;
        
        // Create download link
        const downloadLink = document.createElement('a');
        downloadLink.href = dataUrl;
        downloadLink.download = 'invoice_' + window.currentBillData.invoiceNo + '.png';
        downloadLink.click();
        
        console.log('📱 Image downloaded! Opening WhatsApp...');
        
        // Open WhatsApp with message
        setTimeout(function() {
            const message = '🧾 *Invoice #' + window.currentBillData.invoiceNo + '*\n\n🏪 *Manzar Computer*\n📅 Date: ' + new Date().toLocaleDateString() + '\n👤 Customer: ' + (window.selectedCustomer ? window.selectedCustomer.name : 'Walk-in Customer') + '\n💰 Total: Rs.' + window.currentBillData.total.toFixed(2) + '\n\nPlease find the invoice image attached.';
            
            let whatsappUrl = 'https://wa.me/?text=' + encodeURIComponent(message);
            if (window.selectedCustomer && window.selectedCustomer.phone) {
                let cleanPhone = window.selectedCustomer.phone.replace(/\D/g, '');
                if (cleanPhone.length === 10 && !cleanPhone.startsWith('92')) {
                    cleanPhone = '92' + cleanPhone;
                }
                whatsappUrl = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent(message);
            }
            
            window.open(whatsappUrl, '_blank');
        }, 1000);
    };
    reader.readAsDataURL(file);
}

function downloadBillImage() {
    if (!window.currentBillData) return;
    
    const billElement = document.getElementById('billContent');
    if (!billElement) {
        showNotification('❌ Bill content not found', 'error');
        return;
    }
    
    showNotification('📸 Generating bill image...', 'info');
    
    html2canvas(billElement, {
        backgroundColor: '#ffffff',
        scale: 2,
        logging: false,
        useCORS: true
    }).then(function(canvas) {
        canvas.toBlob(function(blob) {
            const url = URL.createObjectURL(blob);
            const downloadLink = document.createElement('a');
            downloadLink.href = url;
            downloadLink.download = 'invoice_' + window.currentBillData.invoiceNo + '.png';
            downloadLink.click();
            URL.revokeObjectURL(url);
            
            showNotification('✅ Bill image downloaded!', 'success');
        });
    }).catch(function(error) {
        console.error('Error generating image:', error);
        showNotification('❌ Failed to generate bill image', 'error');
    });
}

function printBill() {
    if (!window.currentBillData) {
        showNotification('❌ No bill data available', 'error');
        return;
    }
    
    // Create print-optimized bill HTML
    const total = window.currentBillData.total;
    const discount = window.currentBillData.discount;
    const paid = window.currentBillData.paid;
    const balance = window.currentBillData.balance;
    
    let printHTML = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Invoice #${window.currentBillData.invoiceNo}</title>
            <style>
                @page {
                    margin: 10mm;
                    size: A4;
                }
                
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    font-size: 12px;
                    line-height: 1.4;
                    color: #000;
                    background: white;
                    max-width: 100%;
                    height: 100vh;
                    overflow: hidden;
                }
                
                .print-container {
                    width: 100%;
                    max-width: 210mm;
                    margin: 0 auto;
                    padding: 15px;
                    height: calc(100vh - 20mm);
                    display: flex;
                    flex-direction: column;
                }
                
                .header {
                    text-align: center;
                    margin-bottom: 15px;
                    padding-bottom: 10px;
                    border-bottom: 2px solid #000;
                }
                
                .logo {
                    width: 80px;
                    height: auto;
                    margin-bottom: 8px;
                }
                
                .company-name {
                    font-size: 20px;
                    font-weight: bold;
                    margin: 5px 0;
                    color: #000;
                }
                
                .tagline {
                    font-size: 11px;
                    color: #666;
                    margin-bottom: 8px;
                }
                
                .invoice-info {
                    background: #f5f5f5;
                    padding: 8px;
                    border-radius: 4px;
                    margin: 8px 0;
                    font-size: 11px;
                }
                
                .customer-info {
                    margin: 10px 0;
                    padding: 8px;
                    background: #fafafa;
                    border-left: 3px solid #000;
                }
                
                .items-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 10px 0;
                    font-size: 11px;
                }
                
                .items-table th {
                    background: #000;
                    color: white;
                    padding: 6px 4px;
                    text-align: left;
                    font-weight: bold;
                    font-size: 10px;
                }
                
                .items-table td {
                    padding: 6px 4px;
                    border-bottom: 1px solid #ddd;
                    vertical-align: top;
                }
                
                .items-table .item-name {
                    font-weight: 600;
                    font-size: 11px;
                }
                
                .items-table .item-code {
                    font-size: 9px;
                    color: #666;
                }
                
                .items-table .text-right {
                    text-align: right;
                }
                
                .items-table .text-center {
                    text-align: center;
                }
                
                .summary {
                    margin-top: auto;
                    padding: 10px;
                    background: #f9f9f9;
                    border: 1px solid #ddd;
                    border-radius: 4px;
                }
                
                .summary-row {
                    display: flex;
                    justify-content: space-between;
                    margin: 4px 0;
                    font-size: 11px;
                }
                
                .summary-row.total {
                    border-top: 2px solid #000;
                    padding-top: 6px;
                    margin-top: 8px;
                    font-weight: bold;
                    font-size: 12px;
                }
                
                .summary-row.balance {
                    font-weight: bold;
                    font-size: 11px;
                }
                
                .status {
                    text-align: center;
                    margin: 8px 0;
                    padding: 6px;
                    border-radius: 4px;
                    font-weight: bold;
                    font-size: 11px;
                }
                
                .status.paid {
                    background: #d4edda;
                    color: #155724;
                    border: 1px solid #c3e6cb;
                }
                
                .status.pending {
                    background: #f8d7da;
                    color: #721c24;
                    border: 1px solid #f5c6cb;
                }
                
                .footer {
                    text-align: center;
                    margin-top: 10px;
                    padding-top: 8px;
                    border-top: 1px solid #ddd;
                    font-size: 9px;
                    color: #666;
                }
                
                @media print {
                    body {
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                    
                    .no-print {
                        display: none !important;
                    }
                }
            </style>
        </head>
        <body>
            <div class="print-container">
                <div class="header">
                    <img src="logo-01.png" alt="Manzar Computer" class="logo">
                    <div class="company-name">MANZAR COMPUTER</div>
                    <div class="tagline">YOUR TRUSTED TECHNOLOGY PARTNER</div>
                    <div class="invoice-info">
                        <strong>INVOICE #${window.currentBillData.invoiceNo}</strong> | 
                        Sale ID: #${window.currentBillData.saleId} | 
                        Date: ${new Date().toLocaleDateString()}
                    </div>
                </div>
                
                <div class="customer-info">
                    <strong>BILL TO:</strong><br>
                    ${window.selectedCustomer ? window.selectedCustomer.name : 'Walk-in Customer'}<br>
                    ${window.selectedCustomer && window.selectedCustomer.phone ? '📞 ' + window.selectedCustomer.phone : ''}
                </div>
                
                <table class="items-table">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th width="45%">PRODUCT</th>
                            <th width="15%" class="text-right">PRICE</th>
                            <th width="10%" class="text-center">QTY</th>
                            <th width="15%" class="text-right">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
    `;
    
    // Add items to table
    const items = window.currentBillData.items || [];
    for (let i = 0; i < items.length; i++) {
        const item = items[i];
        printHTML += `
            <tr>
                <td>${i + 1}</td>
                <td>
                    <div class="item-name">${item.name}</div>
                    <div class="item-code">Code: ${item.code}</div>
                </td>
                <td class="text-right">Rs.${item.unit_price.toFixed(2)}</td>
                <td class="text-center">${item.quantity}</td>
                <td class="text-right">Rs.${(item.unit_price * item.quantity).toFixed(2)}</td>
            </tr>
        `;
    }
    
    printHTML += `
                    </tbody>
                </table>
                
                <div class="summary">
                    <div class="summary-row">
                        <span>Subtotal Amount:</span>
                        <span>Rs.${total.toFixed(2)}</span>
                    </div>
                    ${discount > 0 ? `
                    <div class="summary-row">
                        <span>Discount Applied:</span>
                        <span style="color: #28a745;">-Rs.${discount.toFixed(2)}</span>
                    </div>
                    ` : ''}
                    <div class="summary-row total">
                        <span>Net Payable Amount:</span>
                        <span>Rs.${(total - discount).toFixed(2)}</span>
                    </div>
                    <div class="summary-row">
                        <span>Amount Paid:</span>
                        <span>Rs.${paid.toFixed(2)}</span>
                    </div>
                    <div class="summary-row balance">
                        <span>Remaining Balance:</span>
                        <span style="color: ${balance >= 0 ? '#28a745' : '#dc3545'};">
                            Rs.${balance.toFixed(2)}
                        </span>
                    </div>
                </div>
                
                <div class="status ${balance >= 0 ? 'paid' : 'pending'}">
                    ${balance >= 0 ? '✅ PAYMENT COMPLETED' : '⏳ PAYMENT PENDING'}
                </div>
                
                <div class="footer">
                    <strong>THANK YOU FOR YOUR BUSINESS!</strong><br>
                    📞 +92 311 5281027 | +92 333 5280228<br>
                    📍 City Trade Center Tehsil Chowk, Chakwal<br>
                    Developed by: Devlyx Solution | +923345182049 / +923395129192
                </div>
            </div>
        </body>
        </html>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printHTML);
    printWindow.document.close();
    
    // Wait for content to load, then print
    printWindow.onload = function() {
        setTimeout(() => {
            printWindow.print();
            printWindow.close();
        }, 500);
    };
}

// Notification function
function showNotification(message, type) {
    type = type || 'info';
    console.log('Notification:', message, type);
    // Simple alert for now - can be enhanced with toast notifications
    alert(message);
}

function viewInvoice(invoiceId) {
    console.log('View button clicked for invoice:', invoiceId);
    window.open('invoices.php?action=view&id=' + invoiceId, '_blank');
}

function downloadInvoice(invoiceId) {
    console.log('Download button clicked for invoice:', invoiceId);
    window.location.href = 'invoices.php?action=download&id=' + invoiceId;
}

function deleteInvoice(invoiceId, invoiceNumber) {
    console.log('Delete button clicked for invoice:', invoiceId, invoiceNumber);
    if (confirm('Are you sure you want to delete invoice ' + invoiceNumber + '? This action cannot be undone.')) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = 'invoices.php';
        
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        form.appendChild(actionInput);
        
        var idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = invoiceId;
        form.appendChild(idInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

function editPayment(invoiceId, totalAmount, currentPaidAmount) {
    console.log('Edit payment button clicked for invoice:', invoiceId, 'Total:', totalAmount, 'Current Paid:', currentPaidAmount);
    
    var newPaidAmount = prompt('Update Paid Amount:', currentPaidAmount);
    
    if (newPaidAmount !== null && newPaidAmount !== '') {
        var paidAmount = parseFloat(newPaidAmount);
        
        if (isNaN(paidAmount) || paidAmount < 0) {
            alert('Please enter a valid paid amount');
            return;
        }
        
        // Update the payment via AJAX
        fetch('invoices.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=update_payment&id=' + invoiceId + '&paid_amount=' + paidAmount
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Payment updated successfully!');
                location.reload();
            } else {
                alert('Error updating payment: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating payment. Please try again.');
        });
    }
}

function editInvoice(invoiceId) {
    console.log('Edit invoice button clicked for invoice:', invoiceId);
    
    // Fetch invoice data
    fetch('invoices.php?action=get_invoice_data&id=' + invoiceId)
    .then(response => response.json())
    .then(data => {
        console.log('Invoice data response:', data);
        if (data.success) {
            showEditInvoiceModal(data.invoice, data.items);
        } else {
            console.error('Error response:', data);
            alert('Error loading invoice data: ' + data.message + '\n\nPlease check the browser console for more details.');
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        alert('Error loading invoice data. Please check the browser console for more details.');
    });
}

function showEditInvoiceModal(invoice, items) {
    console.log('Showing edit modal for invoice:', invoice);
    console.log('Items:', items);
    
    // Ensure we have the data we need
    if (!invoice || !invoice.id) {
        alert('Invalid invoice data received');
        return;
    }
    
    if (!items || !Array.isArray(items)) {
        alert('No items found for this invoice');
        return;
    }
    
    // Create modal HTML dynamically
    var modalHtml = `
        <div id="editInvoiceModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center" style="z-index: 9999;">
            <div class="bg-white rounded-lg p-6 max-w-4xl w-full mx-4 max-h-[90vh] overflow-y-auto shadow-xl">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold text-gray-900">Edit Invoice #${invoice.id} - Customer Returns</h3>
                    <button onclick="closeEditInvoiceModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <div class="mb-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                    <p class="text-sm text-yellow-800">
                        <i class="fas fa-info-circle mr-2"></i>
                        Use this form to handle customer returns. Adjust quantities to reflect returned items.
                        Stock will be automatically updated.
                    </p>
                </div>
                
                <div class="mb-6">
                    <h4 class="text-lg font-semibold text-gray-900 mb-3">Customer Information</h4>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Customer Name</label>
                            <input type="text" value="${invoice.customer_name || 'Walk-in'}" readonly 
                                   class="mt-1 block w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-md">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Phone</label>
                            <input type="text" value="${invoice.customer_phone || 'N/A'}" readonly 
                                   class="mt-1 block w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-md">
                        </div>
                    </div>
                </div>
                
                <div class="mb-6">
                    <h4 class="text-lg font-semibold text-gray-900 mb-3">Invoice Items</h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200" id="editItemsTable">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Original Qty</th>
                                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Return Qty</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Unit Price</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
    `;
    
    items.forEach((item, index) => {
        var unitPrice = item.unit_price || item.price || 0;
        var productName = item.product_name || 'Unknown Product';
        var productCode = item.product_code || item.code || 'N/A';
        var quantity = item.quantity || 0;
        
        modalHtml += `
                                <tr data-item-index="${index}">
                                    <td class="px-4 py-3">
                                        <div class="text-sm font-medium text-gray-900">${productName}</div>
                                        <div class="text-xs text-gray-500">Code: ${productCode}</div>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="text-sm text-gray-900">${quantity}</span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <input type="number" 
                                               name="return_quantity_${index}" 
                                               min="0" 
                                               max="${quantity}" 
                                               value="0" 
                                               class="w-20 px-2 py-1 text-center border border-gray-300 rounded-md focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500"
                                               onchange="calculateReturnTotal(${index}, ${unitPrice}, ${quantity})">
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <span class="text-sm text-gray-900">${formatCurrency(unitPrice)}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <span class="return-total text-sm text-gray-900" data-index="${index}">${formatCurrency(0)}</span>
                                    </td>
                                </tr>
        `;
    });
    
    var originalTotal = invoice.total_amount || 0;
    
    modalHtml += `
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Original Total</label>
                            <div class="text-lg font-bold text-gray-900">${formatCurrency(originalTotal)}</div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Return Amount</label>
                            <div class="text-lg font-bold text-red-600" id="totalReturnAmount">${formatCurrency(0)}</div>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-200">
                        <label class="block text-sm font-medium text-gray-700">New Total After Returns</label>
                        <div class="text-xl font-bold text-green-600" id="newTotalAmount">${formatCurrency(originalTotal)}</div>
                    </div>
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Return Reason</label>
                    <textarea name="return_reason" rows="3" 
                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500"
                              placeholder="Enter reason for return (optional)"></textarea>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button onclick="closeEditInvoiceModal()" 
                            class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition">
                        Cancel
                    </button>
                    <button onclick="saveInvoiceEdit(${invoice.id})" 
                            class="px-6 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 transition">
                        <i class="fas fa-save mr-2"></i>Save Changes
                    </button>
                </div>
            </div>
        </div>
    `;
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHtml);
}

function closeEditInvoiceModal() {
    var modal = document.getElementById('editInvoiceModal');
    if (modal) {
        modal.remove();
    }
}

function calculateReturnTotal(index, unitPrice, originalQuantity) {
    var returnQtyInput = document.querySelector(`input[name="return_quantity_${index}"]`);
    var returnQty = parseInt(returnQtyInput.value) || 0;
    
    // Validate return quantity
    if (returnQty < 0) {
        returnQty = 0;
        returnQtyInput.value = 0;
    } else if (returnQty > originalQuantity) {
        returnQty = originalQuantity;
        returnQtyInput.value = originalQuantity;
    }
    
    var returnTotal = returnQty * unitPrice;
    var totalElement = document.querySelector(`.return-total[data-index="${index}"]`);
    if (totalElement) {
        totalElement.textContent = formatCurrency(returnTotal);
    }
    
    calculateTotalReturns();
}

function calculateTotalReturns() {
    var returnInputs = document.querySelectorAll('input[name^="return_quantity_"]');
    var totalReturn = 0;
    
    returnInputs.forEach((input, index) => {
        var returnQty = parseInt(input.value) || 0;
        var row = input.closest('tr');
        var unitPriceText = row.querySelector('td:nth-child(4) span').textContent;
        var unitPrice = parseFloat(unitPriceText.replace(/[^0-9.-]/g, ''));
        totalReturn += returnQty * unitPrice;
    });
    
    // Find the original total from the modal
    var originalTotalElement = document.querySelector('#editInvoiceModal .text-gray-900.font-bold');
    var originalTotal = 0;
    if (originalTotalElement) {
        originalTotal = parseFloat(originalTotalElement.textContent.replace(/[^0-9.-]/g, ''));
    }
    
    var newTotal = originalTotal - totalReturn;
    
    document.getElementById('totalReturnAmount').textContent = formatCurrency(totalReturn);
    document.getElementById('newTotalAmount').textContent = formatCurrency(newTotal);
}

function saveInvoiceEdit(invoiceId) {
    var returnInputs = document.querySelectorAll('input[name^="return_quantity_"]');
    var hasReturns = false;
    var returnData = [];
    
    returnInputs.forEach((input, index) => {
        var returnQty = parseInt(input.value) || 0;
        if (returnQty > 0) {
            hasReturns = true;
            var row = input.closest('tr');
            var productName = row.querySelector('.text-gray-900').textContent;
            var unitPriceText = row.querySelector('td:nth-child(4) span').textContent;
            var unitPrice = parseFloat(unitPriceText.replace(/[^0-9.-]/g, ''));
            
            returnData.push({
                index: index,
                product_name: productName,
                return_quantity: returnQty,
                unit_price: unitPrice
            });
        }
    });
    
    if (!hasReturns) {
        alert('Please specify at least one item to return.');
        return;
    }
    
    var returnReason = document.querySelector('textarea[name="return_reason"]').value;
    
    if (!confirm('Are you sure you want to process these returns? Stock will be updated accordingly.')) {
        return;
    }
    
    // Send update request
    var formData = new FormData();
    formData.append('action', 'update_invoice');
    formData.append('id', invoiceId);
    formData.append('return_data', JSON.stringify(returnData));
    formData.append('return_reason', returnReason);
    
    fetch('invoices.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Invoice updated successfully! Stock has been adjusted.');
            closeEditInvoiceModal();
            location.reload();
        } else {
            alert('Error updating invoice: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error updating invoice. Please try again.');
    });
}

// Date Filter Functions
function closeDateFilterModal() {
    console.log('Closing date filter modal');
    var modal = document.getElementById('dateFilterModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

function showDateFilterModal() {
    console.log('Showing date filter modal');
    var modal = document.getElementById('dateFilterModal');
    if (modal) {
        modal.classList.remove('hidden');
    }
}

function applyDateFilter(from, to) {
    console.log('Applying date filter:', { from: from, to: to });
    var url = 'invoices.php?date_from=' + from + '&date_to=' + to;
    console.log('Redirecting to:', url);
    window.location.href = url;
}

// Export function
function exportInvoices() {
    console.log('Exporting invoices...');
    var url = 'invoices.php?export=csv';
    window.location.href = url;
}

// Notification function
function showNotification(message, type) {
    type = type || 'info';
    console.log('Notification:', message, type);
    // Simple alert for now
    alert(message);
}

// Test action buttons function
function testActionButtons() {
    console.log('Testing action buttons...');
    
    // Test each function
    console.log('Testing viewInvoice:', typeof viewInvoice);
    console.log('Testing printInvoice:', typeof printInvoice);
    console.log('Testing sendInvoiceWhatsApp:', typeof sendInvoiceWhatsApp);
    console.log('Testing shareBillImage:', typeof shareBillImage);
    console.log('Testing downloadBillImage:', typeof downloadBillImage);
    console.log('Testing printBill:', typeof printBill);
    console.log('Testing downloadInvoice:', typeof downloadInvoice);
    console.log('Testing deleteInvoice:', typeof deleteInvoice);
    console.log('Testing editInvoice:', typeof editInvoice);
    console.log('Testing editPayment:', typeof editPayment);
    
    alert('Action buttons test complete! Check console for details.\n\nNew functions added:\n- printInvoice() - Opens bill preview with print option\n- sendInvoiceWhatsApp() - Opens bill preview with WhatsApp sharing\n- shareBillImage() - Shares bill image via WhatsApp\n- downloadBillImage() - Downloads bill as image\n- printBill() - Prints optimized bill format');
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('Invoice page loaded');
    console.log('Functions available:');
    console.log('- viewInvoice:', typeof viewInvoice);
    console.log('- printInvoice:', typeof printInvoice);
    console.log('- sendInvoiceWhatsApp:', typeof sendInvoiceWhatsApp);
    console.log('- shareBillImage:', typeof shareBillImage);
    console.log('- downloadBillImage:', typeof downloadBillImage);
    console.log('- printBill:', typeof printBill);
    console.log('- downloadInvoice:', typeof downloadInvoice);
    console.log('- deleteInvoice:', typeof deleteInvoice);
    console.log('- editInvoice:', typeof editInvoice);
    console.log('- editPayment:', typeof editPayment);
});
</script>

<!-- Date Filter Modal -->
<div id="dateFilterModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center" style="z-index: 9999;">
    <div class="bg-white rounded-lg p-6 max-w-sm w-full mx-4 shadow-xl">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Date Filter</h3>
        <div class="space-y-2">
            <button onclick="applyDateFilter('<?php echo date('Y-m-d'); ?>', '<?php echo date('Y-m-d'); ?>')" class="block w-full text-left px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                Today
            </button>
            <button onclick="applyDateFilter('<?php echo date('Y-m-d', strtotime('-7 days')); ?>', '<?php echo date('Y-m-d'); ?>')" class="block w-full text-left px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                Last 7 Days
            </button>
            <button onclick="applyDateFilter('<?php echo date('Y-m-d', strtotime('-30 days')); ?>', '<?php echo date('Y-m-d'); ?>')" class="block w-full text-left px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                Last 30 Days
            </button>
            <button onclick="applyDateFilter('<?php echo date('Y-m-01'); ?>', '<?php echo date('Y-m-t'); ?>')" class="block w-full text-left px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                This Month
            </button>
            <button onclick="applyDateFilter('<?php echo date('Y-01-01'); ?>', '<?php echo date('Y-12-31'); ?>')" class="block w-full text-left px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                This Year
            </button>
        </div>
        <div class="mt-4 flex justify-end space-x-3">
            <button onclick="closeDateFilterModal()" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition">
                Cancel
            </button>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
