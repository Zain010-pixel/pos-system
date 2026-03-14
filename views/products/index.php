<?php
$title = 'Products';
$pageTitle = 'Product Management';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Products</h1>
        <p class="text-gray-600 mt-1">Manage your product inventory</p>
    </div>
    <div class="mt-4 sm:mt-0 flex space-x-3">
        <a href="products.php?action=low_stock" class="px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition flex items-center">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            Low Stock (<?php echo $stats['low_stock_count']; ?>)
        </a>
        <a href="products.php?action=create" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
            <i class="fas fa-plus mr-2"></i>
            Add Product
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-lg shadow p-6 hover-scale">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-box text-blue-600"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Total Products</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['total_products']; ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 hover-scale">
        <div class="flex items-center">
            <div class="p-3 bg-yellow-100 rounded-full">
                <i class="fas fa-exclamation-triangle text-yellow-600"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Low Stock</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['low_stock_count']; ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 hover-scale">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-rupee-sign text-green-600"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Stock Value</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($stats['total_stock_value']); ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 hover-scale">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-chart-line text-purple-600"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Potential Profit</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($stats['potential_profit']); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Advanced Search and Filters -->
<div class="bg-white rounded-lg shadow mb-6 p-4">
    <form method="GET" class="space-y-4">
        <!-- Main Search Row -->
        <div class="flex flex-col lg:flex-row gap-4">
            <div class="flex-1">
                <div class="relative">
                    <input type="text" name="search" id="searchInput" placeholder="Search products by name, supplier, or code..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                </div>
            </div>
            
            <div class="flex items-center space-x-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Sort By</label>
                    <select name="sort" id="sortSelect" 
                            class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="latest" <?php echo ($sort ?? 'latest') === 'latest' ? 'selected' : ''; ?>>
                            <i class="fas fa-sort-numeric-down-alt mr-1"></i>Latest
                        </option>
                        <option value="oldest" <?php echo ($sort ?? 'latest') === 'oldest' ? 'selected' : ''; ?>>
                            <i class="fas fa-sort-numeric-up-alt mr-1"></i>Oldest
                        </option>
                        <option value="name_asc" <?php echo ($sort ?? 'latest') === 'name_asc' ? 'selected' : ''; ?>>
                            <i class="fas fa-sort-alpha-down mr-1"></i>Name (A-Z)
                        </option>
                        <option value="name_desc" <?php echo ($sort ?? 'latest') === 'name_desc' ? 'selected' : ''; ?>>
                            <i class="fas fa-sort-alpha-up mr-1"></i>Name (Z-A)
                        </option>
                        <option value="price_low" <?php echo ($sort ?? 'latest') === 'price_low' ? 'selected' : ''; ?>>
                            <i class="fas fa-sort-amount-down mr-1"></i>Price (Low-High)
                        </option>
                        <option value="price_high" <?php echo ($sort ?? 'latest') === 'price_high' ? 'selected' : ''; ?>>
                            <i class="fas fa-sort-amount-up mr-1"></i>Price (High-Low)
                        </option>
                        <option value="stock_high" <?php echo ($sort ?? 'latest') === 'stock_high' ? 'selected' : ''; ?>>
                            <i class="fas fa-sort-numeric-down mr-1"></i>Stock (High-Low)
                        </option>
                        <option value="stock_low" <?php echo ($sort ?? 'latest') === 'stock_low' ? 'selected' : ''; ?>>
                            <i class="fas fa-sort-numeric-up mr-1"></i>Stock (Low-High)
                        </option>
                    </select>
                </div>
                
                <div class="flex items-end">
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                        <i class="fas fa-search mr-2"></i>Search
                    </button>
                    <?php if (!empty($search) || !empty($_GET['category']) || !empty($_GET['stock_status'])): ?>
                        <a href="products.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                            <i class="fas fa-times mr-2"></i>Clear
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Advanced Filters Row -->
        <div class="flex flex-wrap gap-4 pt-2 border-t border-gray-200">
            <div class="flex-1 min-w-48">
                <label class="block text-sm font-medium text-gray-700 mb-1">Category Filter</label>
                <select name="category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category); ?>" 
                                <?php echo ($_GET['category'] ?? '') === $category ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="min-w-48">
                <label class="block text-sm font-medium text-gray-700 mb-1">Stock Status</label>
                <select name="stock_status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Stock</option>
                    <option value="in_stock" <?php echo ($_GET['stock_status'] ?? '') === 'in_stock' ? 'selected' : ''; ?>>
                        <i class="fas fa-check-circle mr-1"></i>In Stock
                    </option>
                    <option value="low_stock" <?php echo ($_GET['stock_status'] ?? '') === 'low_stock' ? 'selected' : ''; ?>>
                        <i class="fas fa-exclamation-triangle mr-1"></i>Low Stock
                    </option>
                    <option value="out_of_stock" <?php echo ($_GET['stock_status'] ?? '') === 'out_of_stock' ? 'selected' : ''; ?>>
                        <i class="fas fa-times-circle mr-1"></i>Out of Stock
                    </option>
                </select>
            </div>
            
            <div class="min-w-48">
                <label class="block text-sm font-medium text-gray-700 mb-1">Price Range</label>
                <select name="price_range" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Prices</option>
                    <option value="0_50" <?php echo ($_GET['price_range'] ?? '') === '0_50' ? 'selected' : ''; ?>>
                        $0 - $50
                    </option>
                    <option value="50_100" <?php echo ($_GET['price_range'] ?? '') === '50_100' ? 'selected' : ''; ?>>
                        $50 - $100
                    </option>
                    <option value="100_500" <?php echo ($_GET['price_range'] ?? '') === '100_500' ? 'selected' : ''; ?>>
                        $100 - $500
                    </option>
                    <option value="500_plus" <?php echo ($_GET['price_range'] ?? '') === '500_plus' ? 'selected' : ''; ?>>
                        $500+
                    </option>
                </select>
            </div>
        </div>
    </form>
