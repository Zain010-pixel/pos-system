<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'models/Invoice.php';
require_once 'includes/functions.php';

$invoiceModel = new Invoice();

// Handle actions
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
        .header { text-align: center; margin-bottom: 30px; }
        .items { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .items th, .items td { border: 1px solid #ddd; padding: 8px; }
        .items th { background: #f2f2f2; }
        .total { text-align: right; margin-top: 20px; font-size: 18px; }
        .actions { text-align: center; margin-top: 30px; }
        .btn { padding: 10px 20px; margin: 0 5px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-primary { background: #007bff; color: white; }
    </style>
</head>
<body>
    <div class="header">
        <h1>MANZAR COMPUTER</h1>
        <h2>Invoice #' . $id . '</h2>
        <p>Date: ' . date('M d, Y', strtotime($invoice['created_at'])) . '</p>
    </div>
    
    <table class="items">
        <tr><th>Product</th><th>Quantity</th><th>Price</th><th>Total</th></tr>';
            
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
            
            echo '</table>
        
        <div class="total">
            <strong>Total: ₹' . number_format($runningTotal, 2) . '</strong>
        </div>
        
        <div class="actions">
            <button onclick="window.print()" class="btn btn-primary">Print Invoice</button>
            <button onclick="window.close()" class="btn btn-primary">Close</button>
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
        .header { text-align: center; margin-bottom: 30px; }
        .items { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .items th, .items td { border: 1px solid #ddd; padding: 8px; }
        .items th { background: #f2f2f2; }
        .total { text-align: right; margin-top: 20px; font-size: 18px; }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <h1>MANZAR COMPUTER</h1>
        <h2>Invoice #' . $id . '</h2>
        <p>Date: ' . date('M d, Y', strtotime($invoice['created_at'])) . '</p>
    </div>
    
    <table class="items">
        <tr><th>Product</th><th>Quantity</th><th>Price</th><th>Total</th></tr>';
            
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
            
            echo '</table>
        
        <div class="total">
            <strong>Total: ₹' . number_format($runningTotal, 2) . '</strong>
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
        .header { text-align: center; margin-bottom: 30px; }
        .items { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .items th, .items td { border: 1px solid #ddd; padding: 8px; }
        .items th { background: #f2f2f2; }
        .total { text-align: right; margin-top: 20px; font-size: 18px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>MANZAR COMPUTER</h1>
        <h2>Invoice #' . $id . '</h2>
        <p>Date: ' . date('M d, Y', strtotime($invoice['created_at'])) . '</p>
    </div>
    
    <table class="items">
        <tr><th>Product</th><th>Quantity</th><th>Price</th><th>Total</th></tr>';
            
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
            
            $html .= '</table>
        
        <div class="total">
            <strong>Total: ₹' . number_format($runningTotal, 2) . '</strong>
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
            $id = intval($_POST['id'] ?? 0);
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
                                <!-- View Button - Form -->
                                <form action="invoices.php" method="GET" target="_blank" style="display: inline;">
                                    <input type="hidden" name="action" value="view">
                                    <input type="hidden" name="id" value="<?php echo $invoice['id']; ?>">
                                    <button type="submit" class="p-2 bg-blue-100 text-blue-600 rounded-lg hover:bg-blue-200 transition-colors" title="View Invoice">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </form>
                                
                                <!-- Print Button - Form -->
                                <form action="invoices.php" method="GET" target="_blank" style="display: inline;">
                                    <input type="hidden" name="action" value="print">
                                    <input type="hidden" name="id" value="<?php echo $invoice['id']; ?>">
                                    <button type="submit" class="p-2 bg-green-100 text-green-600 rounded-lg hover:bg-green-200 transition-colors" title="Print Invoice">
                                        <i class="fas fa-print"></i>
                                    </button>
                                </form>
                                
                                <!-- WhatsApp Button - Direct Link -->
                                <a href="https://api.whatsapp.com/send?text=<?php echo urlencode('Invoice #' . $invoice['id'] . ' from MANZAR COMPUTER'); ?>" 
                                   target="_blank" 
                                   class="p-2 bg-emerald-100 text-emerald-600 rounded-lg hover:bg-emerald-200 transition-colors" title="Send via WhatsApp">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                                
                                <!-- Download Button - Form -->
                                <form action="invoices.php" method="GET" style="display: inline;">
                                    <input type="hidden" name="action" value="download">
                                    <input type="hidden" name="id" value="<?php echo $invoice['id']; ?>">
                                    <button type="submit" class="p-2 bg-purple-100 text-purple-600 rounded-lg hover:bg-purple-200 transition-colors" title="Download PDF">
                                        <i class="fas fa-download"></i>
                                    </button>
                                </form>
                                
                                <!-- Delete Button - Form -->
                                <form action="invoices.php" method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Are you sure you want to delete invoice INV-<?php echo str_pad($invoice['id'], 6, '0', STR_PAD_LEFT); ?>? This action cannot be undone.');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $invoice['id']; ?>">
                                    <button type="submit" class="p-2 bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition-colors" title="Delete Invoice">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
