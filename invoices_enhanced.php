<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'models/Invoice.php';
require_once 'models/Customer.php';
require_once 'includes/functions.php';

$invoice = new Invoice();
$customer = new Customer();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'delete':
            $id = intval($_POST['id']);
            $result = $invoice->delete($id);
            
            if ($result['success']) {
                logActivity('Invoice Deleted', "Invoice ID: $id");
                $_SESSION['success'] = 'Invoice deleted successfully';
            } else {
                $_SESSION['error'] = $result['message'];
            }
            redirect('invoices.php');
            break;
            
        case 'mark_paid':
            $id = intval($_POST['id']);
            $result = $invoice->updateStatus($id, 'paid');
            
            if ($result['success']) {
                logActivity('Invoice Marked Paid', "Invoice ID: $id");
                $_SESSION['success'] = 'Invoice marked as paid';
            } else {
                $_SESSION['error'] = $result['message'];
            }
            redirect('invoices.php');
            break;
            
        case 'mark_pending':
            $id = intval($_POST['id']);
            $result = $invoice->updateStatus($id, 'pending');
            
            if ($result['success']) {
                logActivity('Invoice Marked Pending', "Invoice ID: $id");
                $_SESSION['success'] = 'Invoice marked as pending';
            } else {
                $_SESSION['error'] = $result['message'];
            }
            redirect('invoices.php');
            break;
    }
}