</div>

<!-- Action Bar -->
<div class="bg-white rounded-lg shadow mb-4 p-4">
    <div class="flex flex-col sm:flex-row justify-between items-center gap-4">
        <div class="flex items-center space-x-3">
            <input type="checkbox" id="selectAll" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
            <label for="selectAll" class="text-sm text-gray-700">Select All</label>
            
            <div class="flex space-x-2">
                <button onclick="bulkAction('export')" class="px-3 py-1 bg-green-600 text-white text-sm rounded hover:bg-green-700 transition">
                    <i class="fas fa-download mr-1"></i>Export
                </button>
                <button onclick="bulkAction('restock')" class="px-3 py-1 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 transition">
                    <i class="fas fa-plus mr-1"></i>Restock
                </button>
                <button onclick="bulkAction('delete')" class="px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700 transition">
                    <i class="fas fa-trash mr-1"></i>Delete
                </button>
            </div>
        </div>
        
        <div class="flex items-center space-x-3">
            <button onclick="toggleView()" class="px-3 py-1 bg-gray-600 text-white text-sm rounded hover:bg-gray-700 transition">
                <i class="fas fa-th mr-1"></i>Grid View
            </button>
            <button onclick="importProducts()" class="px-3 py-1 bg-purple-600 text-white text-sm rounded hover:bg-purple-700 transition">
                <i class="fas fa-upload mr-1"></i>Import
            </button>
            <button onclick="exportAllProducts()" class="px-3 py-1 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700 transition">
                <i class="fas fa-file-export mr-1"></i>Export All
            </button>
        </div>
    </div>
</div>

