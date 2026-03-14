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
                                                    <tr class="hover:bg-gray-50 transition">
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
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                            <?php echo formatDate($invoice['created_at'], 'M j, Y'); ?>
                                                        </td>
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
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
        $customer_data = $customer->getById($edit_id);
        if ($customer_data) {
            $_SESSION['edit_customer'] = $customer_data;
        }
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
$limit = 10; // Show 10 customers per page
$result = $customer->getAll($page, $limit, $search);

$title = 'Customers';
$pageTitle = 'Customer Management';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Customers</h1>
        <p class="text-gray-600 mt-1">Manage customer information and purchase history</p>
    </div>
    <div class="mt-4 sm:mt-0">
        <button onclick="showAddCustomerModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
            <i class="fas fa-plus mr-2"></i>
            Add Customer
        </button>
    </div>
</div>

<!-- Search -->
<div class="bg-white rounded-lg shadow mb-6 p-4">
    <form method="GET" class="flex flex-col sm:flex-row gap-4">
        <div class="flex-1">
            <div class="relative">
                <input type="text" name="search" placeholder="Search customers by name or phone..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
            </div>
        </div>
        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
            <i class="fas fa-search mr-2"></i>Search
        </button>
        <?php if (!empty($search)): ?>
            <a href="customers.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                <i class="fas fa-times mr-2"></i>Clear
            </a>
        <?php endif; ?>
    </form>
    
    <?php if (!empty($search)): ?>
        <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
            <div class="flex items-center">
                <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                <span class="text-blue-800">Found <?php echo $result['total']; ?> customers matching "<?php echo htmlspecialchars($search); ?>"</span>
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
    
    <!-- Pagination at Top -->
    <?php if ($result['total_pages'] > 1): ?>
        <div class="bg-white px-4 py-3 border-t border-gray-200 rounded-b-lg">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center space-x-2 text-sm text-gray-700">
                    <span>Showing <?php echo (($page - 1) * $limit) + 1; ?> to <?php echo min($page * $limit, $result['total']); ?> of <?php echo $result['total']; ?> customers</span>
                    <?php if (!empty($search)): ?>
                        <span class="ml-2 text-blue-600">for "<?php echo htmlspecialchars($search); ?>"</span>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center space-x-2">
                    <?php if ($page > 1): ?>
                        <button onclick="navigateCustomer(<?php echo $result['customers'][0]['id']; ?>, 'prev')" 
                               class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition flex items-center">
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
                            <button class="px-3 py-2 bg-indigo-600 text-white rounded-md text-sm font-medium transition">
                                <?php echo $i; ?>
                            </button>
                        <?php else: ?>
                            <button onclick="navigateCustomer(<?php echo $result['customers'][0]['id']; ?>, '<?php echo $i; ?>')" 
                                   class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition">
                                <?php echo $i; ?>
                            </button>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $result['total_pages']): ?>
                        <button onclick="navigateCustomer(<?php echo $result['customers'][0]['id']; ?>, 'next')" 
                               class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition">
                            Next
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
<?php if (isset($_SESSION['edit_customer'])): ?>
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
        
        // Clear session data immediately after using it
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

function closeCustomerModal() {
    document.getElementById('customerModal').classList.add('hidden');
    document.getElementById('customerForm').reset();
}

function deleteCustomer(id, name) {
    if (confirm('Are you sure you want to delete "' + name + '"? This action cannot be undone.')) {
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

function viewCustomer(id) {
    window.location.href = `customers.php?action=view&id=${id}`;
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

document.getElementById('customerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const customerId = document.getElementById('customerId').value;
    
    formData.append('action', customerId ? 'update' : 'create');
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    
    for (let [key, value] of formData.entries()) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = value;
        form.appendChild(input);
    }
    
    document.body.appendChild(form);
    form.submit();
});
</script>

<?php
unset($_SESSION['old']);
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