$page = $_GET['page'] ?? 1;
$search = $_GET['search'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$status = $_GET['status'] ?? 'all';
$sortBy = $_GET['sort'] ?? 'date_desc';

$result = $invoice->getAll($page, 10, $search, $dateFrom, $dateTo, $status, $sortBy);

// Calculate statistics for dashboard
$allInvoices = $invoice->getAll(1, 1000, '', '', '', 'all')['invoices'];
$stats = [
    'total_invoices' => count($allInvoices),
    'total_revenue' => array_sum(array_column($allInvoices, 'total')),
    'total_profit' => array_sum(array_column($allInvoices, 'profit')),
    'paid_count' => count(array_filter($allInvoices, function($inv) { return $inv['status'] === 'paid'; })),
    'pending_count' => count(array_filter($allInvoices, function($inv) { return $inv['status'] === 'pending'; })),
    'today_count' => count(array_filter($allInvoices, function($inv) { return date('Y-m-d', strtotime($inv['created_at'])) === date('Y-m-d'); })),
    'avg_invoice_value' => count($allInvoices) > 0 ? array_sum(array_column($allInvoices, 'total')) / count($allInvoices) : 0
];

$title = 'Invoices';
$pageTitle = 'Invoice Management';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Invoice Management</h1>
        <p class="text-gray-600 mt-1">View, manage and analyze sales invoices</p>
    </div>
    <div class="mt-4 sm:mt-0 flex space-x-3">
        <button onclick="showAdvancedFilterModal()" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition flex items-center">
            <i class="fas fa-filter mr-2"></i>
            Advanced Filter
        </button>
        <button onclick="showExportModal()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center">
            <i class="fas fa-download mr-2"></i>
            Export
        </button>
        <a href="billing.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
            <i class="fas fa-plus mr-2"></i>
            New Sale
        </a>
    </div>
</div>

<!-- Enhanced Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-file-invoice text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Invoices</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['total_invoices']; ?></p>
                <p class="text-xs text-gray-500">All time</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-coins text-green-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Revenue</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($stats['total_revenue']); ?></p>
                <p class="text-xs text-gray-500">All sales</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-chart-line text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Profit</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($stats['total_profit']); ?></p>
                <p class="text-xs text-gray-500">Net earnings</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-orange-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-orange-100 rounded-full">
                <i class="fas fa-calculator text-orange-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Avg Invoice</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($stats['avg_invoice_value']); ?></p>
                <p class="text-xs text-gray-500">Per invoice</p>
            </div>
        </div>
    </div>
</div>

<!-- Status Overview -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Payment Status</h3>
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-600">Paid</span>
                <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-medium"><?php echo $stats['paid_count']; ?></span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-600">Pending</span>
                <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-sm font-medium"><?php echo $stats['pending_count']; ?></span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-sm text-gray-600">Today</span>
                <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-medium"><?php echo $stats['today_count']; ?></span>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h3>
        <div class="space-y-3">
            <button onclick="markAllAsPaid()" class="w-full px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                <i class="fas fa-check-circle mr-2"></i>Mark All as Paid
            </button>
            <button onclick="exportAllInvoices()" class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                <i class="fas fa-download mr-2"></i>Export All
            </button>
            <button onclick="printAllInvoices()" class="w-full px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition">
                <i class="fas fa-print mr-2"></i>Print All
            </button>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Recent Activity</h3>
        <div class="space-y-3">
            <?php 
            $recentInvoices = array_slice($allInvoices, 0, 3);
            foreach ($recentInvoices as $recentInvoice): 
            ?>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                <div>
                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($recentInvoice['invoice_number']); ?></div>
                    <div class="text-xs text-gray-500"><?php echo formatDate($recentInvoice['created_at'], 'M j, Y H:i'); ?></div>
                </div>
                <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-medium">
                    <?php echo formatCurrency($recentInvoice['total']); ?>
                </span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Enhanced Search and Filter -->
<div class="bg-white rounded-lg shadow mb-6 p-6">
    <form method="GET" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                <div class="relative">
                    <input type="text" name="search" placeholder="Search invoices..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="all" <?php echo $status === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="paid" <?php echo $status === 'paid' ? 'selected' : ''; ?>>Paid</option>
                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                <input type="date" name="date_from" placeholder="From" 
                       value="<?php echo htmlspecialchars($dateFrom); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                <input type="date" name="date_to" placeholder="To" 
                       value="<?php echo htmlspecialchars($dateTo); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>
        
        <div class="flex items-center justify-between">
            <div class="flex space-x-3">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
                
                <?php if (!empty($search) || !empty($dateFrom) || !empty($dateTo) || $status !== 'all'): ?>
                    <a href="invoices.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                <?php endif; ?>
            </div>
            
            <div class="flex items-center space-x-2">
                <label class="text-sm text-gray-600">Sort by:</label>
                <select name="sort" onchange="this.form.submit()" class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="date_desc" <?php echo $sortBy === 'date_desc' ? 'selected' : ''; ?>>Date (Newest)</option>
                    <option value="date_asc" <?php echo $sortBy === 'date_asc' ? 'selected' : ''; ?>>Date (Oldest)</option>
                    <option value="total_desc" <?php echo $sortBy === 'total_desc' ? 'selected' : ''; ?>>Total (High-Low)</option>
                    <option value="total_asc" <?php echo $sortBy === 'total_asc' ? 'selected' : ''; ?>>Total (Low-High)</option>
                    <option value="invoice_asc" <?php echo $sortBy === 'invoice_asc' ? 'selected' : ''; ?>>Invoice (A-Z)</option>
                    <option value="invoice_desc" <?php echo $sortBy === 'invoice_desc' ? 'selected' : ''; ?>>Invoice (Z-A)</option>
                </select>
            </div>
        </div>
    </form>
</div>

<!-- Enhanced Invoices Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">Invoice List</h2>
            <div class="flex items-center space-x-2">
                <span class="text-sm text-gray-500">
                    Showing <?php echo count($result['invoices']); ?> of <?php echo $result['total']; ?> invoices
                </span>
            </div>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <input type="checkbox" id="selectAll" onchange="toggleSelectAll()" class="rounded border-gray-300">
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice #</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Profit</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($result['invoices'])): ?>
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-file-invoice text-4xl mb-3"></i>
                            <p class="text-lg">No invoices found</p>
                            <p class="text-sm">Try adjusting your filters or create a new sale</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($result['invoices'] as $invoice): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <input type="checkbox" name="selected_invoices[]" value="<?php echo $invoice['id']; ?>" 
                                       class="rounded border-gray-300 invoice-checkbox">
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($invoice['invoice_number']); ?></div>
                                <div class="text-xs text-gray-500">ID: <?php echo $invoice['id']; ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars($invoice['customer_name'] ?? 'Walk-in'); ?></div>
                                <div class="text-xs text-gray-500"><?php echo htmlspecialchars($invoice['customer_phone'] ?? ''); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDate($invoice['created_at'], 'M j, Y H:i'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $invoice['item_count'] ?? 0; ?> items
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                <?php echo formatCurrency($invoice['total']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo formatCurrency($invoice['profit']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $invoice['status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                    <?php echo ucfirst($invoice['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <button onclick="viewInvoice(<?php echo $invoice['id']; ?>)" 
                                            class="text-blue-600 hover:text-blue-900" title="View">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="printInvoice(<?php echo $invoice['id']; ?>)" 
                                            class="text-green-600 hover:text-green-900" title="Print">
                                        <i class="fas fa-print"></i>
                                    </button>
                                    <button onclick="emailInvoice(<?php echo $invoice['id']; ?>)" 
                                            class="text-purple-600 hover:text-purple-900" title="Email">
                                        <i class="fas fa-envelope"></i>
                                    </button>
                                    <?php if ($invoice['status'] === 'pending'): ?>
                                        <button onclick="markAsPaid(<?php echo $invoice['id']; ?>)" 
                                                class="text-green-600 hover:text-green-900" title="Mark as Paid">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php else: ?>
                                        <button onclick="markAsPending(<?php echo $invoice['id']; ?>)" 
                                                class="text-yellow-600 hover:text-yellow-900" title="Mark as Pending">
                                            <i class="fas fa-clock"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button onclick="deleteInvoice(<?php echo $invoice['id']; ?>, '<?php echo htmlspecialchars($invoice['invoice_number']); ?>')" 
                                            class="text-red-600 hover:text-red-900" title="Delete">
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
    
    <!-- Enhanced Pagination -->
    <?php if ($result['total_pages'] > 1): ?>
        <div class="bg-white px-4 py-3 border-t border-gray-200">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center space-x-2 text-sm text-gray-700">
                    <span>Showing <?php echo (($page - 1) * 10) + 1; ?> to <?php echo min($page * 10, $result['total']); ?> of <?php echo $result['total']; ?> invoices</span>
                </div>
                
                <div class="flex items-center space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sortBy); ?>" 
                           class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition flex items-center">
                            <i class="fas fa-chevron-left mr-1"></i>
                            Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($result['total_pages'], $page + 2);
                    for ($i = $start_page; $i <= $end_page; $i++): 
                    ?>
                        <?php if ($i == $page): ?>
                            <button class="px-3 py-2 bg-blue-600 text-white rounded-md text-sm font-medium transition">
                                <?php echo $i; ?>
                            </button>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sortBy); ?>" 
                               class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $result['total_pages']): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&status=<?php echo urlencode($status); ?>&sort=<?php echo urlencode($sortBy); ?>" 
                               class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition">
                            Next
                            <i class="fas fa-chevron-right ml-1"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Advanced Filter Modal -->
<div id="advancedFilterModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">Advanced Filter</h3>
        <form id="advancedFilterForm" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Customer</label>
                <select name="customer_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Customers</option>
                    <?php 
                    $customers = $customer->getAll(1, 1000)['customers'];
                    foreach ($customers as $cust): 
                    ?>
                    <option value="<?php echo $cust['id']; ?>"><?php echo htmlspecialchars($cust['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Min Amount</label>
                <input type="number" name="min_amount" step="0.01" placeholder="0.00" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Max Amount</label>
                <input type="number" name="max_amount" step="0.01" placeholder="999999.99" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeAdvancedFilterModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Apply Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Export Modal -->
<div id="exportModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">Export Invoices</h3>
        <form id="exportForm" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Export Type</label>
                <select name="export_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="all">All Invoices</option>
                    <option value="filtered">Filtered Results</option>
                    <option value="selected">Selected Invoices</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Format</label>
                <select name="format" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="csv">CSV</option>
                    <option value="excel">Excel</option>
                    <option value="pdf">PDF</option>
                </select>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeExportModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                    Export
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Modal functions
function showAdvancedFilterModal() {
    document.getElementById('advancedFilterModal').classList.remove('hidden');
}

function closeAdvancedFilterModal() {
    document.getElementById('advancedFilterModal').classList.add('hidden');
}

function showExportModal() {
    document.getElementById('exportModal').classList.remove('hidden');
}

function closeExportModal() {
    document.getElementById('exportModal').classList.add('hidden');
}

// Checkbox functions
function toggleSelectAll() {
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.invoice-checkbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll.checked;
    });
}

function getSelectedInvoices() {
    const checkboxes = document.querySelectorAll('.invoice-checkbox:checked');
    return Array.from(checkboxes).map(cb => cb.value);
}

// Invoice actions
function viewInvoice(id) {
    window.open(`invoices.php?action=view&id=${id}`, '_blank');
}

function printInvoice(id) {
    window.open(`invoices.php?action=print&id=${id}`, '_blank');
}

function emailInvoice(id) {
    // Implement email functionality
    alert('Email functionality will be implemented soon!');
}

function markAsPaid(id) {
    if (confirm('Are you sure you want to mark this invoice as paid?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="mark_paid">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function markAsPending(id) {
    if (confirm('Are you sure you want to mark this invoice as pending?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="mark_pending">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function deleteInvoice(id, invoiceNumber) {
    if (confirm('Are you sure you want to delete invoice "' + invoiceNumber + '"? This action cannot be undone.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="${id}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Bulk actions
function markAllAsPaid() {
    if (confirm('Are you sure you want to mark all pending invoices as paid?')) {
        // Implement bulk mark as paid
        alert('Bulk mark as paid functionality will be implemented soon!');
    }
}

function exportAllInvoices() {
    showExportModal();
}

function printAllInvoices() {
    // Implement bulk print
    alert('Bulk print functionality will be implemented soon!');
}

// Form submissions
document.getElementById('advancedFilterForm').addEventListener('submit', function(e) {
    e.preventDefault();
    // Handle advanced filter submission
    closeAdvancedFilterModal();
    // Submit form with current filters
});

document.getElementById('exportForm').addEventListener('submit', function(e) {
    e.preventDefault();
    // Handle export submission
    closeExportModal();
    // Implement export functionality
});

// Auto-refresh notifications
function checkNotifications() {
    // Check for new invoices or updates
    fetch('api/check_notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.hasNewInvoices) {
                // Show notification
                showNotification('New invoices have been created!');
            }
        })
        .catch(error => console.log('Notification check failed:', error));
}

// Check notifications every 30 seconds
setInterval(checkNotifications, 30000);

// Notification function
function showNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'fixed top-4 right-4 bg-blue-600 text-white px-4 py-2 rounded-lg shadow-lg z-50';
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        document.body.removeChild(notification);
    }, 5000);
}
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