<!-- Products Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <table class="w-full divide-y divide-gray-200" id="productsTable">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    <input type="checkbox" id="selectAllTable" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cost Price</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sale Price</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Profit</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supplier</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php if (empty($products)): ?>
                <tr>
                    <td colspan="11" class="px-6 py-12 text-center text-gray-500">
                        <i class="fas fa-box-open text-4xl mb-3"></i>
                        <p>No products found</p>
                        <p class="text-sm text-gray-400 mt-2">Try adjusting your filters or <a href="products.php?action=create" class="text-blue-600 hover:text-blue-500">add a new product</a></p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <tr class="hover:bg-gray-50 transition product-row" data-id="<?php echo $product['id']; ?>">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <input type="checkbox" class="product-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500" 
                                   value="<?php echo $product['id']; ?>">
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($product['image']): ?>
                                <img src="../assets/images/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     class="w-12 h-12 object-cover rounded-lg cursor-pointer hover:scale-110 transition"
                                     onclick="showImageModal('<?php echo htmlspecialchars($product['image']); ?>', '<?php echo htmlspecialchars($product['name']); ?>')">
                            <?php else: ?>
                                <div class="w-12 h-12 bg-gray-200 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-image text-gray-400"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            <span class="font-mono"><?php echo htmlspecialchars($product['product_code']); ?></span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></div>
                            <?php if (!empty($product['description'])): ?>
                                <div class="text-xs text-gray-500 mt-1 truncate max-w-xs" title="<?php echo htmlspecialchars($product['description']); ?>">
                                    <?php echo htmlspecialchars(substr($product['description'], 0, 50)) . '...'; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <span class="px-2 py-1 bg-gray-100 rounded-full text-xs">
                                <?php echo htmlspecialchars($product['category'] ?? 'N/A'); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center space-x-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $product['stock'] <= $product['low_stock_threshold'] ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'; ?>">
                                    <?php echo $product['stock']; ?>
                                </span>
                                <?php if ($product['stock'] <= $product['low_stock_threshold']): ?>
                                    <i class="fas fa-exclamation-triangle text-yellow-500 text-xs" title="Low Stock"></i>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php echo formatCurrency($product['cost_price']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <?php echo formatCurrency($product['sale_price']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            <?php 
                            $profit = $product['sale_price'] - $product['cost_price'];
                            $profitPercent = $product['cost_price'] > 0 ? ($profit / $product['cost_price'] * 100) : 0;
                            ?>
                            <div class="flex items-center space-x-1">
                                <span class="<?php echo $profit >= 0 ? 'text-green-600' : 'text-red-600'; ?> font-medium">
                                    <?php echo formatCurrency($profit); ?>
                                </span>
                                <span class="text-xs text-gray-500">
                                    (<?php echo number_format($profitPercent, 1); ?>%)
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php echo htmlspecialchars($product['supplier_name'] ?? 'N/A'); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <button onclick="quickView(<?php echo $product['id']; ?>)" 
                                        class="text-blue-600 hover:text-blue-900" title="Quick View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" 
                                   class="text-green-600 hover:text-green-900" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button onclick="quickRestock(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')" 
                                        class="text-purple-600 hover:text-purple-900" title="Quick Restock">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <button onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')" 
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
    
    <!-- Simple Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="bg-white px-4 py-4 flex items-center justify-between border-t border-gray-200">
            <div class="flex items-center space-x-4">
                <!-- Back Button -->
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort ?? 'latest'); ?>" 
                       class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i>Back
                    </a>
                <?php else: ?>
                    <button disabled class="px-4 py-2 bg-gray-100 text-gray-400 rounded-lg cursor-not-allowed flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i>Back
                    </button>
                <?php endif; ?>
                
                <!-- Page Info -->
                <span class="text-sm text-gray-600 font-medium">
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </span>
                
                <!-- Next Button -->
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort ?? 'latest'); ?>" 
                       class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
                        Next<i class="fas fa-arrow-right ml-2"></i>
                    </a>
                <?php else: ?>
                    <button disabled class="px-4 py-2 bg-gray-100 text-gray-400 rounded-lg cursor-not-allowed flex items-center">
                        Next<i class="fas fa-arrow-right ml-2"></i>
                    </button>
                <?php endif; ?>
            </div>
            
            <!-- Results Info -->
            <div class="text-sm text-gray-600">
                Showing <?php echo (($page - 1) * 10) + 1; ?>-<?php echo min($page * 10, $total); ?> of <?php echo $total; ?> products
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Global variables
let selectedProducts = [];
let currentView = 'table';

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    initializeEventListeners();
    updateSelectedCount();
});

