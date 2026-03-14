<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

require_once 'models/Supplier.php';
require_once 'includes/functions.php';

$supplier = new Supplier();

// Handle GET actions
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    $edit_id = $_GET['edit'] ?? 0;
    
    if ($action === 'view') {
        $id = intval($_GET['id'] ?? 0);
        if ($id > 0) {
            $supplier_data = $supplier->getById($id);
            if ($supplier_data) {
                $products = $supplier->getSupplierProducts($id);
                
                $title = 'Supplier Details';
                $pageTitle = 'Supplier Details';
                ob_start();
                ?>
                
                <div class="mb-6">
                    <button onclick="history.back()" class="mb-4 px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Back to Suppliers
                    </button>
                    
                    <div class="bg-white rounded-lg shadow">
                        <div class="p-6 border-b border-gray-200">
                            <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($supplier_data['company_name']); ?></h1>
                            <p class="text-gray-600 mt-1">Supplier Information and Product Relationships</p>
                        </div>
                        
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <h3 class="text-lg font-semibold mb-4">Contact Information</h3>
                                    <div class="space-y-3">
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Contact Person:</span>
                                            <p class="text-gray-900"><?php echo htmlspecialchars($supplier_data['contact_person'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Phone:</span>
                                            <p class="text-gray-900"><?php echo htmlspecialchars($supplier_data['phone'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Address:</span>
                                            <p class="text-gray-900"><?php echo htmlspecialchars($supplier_data['address'] ?? 'N/A'); ?></p>
                                        </div>
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Supplier Since:</span>
                                            <p class="text-gray-900"><?php echo formatDate($supplier_data['created_at'], 'F j, Y'); ?></p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div>
                                    <h3 class="text-lg font-semibold mb-4">Product Summary</h3>
                                    <div class="space-y-3">
                                        <div>
                                            <span class="text-sm font-medium text-gray-500">Total Products:</span>
                                            <p class="text-2xl font-bold text-blue-600"><?php echo count($products); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-8">
                                <h3 class="text-lg font-semibold mb-4">Supplied Products</h3>
                                <?php if (empty($products)): ?>
                                    <div class="text-center py-8 text-gray-500">
                                        <i class="fas fa-box text-4xl mb-3"></i>
                                        <p>No products found for this supplier</p>
                                    </div>
                                <?php else: ?>
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product Name</th>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product Code</th>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                                                </tr>
                                            </thead>
                                            <tbody class="bg-white divide-y divide-gray-200">
                                                <?php foreach ($products as $product): ?>
                                                    <tr class="hover:bg-gray-50 transition">
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                            <?php echo htmlspecialchars($product['name']); ?>
                                                        </td>
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                            <?php echo htmlspecialchars($product['product_code']); ?>
                                                        </td>
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                            <?php echo formatCurrency($product['sale_price']); ?>
                                                        </td>
                                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                            <?php echo $product['stock']; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mt-6 flex space-x-3">
                                <button onclick="editSupplier(<?php echo $supplier_data['id']; ?>)" 
                                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                                    <i class="fas fa-edit mr-2"></i>Edit Supplier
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
                $_SESSION['error'] = 'Supplier not found';
                redirect('suppliers.php');
            }
        }
    } elseif ($edit_id > 0) {
        // Handle edit request - load supplier data and show edit modal
        $supplier_data = $supplier->getById($edit_id);
        if ($supplier_data) {
            // Store supplier data in session for the edit modal
            $_SESSION['edit_supplier'] = $supplier_data;
        }
    } else {
        // Clear any existing edit supplier data if no edit parameter
        unset($_SESSION['edit_supplier']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            $data = [
                'company_name' => sanitizeInput($_POST['company_name']),
                'contact_person' => sanitizeInput($_POST['contact_person'] ?? ''),
                'phone' => sanitizeInput($_POST['phone'] ?? ''),
                'address' => sanitizeInput($_POST['address'] ?? '')
            ];
            
            $result = $supplier->create($data);
            
            if ($result['success']) {
                logActivity('Supplier Created', "Supplier: {$data['company_name']}");
                $_SESSION['success'] = 'Supplier created successfully';
                redirect('suppliers.php');
            } else {
                $_SESSION['error'] = $result['message'];
                $_SESSION['old'] = $_POST;
                redirect('suppliers.php');
            }
            break;
            
        case 'update':
            $id = intval($_POST['id']);
            $data = [
                'company_name' => sanitizeInput($_POST['company_name']),
                'contact_person' => sanitizeInput($_POST['contact_person'] ?? ''),
                'phone' => sanitizeInput($_POST['phone'] ?? ''),
                'address' => sanitizeInput($_POST['address'] ?? '')
            ];
            
            $result = $supplier->update($id, $data);
            
            if ($result['success']) {
                logActivity('Supplier Updated', "Supplier: {$data['company_name']} (ID: $id)");
                $_SESSION['success'] = 'Supplier updated successfully';
                redirect('suppliers.php');
            } else {
                $_SESSION['error'] = $result['message'];
                redirect('suppliers.php');
            }
            break;
            
        case 'delete':
            $id = intval($_POST['id']);
            $result = $supplier->delete($id);
            
            if ($result['success']) {
                logActivity('Supplier Deleted', "Supplier ID: $id");
                $_SESSION['success'] = 'Supplier deleted successfully';
            } else {
                $_SESSION['error'] = $result['message'];
            }
            redirect('suppliers.php');
            break;
    }
}

$page = $_GET['page'] ?? 1;
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'latest';
$limit = 10; // Show 10 suppliers per page
$result = $supplier->getAll($page, $limit, $search, $sort);

$title = 'Suppliers';
$pageTitle = 'Supplier Management';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Suppliers</h1>
        <p class="text-gray-600 mt-1">Manage supplier information and product relationships</p>
    </div>
    <div class="mt-4 sm:mt-0">
        <button onclick="showAddSupplierModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
            <i class="fas fa-plus mr-2"></i>
            Add Supplier
        </button>
    </div>
</div>

<!-- Search and Sort -->
<div class="bg-white rounded-lg shadow mb-6 p-4">
    <form method="GET" class="space-y-4">
        <div class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <div class="relative">
                    <input type="text" name="search" placeholder="Search suppliers by company name or contact person..." 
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
                        <i class="fas fa-sort-alpha-down mr-1"></i>Company A-Z
                    </option>
                    <option value="name_desc" <?php echo ($_GET['sort'] ?? 'latest') === 'name_desc' ? 'selected' : ''; ?>>
                        <i class="fas fa-sort-alpha-up mr-1"></i>Company Z-A
                    </option>
                    <option value="products_desc" <?php echo ($_GET['sort'] ?? 'latest') === 'products_desc' ? 'selected' : ''; ?>>
                        <i class="fas fa-box mr-1"></i>Most Products
                    </option>
                    <option value="products_asc" <?php echo ($_GET['sort'] ?? 'latest') === 'products_asc' ? 'selected' : ''; ?>>
                        <i class="fas fa-box mr-1"></i>Least Products
                    </option>
                </select>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-search mr-2"></i>Search
                </button>
                <?php if (!empty($search) || isset($_GET['sort'])): ?>
                    <a href="suppliers.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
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
                    <span class="text-blue-800">Found <?php echo $result['total']; ?> suppliers matching "<?php echo htmlspecialchars($search); ?>"</span>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="text-sm text-blue-600">Sorted by:</span>
                    <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded text-sm font-medium">
                        <?php 
                        $sort_labels = [
                            'latest' => 'Latest First',
                            'oldest' => 'Oldest First', 
                            'name_asc' => 'Company A-Z',
                            'name_desc' => 'Company Z-A',
                            'products_desc' => 'Most Products',
                            'products_asc' => 'Least Products'
                        ];
                        echo $sort_labels[$_GET['sort'] ?? 'latest'] ?? 'Latest First';
                        ?>
                    </span>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Suppliers Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Company Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact Person</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Products</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Join Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($result['suppliers'])): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-truck text-4xl mb-3"></i>
                            <p>No suppliers found</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($result['suppliers'] as $supplier): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($supplier['company_name']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($supplier['contact_person'] ?? 'N/A'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($supplier['phone'] ?? 'N/A'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php 
                                $supplierObj = new Supplier();
                                $products = $supplierObj->getSupplierProducts($supplier['id']);
                                echo count($products); 
                                ?> products
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDate($supplier['created_at'], 'Y-m-d'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <button onclick="viewSupplier(<?php echo $supplier['id']; ?>)" 
                                            class="text-blue-600 hover:text-blue-900" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="editSupplier(<?php echo $supplier['id']; ?>)" 
                                            class="text-green-600 hover:text-green-900" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="deleteSupplier(<?php echo $supplier['id']; ?>, '<?php echo htmlspecialchars($supplier['company_name']); ?>')" 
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
    
    <!-- Pagination -->
    <?php if ($result['total_pages'] > 1): ?>
        <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
            <div class="flex-1 flex justify-between sm:hidden">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" 
                       class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Previous
                    </a>
                <?php endif; ?>
                <?php if ($page < $result['total_pages']): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" 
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
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" 
                               class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($result['total_pages'], $page + 2); $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
                               class="relative inline-flex items-center px-4 py-2 border text-sm font-medium <?php echo $i == $page ? 'z-10 bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $result['total_pages']): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" 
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

<!-- Add/Edit Supplier Modal -->
<div id="supplierModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4" id="supplierModalTitle">Add Supplier</h3>
        <form id="supplierForm" class="space-y-4">
            <input type="hidden" id="supplierId" name="id">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Company Name *</label>
                <input type="text" name="company_name" required
                       value="<?php echo htmlspecialchars($_SESSION['old']['company_name'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Contact Person</label>
                <input type="text" name="contact_person"
                       value="<?php echo htmlspecialchars($_SESSION['old']['contact_person'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                <input type="tel" name="phone"
                       value="<?php echo htmlspecialchars($_SESSION['old']['phone'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                <textarea name="address" rows="2"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_SESSION['old']['address'] ?? ''); ?></textarea>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeSupplierModal()" 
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
<?php if (isset($_SESSION['edit_supplier'])): ?>
    // Auto-open edit modal if supplier data is in session (but not from URL edit parameter)
    document.addEventListener('DOMContentLoaded', function() {
        const supplier = <?php echo json_encode($_SESSION['edit_supplier']); ?>;
        document.getElementById('supplierModalTitle').textContent = 'Edit Supplier';
        document.getElementById('supplierId').value = supplier.id;
        document.querySelector('input[name="company_name"]').value = supplier.company_name;
        document.querySelector('input[name="contact_person"]').value = supplier.contact_person || '';
        document.querySelector('input[name="phone"]').value = supplier.phone || '';
        document.querySelector('textarea[name="address"]').value = supplier.address || '';
        document.getElementById('supplierModal').classList.remove('hidden');
        
        // Clear session data immediately after using it
        <?php unset($_SESSION['edit_supplier']); ?>
    });
<?php endif; ?>

function showAddSupplierModal() {
    document.getElementById('supplierModalTitle').textContent = 'Add Supplier';
    document.getElementById('supplierForm').reset();
    document.getElementById('supplierId').value = '';
    document.getElementById('supplierModal').classList.remove('hidden');
}

function editSupplier(id) {
    // Find supplier data directly from the displayed table
    const supplierRow = document.querySelector(`button[onclick="editSupplier(${id})"]`).closest('tr');
    if (!supplierRow) {
        console.error('Supplier row not found for ID:', id);
        showToast('Supplier not found', 'error');
        return;
    }
    
    // Extract supplier data from table cells
    const cells = supplierRow.querySelectorAll('td');
    if (cells.length < 5) {
        console.error('Invalid supplier row structure');
        showToast('Invalid supplier data', 'error');
        return;
    }
    
    // Get supplier data from table
    const supplierData = {
        id: id,
        company_name: cells[0].textContent.trim(),
        contact_person: cells[1].textContent.trim(),
        phone: cells[2].textContent.trim(),
        address: '' // Will be empty since not displayed in table
    };
    
    console.log('Supplier data from table:', supplierData);
    
    // Populate and show modal
    document.getElementById('supplierModalTitle').textContent = 'Edit Supplier';
    document.getElementById('supplierId').value = supplierData.id;
    document.querySelector('input[name="company_name"]').value = supplierData.company_name;
    document.querySelector('input[name="contact_person"]').value = supplierData.contact_person;
    document.querySelector('input[name="phone"]').value = supplierData.phone;
    document.querySelector('textarea[name="address"]').value = supplierData.address;
    document.getElementById('supplierModal').classList.remove('hidden');
}

function closeSupplierModal() {
    document.getElementById('supplierModal').classList.add('hidden');
    document.getElementById('supplierForm').reset();
}

function deleteSupplier(id, name) {
    if (confirm('Are you sure you want to delete "' + name + '"? This action cannot be undone.')) {
        showLoading();
        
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

function viewSupplier(id) {
    window.location.href = `suppliers.php?action=view&id=${id}`;
}

function editSupplier(id) {
    // Find supplier data directly from the displayed table
    const supplierRow = document.querySelector(`button[onclick="editSupplier(${id})"]`).closest('tr');
    if (!supplierRow) {
        console.error('Supplier row not found for ID:', id);
        showToast('Supplier not found', 'error');
        return;
    }
    
    // Extract supplier data from table cells
    const cells = supplierRow.querySelectorAll('td');
    if (cells.length < 5) {
        console.error('Invalid supplier row structure');
        showToast('Invalid supplier data', 'error');
        return;
    }
    
    // Get supplier data from table
    const supplierData = {
        id: id,
        company_name: cells[0].textContent.trim(),
        contact_person: cells[1].textContent.trim(),
        phone: cells[2].textContent.trim(),
        address: '' // Will be empty since not displayed in table
    };
    
    console.log('Supplier data from table:', supplierData);
    
    // Populate and show modal
    document.getElementById('supplierModalTitle').textContent = 'Edit Supplier';
    document.getElementById('supplierId').value = supplierData.id;
    document.querySelector('input[name="company_name"]').value = supplierData.company_name;
    document.querySelector('input[name="contact_person"]').value = supplierData.contact_person;
    document.querySelector('input[name="phone"]').value = supplierData.phone;
    document.querySelector('textarea[name="address"]').value = supplierData.address;
    document.getElementById('supplierModal').classList.remove('hidden');
}

document.getElementById('supplierForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const supplierId = document.getElementById('supplierId').value;
    
    formData.append('action', supplierId ? 'update' : 'create');
    
    showLoading();
    
    fetch('suppliers.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        hideLoading();
        
        // Close the modal
        closeSupplierModal();
        
        // Show success message
        if (supplierId) {
            showToast('Supplier updated successfully', 'success');
        } else {
            showToast('Supplier created successfully', 'success');
        }
        
        // Reload the page after a short delay to show updated data
        setTimeout(() => {
            location.reload();
        }, 1000);
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to save supplier', 'error');
    });
});
</script>

<?php
unset($_SESSION['old']);
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
