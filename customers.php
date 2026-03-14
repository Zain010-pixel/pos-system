<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'models/Customer.php';
require_once 'includes/functions.php';

$customer = new Customer();

// Handle GET actions
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    $edit_id = $_GET['edit'] ?? 0;
    
    if ($action === 'view') {
        $id = intval($_GET['id'] ?? 0);
        if ($id > 0) {
            $customer_data = $customer->getById($id);
            if ($customer_data) {
                $purchase_history = $customer->getCustomerPurchases($id);
                $total_spent = $customer->getTotalSpent($id);
                
                $title = 'Customer Details';
                $pageTitle = 'Customer Details';
                ob_start();
                ?>
                
                <div class="mb-6">
                    <button onclick="history.back()" class="mb-4 px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Back to Customers
                    </button>
                    
                    <div class="bg-white rounded-lg shadow">
                        <div class="p-6 border-b border-gray-200">
                            <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($customer_data['name']); ?></h1>
                            <p class="text-gray-600 mt-1">Customer Information and Purchase History</p>
                        </div>
                        
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <h3 class="text-lg font-semibold mb-4">Contact Information</h3>
                                    <div class="space-y-3">
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Phone:</span>
                                            <p class="text-gray-900"><?php echo htmlspecialchars($customer_data['phone'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Email:</span>
                                            <p class="text-gray-900"><?php echo htmlspecialchars($customer_data['email'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Address:</span>
                                            <p class="text-gray-900"><?php echo htmlspecialchars($customer_data['address'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Customer Since:</span>
                                            <p class="text-gray-900"><?php echo formatDate($customer_data['created_at'], 'F j, Y'); ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div>
                                    <h3 class="text-lg font-semibold mb-4">Purchase Summary</h3>
                                    <div class="space-y-3">
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Total Spent:</span>
                                            <p class="text-2xl font-bold text-green-600"><?php echo formatCurrency($total_spent); ?></p>
                                        </div>
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Total Orders:</span>
                                            <p class="text-gray-900"><?php echo count($purchase_history); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-8">
                                <h3 class="text-lg font-semibold mb-4">Purchase History</h3>
                                <?php if (empty($purchase_history)): ?>
                                    <div class="text-center py-8 text-gray-500">
                                        <i class="fas fa-receipt text-4xl mb-3"></i>
                                        <p>No purchase history found</p>
                                    </div>
                                <?php else: ?>
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice #</th>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody class="bg-white divide-y divide-gray-200">
                                                <?php foreach ($purchase_history as $invoice): ?>
                                                    <tr class="hover:bg-gray-50">
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                            #<?php echo str_pad($invoice['id'], 6, '0', STR_PAD_LEFT); ?>
                                                        </td>
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                            <?php echo formatDate($invoice['created_at'], 'M j, Y'); ?>
                                                        </td>
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                            <?php echo $invoice['item_count']; ?> items
                                                        </td>
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                            <?php echo formatCurrency($invoice['total']); ?>
                                                        </td>
                                                        <td class="px-6 py-4 whitespace-nowrap">
                                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                                Paid
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mt-6 flex space-x-3">
                                <button onclick="editCustomer(<?php echo $customer_data['id']; ?>)" 
                                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                                    <i class="fas fa-edit mr-2"></i>Edit Customer
                                </button>
                                <button onclick="downloadContact(<?php echo $customer_data['id']; ?>)" 
                                        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                                    <i class="fas fa-download mr-2"></i>Download Contact
                                </button>
                                <button onclick="showContactQR(<?php echo $customer_data['id']; ?>)" 
                                        class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition">
                                    <i class="fas fa-qrcode mr-2"></i>Show QR Code
                                </button>
                                <button onclick="window.print()" 
                                        class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                                    <i class="fas fa-print mr-2"></i>Print
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php
                $content = ob_get_clean();
                include 'views/layouts/main.php';
                exit;
            } else {
                $_SESSION['error'] = 'Customer not found';
                redirect('customers.php');
            }
        }
    } elseif ($edit_id > 0) {
        // Handle edit request - load customer data and show edit modal
        $customer_data = $customer->getById($edit_id);
        if ($customer_data) {
            // Store customer data in session for the edit modal
            $_SESSION['edit_customer'] = $customer_data;
        }
    } else {
        // Clear any existing edit customer data if no edit parameter
        unset($_SESSION['edit_customer']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            $data = [
                'name' => sanitizeInput($_POST['name']),
                'phone' => sanitizeInput($_POST['phone'] ?? ''),
                'email' => sanitizeInput($_POST['email'] ?? ''),
                'address' => sanitizeInput($_POST['address'] ?? '')
            ];
            
            $result = $customer->create($data);
            
            if ($result['success']) {
                logActivity('Customer Created', "Customer: {$data['name']}");
                $_SESSION['success'] = 'Customer created successfully';
                redirect('customers.php');
            } else {
                $_SESSION['error'] = $result['message'];
                $_SESSION['old'] = $_POST;
                redirect('customers.php');
            }
            break;
            
        case 'update':
            $id = intval($_POST['id']);
            $data = [
                'name' => sanitizeInput($_POST['name']),
                'phone' => sanitizeInput($_POST['phone'] ?? ''),
                'email' => sanitizeInput($_POST['email'] ?? ''),
                'address' => sanitizeInput($_POST['address'] ?? '')
            ];
            
            $result = $customer->update($id, $data);
            
            if ($result['success']) {
                logActivity('Customer Updated', "Customer: {$data['name']} (ID: $id)");
                $_SESSION['success'] = 'Customer updated successfully';
                // Clear edit customer session data to prevent modal from reopening
                unset($_SESSION['edit_customer']);
                redirect('customers.php');
            } else {
                $_SESSION['error'] = $result['message'];
                redirect('customers.php');
            }
            break;
            
        case 'delete':
            $id = intval($_POST['id']);
            $result = $customer->delete($id);
            
            if ($result['success']) {
                logActivity('Customer Deleted', "Customer ID: $id");
                $_SESSION['success'] = 'Customer deleted successfully';
            } else {
                $_SESSION['error'] = $result['message'];
            }
            redirect('customers.php');
            break;
    }
}

$page = $_GET['page'] ?? 1;
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'latest';
$limit = 10; // Show 10 customers per page
$result = $customer->getAll($page, $limit, $search, $sort);

$title = 'Customers';
$pageTitle = 'Customer Management';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Customers</h1>
        <p class="text-gray-600 mt-1">Manage customer information and purchase history</p>
    </div>
    <div class="mt-4 sm:mt-0 flex space-x-3">
        <button onclick="syncAllContacts()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center">
            <i class="fas fa-sync-alt mr-2"></i>
            Sync All to WhatsApp
        </button>
        <button onclick="downloadAllContacts()" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition flex items-center">
            <i class="fas fa-download mr-2"></i>
            Download All
        </button>
        <button onclick="showAddCustomerModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
            <i class="fas fa-plus mr-2"></i>
            Add Customer
        </button>
    </div>
</div>

<!-- Search and Sort -->
<div class="bg-white rounded-lg shadow mb-6 p-4">
    <form method="GET" class="space-y-4">
        <div class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <div class="relative">
                    <input type="text" name="search" placeholder="Search customers by name or phone..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                </div>
            </div>
            <div class="flex gap-2">
                <select name="sort" onchange="this.form.submit()" 
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="latest" <?php echo ($_GET['sort'] ?? 'latest') === 'latest' ? 'selected' : ''; ?>>
                        <i class="fas fa-clock mr-1"></i>Latest First
                    </option>
                    <option value="oldest" <?php echo ($_GET['sort'] ?? 'latest') === 'oldest' ? 'selected' : ''; ?>>
                        <i class="fas fa-history mr-1"></i>Oldest First
                    </option>
                    <option value="name_asc" <?php echo ($_GET['sort'] ?? 'latest') === 'name_asc' ? 'selected' : ''; ?>>
                        <i class="fas fa-sort-alpha-down mr-1"></i>Name A-Z
                    </option>
                    <option value="name_desc" <?php echo ($_GET['sort'] ?? 'latest') === 'name_desc' ? 'selected' : ''; ?>>
                        <i class="fas fa-sort-alpha-up mr-1"></i>Name Z-A
                    </option>
                    <option value="spent_desc" <?php echo ($_GET['sort'] ?? 'latest') === 'spent_desc' ? 'selected' : ''; ?>>
                        <i class="fas fa-coins mr-1"></i>Most Spent
                    </option>
                    <option value="spent_asc" <?php echo ($_GET['sort'] ?? 'latest') === 'spent_asc' ? 'selected' : ''; ?>>
                        <i class="fas fa-coins mr-1"></i>Least Spent
                    </option>
                </select>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-search mr-2"></i>Search
                </button>
                <?php if (!empty($search) || isset($_GET['sort'])): ?>
                    <a href="customers.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>
    
    <?php if (!empty($search)): ?>
        <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                    <span class="text-blue-800">Found <?php echo $result['total']; ?> customers matching "<?php echo htmlspecialchars($search); ?>"</span>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="text-sm text-blue-600">Sorted by:</span>
                    <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded text-sm font-medium">
                        <?php 
                        $sort_labels = [
                            'latest' => 'Latest First',
                            'oldest' => 'Oldest First', 
                            'name_asc' => 'Name A-Z',
                            'name_desc' => 'Name Z-A',
                            'spent_desc' => 'Most Spent',
                            'spent_asc' => 'Least Spent'
                        ];
                        echo $sort_labels[$_GET['sort'] ?? 'latest'] ?? 'Latest First';
                        ?>
                    </span>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Customers Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Spent</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Join Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($result['customers'])): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-users text-4xl mb-3"></i>
                            <p class="text-lg">No customers found</p>
                            <?php if (!empty($search)): ?>
                                <p class="text-sm text-gray-600 mt-2">Try adjusting your search terms or <a href="customers.php" class="text-blue-600 hover:underline">browse all customers</a>.</p>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($result['customers'] as $customer): ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                #<?php echo str_pad($customer['id'], 5, '0', STR_PAD_LEFT); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($customer['name']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($customer['email'] ?? 'N/A'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php 
                                $customerObj = new Customer();
                                echo formatCurrency($customerObj->getTotalSpent($customer['id'])); 
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDate($customer['created_at'], 'M j, Y'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <button onclick="editCustomer(<?php echo $customer['id']; ?>)" 
                                            class="text-green-600 hover:text-green-900 p-1 rounded hover:bg-green-50 transition-colors duration-150" 
                                            title="Edit Customer (Press E)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="viewCustomer(<?php echo $customer['id']; ?>)" 
                                            class="text-blue-600 hover:text-blue-900 p-1 rounded hover:bg-blue-50 transition-colors duration-150" 
                                            title="View Details (Press V)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="deleteCustomer(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars($customer['name']); ?>')" 
                                            class="text-red-600 hover:text-red-900 p-1 rounded hover:bg-red-50 transition-colors duration-150" 
                                            title="Delete Customer (Press Delete)">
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
    
    <?php if (empty($result['customers']) && empty($search)): ?>
        <div class="mt-6 text-center">
            <button onclick="showAddCustomerModal()" 
                    class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors duration-150">
                <i class="fas fa-plus mr-2"></i>
                Add Your First Customer
            </button>
        </div>
    <?php endif; ?>
    
        
    <!-- Pagination -->
    <?php if ($result['total_pages'] > 1): ?>
        <div class="bg-white px-4 py-3 border-t border-gray-200">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center space-x-2 text-sm text-gray-700">
                    <span>Showing <?php echo (($page - 1) * $limit) + 1; ?> to <?php echo min($page * $limit, $result['total']); ?> of <?php echo $result['total']; ?> customers</span>
                    <?php if (!empty($search)): ?>
                        <span class="ml-2 text-blue-600">for "<?php echo htmlspecialchars($search); ?>"</span>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center space-x-2">
                    <?php if ($page > 1): ?>
                        <button onclick="window.location.href='?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>'" 
                               class="px-3 py-2 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition flex items-center">
                            <i class="fas fa-chevron-left mr-1"></i>
                            Previous
                        </button>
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
                            <button onclick="window.location.href='?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>'" 
                                   class="px-3 py-2 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                                <?php echo $i; ?>
                            </button>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $result['total_pages']): ?>
                        <button onclick="window.location.href='?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>'" 
                               class="px-3 py-2 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition flex items-center">
                            Next
                            <i class="fas fa-chevron-right ml-1"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Add/Edit Customer Modal -->
<div id="customerModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4" id="customerModalTitle">Add Customer</h3>
        <form id="customerForm" class="space-y-4">
            <input type="hidden" id="customerId" name="id">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Name *</label>
                <input type="text" name="name" required
                       value="<?php echo htmlspecialchars($_SESSION['old']['name'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                <input type="tel" name="phone"
                       value="<?php echo htmlspecialchars($_SESSION['old']['phone'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" name="email"
                       value="<?php echo htmlspecialchars($_SESSION['old']['email'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                <textarea name="address" rows="2"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_SESSION['old']['address'] ?? ''); ?></textarea>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeCustomerModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Save
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + N: New Customer
    if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
        e.preventDefault();
        showAddCustomerModal();
    }
    
    // Ctrl/Cmd + F: Search focus
    if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
        e.preventDefault();
        document.querySelector('input[name="search"]').focus();
    }
    
    // Escape: Close modal
    if (e.key === 'Escape') {
        const modal = document.getElementById('customerModal');
        if (!modal.classList.contains('hidden')) {
            closeCustomerModal();
        }
    }
    
    // Enter: Search when focused on search input
    if (e.key === 'Enter' && document.activeElement.name === 'search') {
        // Let form submit normally
    }
});

<?php if (isset($_SESSION['edit_customer']) && !isset($_GET['edit'])): ?>
    // Auto-open edit modal if customer data is in session (but not from URL edit parameter)
    document.addEventListener('DOMContentLoaded', function() {
        const customer = <?php echo json_encode($_SESSION['edit_customer']); ?>;
        document.getElementById('customerModalTitle').textContent = 'Edit Customer';
        document.getElementById('customerId').value = customer.id;
        document.querySelector('input[name="name"]').value = customer.name;
        document.querySelector('input[name="phone"]').value = customer.phone || '';
        document.querySelector('input[name="email"]').value = customer.email || '';
        document.querySelector('textarea[name="address"]').value = customer.address || '';
        document.getElementById('customerModal').classList.remove('hidden');
        
        // Clear the session data immediately after using it
        <?php unset($_SESSION['edit_customer']); ?>
    });
<?php endif; ?>

function showAddCustomerModal() {
    document.getElementById('customerModalTitle').textContent = 'Add Customer';
    document.getElementById('customerForm').reset();
    document.getElementById('customerId').value = '';
    document.getElementById('customerModal').classList.remove('hidden');
}

function editCustomer(id) {
    // Find customer data directly from the displayed table
    const customerRow = document.querySelector(`button[onclick="editCustomer(${id})"]`).closest('tr');
    if (!customerRow) {
        console.error('Customer row not found for ID:', id);
        showToast('Customer not found', 'error');
        return;
    }
    
    // Extract customer data from table cells
    const cells = customerRow.querySelectorAll('td');
    if (cells.length < 6) {
        console.error('Invalid customer row structure');
        showToast('Invalid customer data', 'error');
        return;
    }
    
    // Get customer data from table
    const customerData = {
        id: id,
        name: cells[0].textContent.trim(),
        phone: cells[1].textContent.trim(),
        email: cells[2].textContent.trim(),
        address: '' // Will be empty since not displayed in table
    };
    
    console.log('Customer data from table:', customerData);
    
    // Populate and show modal
    document.getElementById('customerModalTitle').textContent = 'Edit Customer';
    document.getElementById('customerId').value = customerData.id;
    document.querySelector('input[name="name"]').value = customerData.name;
    document.querySelector('input[name="phone"]').value = customerData.phone;
    document.querySelector('input[name="email"]').value = customerData.email;
    document.querySelector('textarea[name="address"]').value = customerData.address;
    document.getElementById('customerModal').classList.remove('hidden');
}

function downloadContact(customerId) {
    // Open the vCard download URL
    window.open('download_vcard.php?id=' + customerId, '_blank');
}

function showContactQR(customerId) {
    // Create modal for QR code
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4 text-center">Contact QR Code</h3>
            <div class="text-center mb-4">
                <img src="contact_qr.php?id=${customerId}" alt="Contact QR Code" class="mx-auto border border-gray-300 rounded">
            </div>
            <p class="text-sm text-gray-600 text-center mb-4">
                Scan this QR code with your phone camera to automatically save the contact
            </p>
            <div class="flex space-x-3">
                <button onclick="downloadContact(${customerId})" class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                    <i class="fas fa-download mr-2"></i>Download Contact
                </button>
                <button onclick="this.closest('.fixed').remove()" class="flex-1 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                    Close
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

function navigateCustomer(id, direction) {
    // Get current page and search parameters
    const currentUrl = new URL(window.location.href);
    const currentParams = new URLSearchParams(currentUrl.search);
    
    // Calculate target page
    const currentPage = parseInt(currentParams.get('page') || '1');
    let targetPage;
    
    if (direction === 'prev') {
        targetPage = Math.max(1, currentPage - 1);
    } else if (direction === 'next') {
        targetPage = currentPage + 1;
    }
    
    // Navigate to target page
    currentParams.set('page', targetPage.toString());
    
    // Construct new URL
    const newUrl = currentUrl.split('?')[0] + '?' + currentParams.toString();
    window.location.href = newUrl;
}

function closeCustomerModal() {
    document.getElementById('customerModal').classList.add('hidden');
    document.getElementById('customerForm').reset();
}

function deleteCustomer(id, name) {
    showConfirmModal(
        'Delete Customer',
        `Are you sure you want to delete "${name}"? This action cannot be undone.`,
        function() {
            showLoading();
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="${id}">
            `;
            
            fetch('customers.php', {
                method: 'POST',
                body: new FormData(form)
            })
            .then(response => response.text())
            .then(() => {
                hideLoading();
                location.reload();
            })
            .catch(error => {
                hideLoading();
                showToast('Failed to save customer', 'error');
            });
        }
    );
}

function viewCustomer(id) {
    // Implement customer details view
    window.location.href = `customers.php?action=view&id=${id}`;
}

// Sync all contacts to WhatsApp
function syncAllContacts() {
    showSyncModal();
}

// Show sync options modal
function showSyncModal() {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4 text-center">📱 Sync Contacts to WhatsApp</h3>
            <div class="text-center mb-4">
                <p class="text-gray-700 mb-3">Choose how to sync your customer contacts:</p>
            </div>
            
            <div class="space-y-3">
                <button onclick="downloadAllVCards()" 
                        class="w-full px-4 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center justify-center">
                    <i class="fas fa-users mr-2"></i>
                    Download All Contacts (vCard)
                    <span class="text-xs ml-auto">⭐ Recommended</span>
                </button>
                
                <button onclick="downloadAllContactsCSV()" 
                        class="w-full px-4 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition flex items-center justify-center">
                    <i class="fas fa-file-csv mr-2"></i>
                    Download All Contacts (CSV)
                </button>
                
                <button onclick="syncInstructions()" 
                        class="w-full px-4 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center justify-center">
                    <i class="fas fa-info-circle mr-2"></i>
                    How to Sync to WhatsApp
                </button>
                
                <button onclick="this.closest('.fixed').remove()" 
                        class="w-full px-4 py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                    Cancel
                </button>
            </div>
            
            <p class="text-xs text-gray-500 text-center mt-4">
                💡 Download vCard file → Open on phone → All contacts saved automatically
            </p>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Download all contacts as vCard
function downloadAllVCards() {
    window.open('sync_contacts.php?action=sync', '_blank');
    
    // Show instructions
    setTimeout(() => {
        showSyncInstructions();
    }, 1000);
}

// Download all contacts as CSV
function downloadAllContactsCSV() {
    window.open('sync_contacts.php?action=download_all', '_blank');
}

// Show sync instructions
function syncInstructions() {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4 text-center">📱 How to Sync to WhatsApp</h3>
            <div class="text-left space-y-4">
                <div class="bg-green-50 border border-green-200 rounded p-3">
                    <h4 class="font-semibold text-green-800 mb-2">📲 Step 1: On Your Phone</h4>
                    <ol class="text-sm text-green-700 space-y-1">
                        <li>1. Open Downloads folder</li>
                        <li>2. Find: manzar_computer_all_contacts.vcf</li>
                        <li>3. Tap to open the file</li>
                    </ol>
                </div>
                
                <div class="bg-blue-50 border border-blue-200 rounded p-3">
                    <h4 class="font-semibold text-blue-800 mb-2">📱 Step 2: Automatic Import</h4>
                    <ol class="text-sm text-blue-700 space-y-1">
                        <li>1. Contacts app opens automatically</li>
                        <li>2. Tap "Import All Contacts"</li>
                        <li>3. All customers saved to your phone</li>
                    </ol>
                </div>
                
                <div class="bg-purple-50 border border-purple-200 rounded p-3">
                    <h4 class="font-semibold text-purple-800 mb-2">✅ Step 3: WhatsApp Ready</h4>
                    <ol class="text-sm text-purple-700 space-y-1">
                        <li>1. Open WhatsApp</li>
                        <li>2. All customers appear in contacts</li>
                        <li>3. Ready to send messages!</li>
                    </ol>
                </div>
            </div>
            
            <div class="mt-4 flex space-x-3">
                <button onclick="this.closest('.fixed').remove(); downloadAllVCards()" 
                        class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                    Download Contacts
                </button>
                <button onclick="this.closest('.fixed').remove()" 
                        class="flex-1 px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                    Got It
                </button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Close modal when clicking outside
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

document.getElementById('customerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const customerId = document.getElementById('customerId').value;
    
    formData.append('action', customerId ? 'update' : 'create');
    
    showLoading();
    
    fetch('customers.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        hideLoading();
        
        // Close the modal
        closeCustomerModal();
        
        // Show success message
        if (customerId) {
            showToast('Customer updated successfully', 'success');
        } else {
            showToast('Customer created successfully', 'success');
        }
        
        // Reload the page after a short delay to show updated data
        setTimeout(() => {
            location.reload();
        }, 1000);
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to save customer', 'error');
    });
});
</script>

<?php
unset($_SESSION['old']);
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