// Initialize event listeners
function initializeEventListeners() {
    // Select all functionality
    const selectAll = document.getElementById('selectAll');
    const selectAllTable = document.getElementById('selectAllTable');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.product-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateSelectedCount();
        });
    }
    
    if (selectAllTable) {
        selectAllTable.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.product-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateSelectedCount();
        });
    }
    
    // Individual checkboxes
    document.querySelectorAll('.product-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedCount);
    });
    
    // Real-time search
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();
            
            if (query.length >= 2 || query.length === 0) {
                searchTimeout = setTimeout(() => {
                    performSearch(query);
                }, 300);
            }
        });
    }
    
    // Sort change
    const sortSelect = document.getElementById('sortSelect');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            performSearch(searchInput.value.trim());
        });
    }
}

// Update selected products count
function updateSelectedCount() {
    const checkboxes = document.querySelectorAll('.product-checkbox:checked');
    selectedProducts = Array.from(checkboxes).map(cb => cb.value);
    
    // Update select all checkbox state
    const allCheckboxes = document.querySelectorAll('.product-checkbox');
    const selectAll = document.getElementById('selectAll');
    const selectAllTable = document.getElementById('selectAllTable');
    
    if (selectAll) {
        selectAll.checked = allCheckboxes.length > 0 && checkboxes.length === allCheckboxes.length;
    }
    if (selectAllTable) {
        selectAllTable.checked = allCheckboxes.length > 0 && checkboxes.length === allCheckboxes.length;
    }
    
    // Update action buttons state
    updateActionButtons();
}

// Update action buttons based on selection
function updateActionButtons() {
    const hasSelection = selectedProducts.length > 0;
    const bulkButtons = document.querySelectorAll('[onclick^="bulkAction"]');
    
    bulkButtons.forEach(button => {
        button.disabled = !hasSelection;
        button.classList.toggle('opacity-50', !hasSelection);
        button.classList.toggle('cursor-not-allowed', !hasSelection);
    });
}

// Bulk actions
function bulkAction(action) {
    if (selectedProducts.length === 0) {
        showToast('Please select at least one product', 'error');
        return;
    }
    
    switch(action) {
        case 'export':
            exportSelectedProducts();
            break;
        case 'restock':
            bulkRestock();
            break;
        case 'delete':
            bulkDelete();
            break;
    }
}

// Export selected products
function exportSelectedProducts() {
    showLoading();
    
    fetch(`products.php?action=export&ids=${selectedProducts.join(',')}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.blob())
    .then(blob => {
        hideLoading();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `products_export_${new Date().toISOString().split('T')[0]}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
        showToast('Products exported successfully', 'success');
    })
    .catch(error => {
        hideLoading();
        showToast('Export failed', 'error');
    });
}

// Bulk restock
function bulkRestock() {
    const modal = createBulkRestockModal();
    document.body.appendChild(modal);
}

function createBulkRestockModal() {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4">Bulk Restock</h3>
            <p class="text-gray-600 mb-4">Add stock to ${selectedProducts.length} selected products</p>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity to Add</label>
                <input type="number" id="bulkRestockQuantity" min="1" value="10" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Note (Optional)</label>
                <textarea id="bulkRestockNote" rows="2" 
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            <div class="flex justify-end space-x-3">
                <button onclick="this.closest('.fixed').remove()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button onclick="confirmBulkRestock()" 
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Restock Products
                </button>
            </div>
        </div>
    `;
    return modal;
}

function confirmBulkRestock() {
    const quantity = document.getElementById('bulkRestockQuantity').value;
    const note = document.getElementById('bulkRestockNote').value;
    
    if (!quantity || quantity <= 0) {
        showToast('Please enter a valid quantity', 'error');
        return;
    }
    
    showLoading();
    
    fetch('products.php?action=bulk_restock', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            product_ids: selectedProducts,
            quantity: quantity,
            note: note
        })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        document.querySelector('.fixed').remove();
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Restock failed', 'error');
    });
}

// Bulk delete
function bulkDelete() {
    const count = selectedProducts.length;
    showConfirmModal(
        'Delete Multiple Products',
        `Are you sure you want to delete ${count} selected product(s)? This action cannot be undone.`,
        function() {
            showLoading();
            
            fetch('products.php?action=bulk_delete', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    product_ids: selectedProducts
                })
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showToast(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showToast('Delete failed', 'error');
            });
        }
    );
}

// Quick view
function quickView(productId) {
    showLoading();
    
    fetch(`products.php?action=quick_view&id=${productId}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        hideLoading();
        if (data.success) {
            showQuickViewModal(data.product);
        } else {
            showToast(data.message || 'Failed to load product details', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to load product details: ' + error.message, 'error');
    });
}

