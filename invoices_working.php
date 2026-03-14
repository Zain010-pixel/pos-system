<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'models/Invoice.php';
require_once 'includes/functions.php';

$invoiceModel = new Invoice();

// Handle GET actions for view, print, download
$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

switch ($action) {
    case 'view':
        $invoice = $invoiceModel->getById($id);
        if ($invoice) {
            echo '<!DOCTYPE html>
<html>
<head>
    <title>Invoice #' . $id . '</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .invoice-header { text-align: center; margin-bottom: 30px; }
        .invoice-items { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .invoice-items th, .invoice-items td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .invoice-items th { background-color: #f2f2f2; }
        .total-section { margin-top: 20px; text-align: right; }
        .action-buttons { margin-top: 30px; text-align: center; }
        .btn { padding: 10px 20px; margin: 0 10px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-primary { background: #007bff; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
    </style>
</head>
<body>
    <div class="invoice-header">
        <h1>MANZAR COMPUTER</h1>
        <h2>Invoice #' . $id . '</h2>
        <p>Date: ' . date('M d, Y', strtotime($invoice['created_at'])) . '</p>
    </div>
    
    <div class="invoice-details">
        <p><strong>Customer:</strong> ' . htmlspecialchars($invoice['customer_name'] ?? 'Walk-in') . '</p>
        <p><strong>Phone:</strong> ' . htmlspecialchars($invoice['customer_phone'] ?? 'N/A') . '</p>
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
            foreach ($invoice['items'] as $item) {
                $itemPrice = $item['unit_price'] ?? 0;
                $itemQuantity = $item['quantity'] ?? 0;
                $itemTotal = $itemPrice * $itemQuantity;
                $runningTotal += $itemTotal;
                
                echo '<tr>
                    <td>' . htmlspecialchars($item['name'] ?? 'Unknown') . '</td>
                    <td>' . $itemQuantity . '</td>
                    <td>₹' . number_format($itemPrice, 2) . '</td>
                    <td>₹' . number_format($itemTotal, 2) . '</td>
                </tr>';
            }
            
            echo '</tbody>
        </table>
        
        <div class="total-section">
            <p><strong>Total Amount: ₹' . number_format($runningTotal, 2) . '</strong></p>
        </div>
        
        <div class="action-buttons">
            <button onclick="window.print()" class="btn btn-primary">Print Invoice</button>
            <button onclick="window.close()" class="btn btn-secondary">Close</button>
        </div>
    </body>
    </html>';
        }
        exit;
        
    case 'print':
        $invoice = $invoiceModel->getById($id);
        if ($invoice) {
            echo '<!DOCTYPE html>
<html>
<head>
    <title>Print Invoice #' . $id . '</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        @media print { body { margin: 0; } }
        .invoice-header { text-align: center; margin-bottom: 30px; }
        .invoice-items { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .invoice-items th, .invoice-items td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .invoice-items th { background-color: #f2f2f2; }
        .total-section { margin-top: 20px; text-align: right; }
    </style>
</head>
<body onload="window.print()">
    <div class="invoice-header">
        <h1>MANZAR COMPUTER</h1>
        <h2>Invoice #' . $id . '</h2>
        <p>Date: ' . date('M d, Y', strtotime($invoice['created_at'])) . '</p>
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
            foreach ($invoice['items'] as $item) {
                $itemPrice = $item['unit_price'] ?? 0;
                $itemQuantity = $item['quantity'] ?? 0;
                $itemTotal = $itemPrice * $itemQuantity;
                $runningTotal += $itemTotal;
                
                echo '<tr>
                    <td>' . htmlspecialchars($item['name'] ?? 'Unknown') . '</td>
                    <td>' . $itemQuantity . '</td>
                    <td>₹' . number_format($itemPrice, 2) . '</td>
                    <td>₹' . number_format($itemTotal, 2) . '</td>
                </tr>';
            }
            
            echo '</tbody>
        </table>
        
        <div class="total-section">
            <p><strong>Total Amount: ₹' . number_format($runningTotal, 2) . '</strong></p>
        </div>
    </body>
    </html>';
        }
        exit;
        
    case 'download':
        $invoice = $invoiceModel->getById($id);
        if ($invoice) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="invoice_' . $id . '.html"');
            
            $html = '<!DOCTYPE html>
<html>
<head>
    <title>Invoice #' . $id . '</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .invoice-header { text-align: center; margin-bottom: 30px; }
        .invoice-items { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .invoice-items th, .invoice-items td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .invoice-items th { background-color: #f2f2f2; }
        .total-section { margin-top: 20px; text-align: right; }
    </style>
</head>
<body>
    <div class="invoice-header">
        <h1>MANZAR COMPUTER</h1>
        <h2>Invoice #' . $id . '</h2>
        <p>Date: ' . date('M d, Y', strtotime($invoice['created_at'])) . '</p>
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
            foreach ($invoice['items'] as $item) {
                $itemPrice = $item['unit_price'] ?? 0;
                $itemQuantity = $item['quantity'] ?? 0;
                $itemTotal = $itemPrice * $itemQuantity;
                $runningTotal += $itemTotal;
                
                $html .= '<tr>
                    <td>' . htmlspecialchars($item['name'] ?? 'Unknown') . '</td>
                    <td>' . $itemQuantity . '</td>
                    <td>₹' . number_format($itemPrice, 2) . '</td>
                    <td>₹' . number_format($itemTotal, 2) . '</td>
                </tr>';
            }
            
            $html .= '</tbody>
        </table>
        
        <div class="total-section">
            <p><strong>Total Amount: ₹' . number_format($runningTotal, 2) . '</strong></p>
        </div>
    </body>
    </html>';
            
            echo $html;
        }
        exit;
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'delete':
            $id = intval($_POST['id']);
            $result = $invoiceModel->delete($id);
            
            if ($result['success']) {
                $_SESSION['success'] = 'Invoice deleted successfully';
            } else {
                $_SESSION['error'] = 'Failed to delete invoice';
            }
            header('Location: invoices.php');
            exit;
    }
}

// Get invoices list
$page = intval($_GET['page'] ?? 1);
$search = $_GET['search'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? 'all';
$sortBy = $_GET['sort'] ?? 'date_desc';

$result = $invoiceModel->getAll($page, 10, $search, $dateFrom, $dateTo, $status, $sortBy);

$title = 'Invoices';
$pageTitle = 'Invoice Management';
ob_start();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Invoice Management</h1>
    <p class="text-gray-600 mt-1">Manage and view your invoices</p>
</div>

<!-- Invoice List -->
<div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice #</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($result['invoices'])): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                            No invoices found
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($result['invoices'] as $invoice): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                INV-<?php echo str_pad($invoice['id'], 6, '0', STR_PAD_LEFT); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php echo htmlspecialchars($invoice['customer_name'] ?? 'Walk-in'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php echo date('M d, Y', strtotime($invoice['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                ₹<?php echo number_format($invoice['total_amount'] ?? 0, 2); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                    Paid
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex items-center justify-center space-x-2">
                                    <button onclick="viewInvoice(<?php echo $invoice['id']; ?>)" 
                                            class="p-2 bg-blue-100 text-blue-600 rounded-lg hover:bg-blue-200 transition-colors" title="View Invoice">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="printInvoice(<?php echo $invoice['id']; ?>)" 
                                            class="p-2 bg-green-100 text-green-600 rounded-lg hover:bg-green-200 transition-colors" title="Print Invoice">
                                        <i class="fas fa-print"></i>
                                    </button>
                                    <button onclick="sendInvoiceWhatsApp(<?php echo $invoice['id']; ?>)" 
                                            class="p-2 bg-emerald-100 text-emerald-600 rounded-lg hover:bg-emerald-200 transition-colors" title="Send via WhatsApp">
                                        <i class="fab fa-whatsapp"></i>
                                    </button>
                                    <button onclick="downloadInvoice(<?php echo $invoice['id']; ?>)" 
                                            class="p-2 bg-purple-100 text-purple-600 rounded-lg hover:bg-purple-200 transition-colors" title="Download PDF">
                                        <i class="fas fa-download"></i>
                                    </button>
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
</div>

<!-- Test Button -->
<button onclick="testButtons()" style="position: fixed; top: 10px; right: 10px; z-index: 9999; background: #28a745; color: white; padding: 10px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
    Test Buttons
</button>

<!-- Simple JavaScript -->
<script>
// Test function
function testButtons() {
    console.log('Testing buttons...');
    console.log('viewInvoice function:', typeof viewInvoice);
    console.log('printInvoice function:', typeof printInvoice);
    console.log('sendInvoiceWhatsApp function:', typeof sendInvoiceWhatsApp);
    console.log('downloadInvoice function:', typeof downloadInvoice);
    console.log('deleteInvoice function:', typeof deleteInvoice);
    alert('Button test complete! Check console for details.');
}

// Action functions
function viewInvoice(invoiceId) {
    console.log('View button clicked for invoice:', invoiceId);
    window.open('invoices.php?action=view&id=' + invoiceId, '_blank');
}

function printInvoice(invoiceId) {
    console.log('Print button clicked for invoice:', invoiceId);
    window.open('invoices.php?action=print&id=' + invoiceId, '_blank');
}

function sendInvoiceWhatsApp(invoiceId) {
    console.log('WhatsApp button clicked for invoice:', invoiceId);
    var message = 'Invoice #' + invoiceId + ' from MANZAR COMPUTER';
    var whatsappUrl = 'https://api.whatsapp.com/send?text=' + encodeURIComponent(message);
    window.open(whatsappUrl, '_blank');
}

function downloadInvoice(invoiceId) {
    console.log('Download button clicked for invoice:', invoiceId);
    window.location.href = 'invoices.php?action=download&id=' + invoiceId;
}

function deleteInvoice(invoiceId, invoiceNumber) {
    console.log('Delete button clicked for invoice:', invoiceId, invoiceNumber);
    if (confirm('Are you sure you want to delete invoice ' + invoiceNumber + '? This action cannot be undone.')) {
        // Create form
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = 'invoices.php';
        
        // Add action input
        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        form.appendChild(actionInput);
        
        // Add ID input
        var idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = invoiceId;
        form.appendChild(idInput);
        
        // Submit form
        document.body.appendChild(form);
        form.submit();
    }
}

// Page load check
console.log('Invoice page loaded successfully!');
console.log('All functions are ready to use.');
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