function showQuickViewModal(product) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-start mb-4">
                <h3 class="text-xl font-semibold">Product Details</h3>
                <button onclick="this.closest('.fixed').remove()" 
                        class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    ${product.image ? 
                        `<img src="../assets/images/products/${product.image}" alt="${product.name}" 
                         class="w-full h-48 object-cover rounded-lg">` :
                        `<div class="w-full h-48 bg-gray-200 rounded-lg flex items-center justify-center">
                            <i class="fas fa-image text-gray-400 text-4xl"></i>
                        </div>`
                    }
                </div>
                
                <div class="space-y-3">
                    <div>
                        <label class="text-sm font-medium text-gray-700">Product Code</label>
                        <p class="font-mono text-gray-900">${product.product_code}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700">Name</label>
                        <p class="font-semibold text-gray-900">${product.name}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700">Category</label>
                        <p class="text-gray-900">${product.category || 'N/A'}</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700">Stock</label>
                        <div class="flex items-center space-x-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${product.stock <= product.low_stock_threshold ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'}">
                                ${product.stock} units
                            </span>
                            ${product.stock <= product.low_stock_threshold ? 
                                '<i class="fas fa-exclamation-triangle text-yellow-500"></i>' : ''
                            }
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                <div class="bg-gray-50 p-4 rounded-lg">
                    <label class="text-sm font-medium text-gray-700">Cost Price</label>
                    <p class="text-lg font-bold text-gray-900">${formatCurrency(product.cost_price)}</p>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <label class="text-sm font-medium text-gray-700">Sale Price</label>
                    <p class="text-lg font-bold text-green-600">${formatCurrency(product.sale_price)}</p>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg">
                    <label class="text-sm font-medium text-gray-700">Profit</label>
                    <p class="text-lg font-bold text-blue-600">${formatCurrency(product.sale_price - product.cost_price)}</p>
                </div>
            </div>
            
            ${product.description ? `
                <div class="mt-6">
                    <label class="text-sm font-medium text-gray-700">Description</label>
                    <p class="text-gray-900 mt-1">${product.description}</p>
                </div>
            ` : ''}
            
            <div class="flex justify-end space-x-3 mt-6">
                <a href="products.php?action=edit&id=${product.id}" 
                   class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-edit mr-2"></i>Edit Product
                </a>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

// Quick restock
function quickRestock(productId, productName) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4">Quick Restock</h3>
            <p class="text-gray-600 mb-4">Add stock to: <strong>${productName}</strong></p>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity to Add</label>
                <input type="number" id="quickRestockQuantity" min="1" value="10" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Note (Optional)</label>
                <textarea id="quickRestockNote" rows="2" 
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>
            <div class="flex justify-end space-x-3">
                <button onclick="this.closest('.fixed').remove()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button onclick="confirmQuickRestock(${productId})" 
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Add Stock
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function confirmQuickRestock(productId) {
    const quantity = document.getElementById('quickRestockQuantity').value;
    const note = document.getElementById('quickRestockNote').value;
    
    if (!quantity || quantity <= 0) {
        showToast('Please enter a valid quantity', 'error');
        return;
    }
    
    showLoading();
    
    fetch('products.php?action=quick_restock', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: quantity,
            note: note
        })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        document.querySelector('.fixed').remove();
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Restock failed', 'error');
    });
}

// Image modal
function showImageModal(imagePath, productName) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-75 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="relative max-w-4xl max-h-[90vh] mx-4">
            <button onclick="this.closest('.fixed').remove()" 
                    class="absolute top-4 right-4 text-white bg-black bg-opacity-50 rounded-full w-10 h-10 flex items-center justify-center hover:bg-opacity-75 transition">
                <i class="fas fa-times"></i>
            </button>
            <img src="../assets/images/products/${imagePath}" 
                 alt="${productName}" 
                 class="max-w-full max-h-full object-contain rounded-lg">
            <div class="absolute bottom-4 left-4 right-4 text-white bg-black bg-opacity-50 rounded-lg p-3">
                <p class="font-semibold">${productName}</p>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Close on background click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// Toggle view (table/grid)
function toggleView() {
    currentView = currentView === 'table' ? 'grid' : 'table';
    
    if (currentView === 'grid') {
        showGridView();
    } else {
        showTableView();
    }
}

function showGridView() {
    // This would require additional HTML structure for grid view
    showToast('Grid view coming soon!', 'info');
}

// Import products
function importProducts() {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4">Import Products</h3>
            <p class="text-gray-600 mb-4">Upload a CSV file with product data</p>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">CSV File</label>
                <input type="file" id="importFile" accept=".csv" 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-xs text-gray-500 mt-1">File should contain: name, category, cost_price, sale_price, stock</p>
            </div>
            <div class="flex justify-end space-x-3">
                <button onclick="this.closest('.fixed').remove()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button onclick="confirmImport()" 
                        class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition">
                    Import
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function confirmImport() {
    const fileInput = document.getElementById('importFile');
    const file = fileInput.files[0];
    
    if (!file) {
        showToast('Please select a file', 'error');
        return;
    }
    
    if (!file.name.endsWith('.csv')) {
        showToast('Please select a CSV file', 'error');
        return;
    }
    
    const formData = new FormData();
    formData.append('import_file', file);
    
    showLoading();
    
    fetch('products.php?action=import', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        document.querySelector('.fixed').remove();
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Import failed', 'error');
    });
}

// Export all products
function exportAllProducts() {
    showLoading();
    
    fetch('products.php?action=export_all', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.blob())
    .then(blob => {
        hideLoading();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `all_products_${new Date().toISOString().split('T')[0]}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
        showToast('All products exported successfully', 'success');
    })
    .catch(error => {
        hideLoading();
        showToast('Export failed', 'error');
    });
}

// Search functionality
let searchTimeout;
function performSearch(query) {
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.delete('page');
    currentUrl.searchParams.set('search', query);
    currentUrl.searchParams.set('sort', document.getElementById('sortSelect').value);
    
    // Add filter parameters
    const category = document.querySelector('select[name="category"]').value;
    const stockStatus = document.querySelector('select[name="stock_status"]').value;
    const priceRange = document.querySelector('select[name="price_range"]').value;
    
    if (category) currentUrl.searchParams.set('category', category);
    if (stockStatus) currentUrl.searchParams.set('stock_status', stockStatus);
    if (priceRange) currentUrl.searchParams.set('price_range', priceRange);
    
    window.location.href = currentUrl.toString();
}

// Delete product (existing function)
function deleteProduct(id, name) {
    showConfirmModal(
        'Delete Product',
        `Are you sure you want to delete "${name}"? This action cannot be undone.`,
        function() {
            showLoading();
            fetch(`products.php?action=delete&id=${id}`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showToast(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message, 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showToast('An error occurred', 'error');
            });
        }
    );
}

// Utility functions
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-PK', {
        style: 'currency',
        currency: 'PKR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(amount);
}

// Category management
function manageCategories() {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-start mb-4">
                <h3 class="text-xl font-semibold">Manage Categories</h3>
                <button onclick="this.closest('.fixed').remove()" 
                        class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Add New Category -->
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h4 class="font-semibold mb-3">Add New Category</h4>
                    <div class="space-y-3">
                        <input type="text" id="newCategoryName" placeholder="Enter category name" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button onclick="addCategory()" 
                                class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-plus mr-2"></i>Add Category
                        </button>
                    </div>
                </div>
                
                <!-- Existing Categories -->
                <div class="bg-gray-50 p-4 rounded-lg">
                    <h4 class="font-semibold mb-3">Existing Categories</h4>
                    <div id="categoriesList" class="space-y-2 max-h-64 overflow-y-auto">
                        <!-- Categories will be loaded here -->
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end mt-6">
                <button onclick="this.closest('.fixed').remove()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Close
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Load existing categories
    loadCategories();
}

function addCategory() {
    const categoryName = document.getElementById('newCategoryName').value.trim();
    
    if (!categoryName) {
        showToast('Please enter a category name', 'error');
        return;
    }
    
    showLoading();
    
    fetch('products.php?action=add_category', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            name: categoryName
        })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            showToast(data.message, 'success');
            document.getElementById('newCategoryName').value = '';
            loadCategories();
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to add category', 'error');
    });
}

function loadCategories() {
    showLoading();
    
    fetch('products.php?action=get_categories', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            displayCategories(data.categories);
        } else {
            showToast('Failed to load categories', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to load categories', 'error');
    });
}

function displayCategories(categories) {
    const categoriesList = document.getElementById('categoriesList');
    
    if (categories.length === 0) {
        categoriesList.innerHTML = '<p class="text-gray-500 text-sm">No categories found</p>';
        return;
    }
    
    categoriesList.innerHTML = categories.map(category => `
        <div class="flex items-center justify-between p-2 bg-white rounded border border-gray-200">
            <span class="text-sm font-medium">${category.name}</span>
            <div class="flex space-x-2">
                <button onclick="editCategory(${category.id}, '${category.name}')" 
                        class="text-blue-600 hover:text-blue-800 text-sm">
                    <i class="fas fa-edit"></i>
                </button>
                <button onclick="deleteCategory(${category.id}, '${category.name}')" 
                        class="text-red-600 hover:text-red-800 text-sm">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `).join('');
}

function editCategory(id, name) {
    const newName = prompt('Edit category name:', name);
    
    if (newName && newName !== name) {
        showLoading();
        
        fetch('products.php?action=update_category', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                id: id,
                name: newName
            })
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                showToast(data.message, 'success');
                loadCategories();
            } else {
                showToast(data.message, 'error');
            }
        })
        .catch(error => {
            hideLoading();
            showToast('Failed to update category', 'error');
        });
    }
}

function deleteCategory(id, name) {
    if (!confirm(`Are you sure you want to delete the category "${name}"? This will affect products using this category.`)) {
        return;
    }
    
    showLoading();
    
    fetch('products.php?action=delete_category', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            id: id
        })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            showToast(data.message, 'success');
            loadCategories();
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to delete category', 'error');
    });
}

function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 px-4 py-2 rounded-lg text-white font-medium z-50 ${
        type === 'success' ? 'bg-green-600' : 
        type === 'error' ? 'bg-red-600' : 
        'bg-blue-600'
    }`;
    toast.innerHTML = `
        <div class="flex items-center space-x-2">
            <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation' : 'info'}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

function showLoading() {
    const existingLoader = document.querySelector('.loading-overlay');
    if (existingLoader) return;
    
    const loader = document.createElement('div');
    loader.className = 'loading-overlay fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    loader.innerHTML = `
        <div class="bg-white rounded-lg p-6 flex items-center space-x-3">
            <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600"></div>
            <span class="text-gray-700">Loading...</span>
        </div>
    `;
    
    document.body.appendChild(loader);
}

function hideLoading() {
    const loader = document.querySelector('.loading-overlay');
    if (loader) {
        loader.remove();
    }
}

function showConfirmModal(title, message, onConfirm) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center';
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
            <h3 class="text-lg font-semibold mb-4">${title}</h3>
            <p class="text-gray-600 mb-6">${message}</p>
            <div class="flex justify-end space-x-3">
                <button onclick="this.closest('.fixed').remove()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button onclick="confirmAction()" 
                        class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                    Confirm
                </button>
            </div>
        </div>
    `;
    
    window.confirmAction = function() {
        onConfirm();
        modal.remove();
        delete window.confirmAction;
    };
    
    document.body.appendChild(modal);
}
</script>

<?php
$content = ob_get_clean();
$layoutPath = __DIR__ . '/../layouts/main.php';
include $layoutPath;
?>
