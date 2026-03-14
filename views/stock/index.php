<?php
$title = 'Stock Management';
$pageTitle = 'Stock Management';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between relative z-10">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-primary relative z-10">Stock Management</h1>
        <p class="text-secondary mt-1 relative z-10">Manage your inventory and track stock levels</p>
    </div>
    <div class="mt-4 sm:mt-0 flex space-x-3">
        <a href="stock.php?action=low_stock_report" class="px-4 py-2 bg-gradient-to-r from-cyan-500 to-blue-600 text-white rounded-lg hover:from-cyan-600 hover:to-blue-700 transition flex items-center neon-pulse">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            Low Stock Report
        </a>
        <a href="stock.php?action=stock_value" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition flex items-center">
            <i class="fas fa-chart-line mr-2"></i>
            Stock Value
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="glass-card rounded-lg p-6 hover-glow">
        <div class="flex items-center">
            <div class="p-3 bg-gradient-to-br from-blue-500 to-blue-600 rounded-full neon-border">
                <i class="fas fa-box text-white text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-secondary">Total Products</p>
                <p class="text-2xl font-bold text-primary"><?php echo $stats['total_products']; ?></p>
                <p class="text-xs text-secondary">In catalog</p>
            </div>
        </div>
    </div>
    
    <div class="glass-card rounded-lg p-6 hover-glow">
        <div class="flex items-center">
            <div class="p-3 bg-gradient-to-br from-green-500 to-green-600 rounded-full neon-border">
                <i class="fas fa-warehouse text-white text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-secondary">Total Stock</p>
                <p class="text-2xl font-bold text-primary"><?php echo $stats['total_stock']; ?></p>
                <p class="text-xs text-secondary">Units available</p>
            </div>
        </div>
    </div>
    
    <div class="glass-card rounded-lg p-6 hover-glow">
        <div class="flex items-center">
            <div class="p-3 bg-gradient-to-br from-cyan-500 to-blue-600 rounded-full neon-border">
                <i class="fas fa-exclamation-triangle text-white text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-secondary">Low Stock Items</p>
                <p class="text-2xl font-bold text-cyan-400"><?php echo $stats['low_stock_count']; ?></p>
                <p class="text-xs text-secondary">Need attention</p>
            </div>
        </div>
    </div>
    
    <div class="glass-card rounded-lg p-6 hover-glow">
        <div class="flex items-center">
            <div class="p-3 bg-gradient-to-br from-purple-500 to-purple-600 rounded-full neon-border">
                <i class="fas fa-coins text-white text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-secondary">Stock Value</p>
                <p class="text-2xl font-bold text-primary"><?php echo formatCurrency($stats['total_stock_value']); ?></p>
                <p class="text-xs text-secondary">Total value</p>
            </div>
        </div>
    </div>
</div>

<!-- Search and Filters -->
<div class="glass-card rounded-lg p-4 mb-6">
    <form method="GET" class="flex flex-col lg:flex-row gap-4">
        <div class="flex-1">
            <div class="relative">
                <input type="text" name="search" placeholder="Search products..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       class="w-full pl-10 pr-4 py-2 bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-400 text-primary placeholder-secondary">
                <i class="fas fa-search absolute left-3 top-3 text-secondary"></i>
            </div>
        </div>
        
        <div class="flex items-center space-x-2">
            <input type="number" name="threshold" placeholder="Low stock threshold" min="0"
                   value="<?php echo htmlspecialchars($threshold); ?>"
                   class="px-3 py-2 bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-400 text-primary placeholder-secondary">
            <button type="submit" class="px-4 py-2 bg-gradient-to-r from-blue-500 to-cyan-400 text-white rounded-lg hover:from-blue-600 hover:to-cyan-500 transition neon-pulse">
                <i class="fas fa-filter mr-2"></i>Filter
            </button>
        </div>
        
        <?php if (!empty($search) || !empty($threshold)): ?>
            <a href="stock.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-times mr-2"></i>Clear
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- Products Table -->
<div class="glass-card rounded-lg">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="table-header">
                    <th class="px-6 py-3 text-left text-xs font-medium text-accent uppercase tracking-wider">Product</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-accent uppercase tracking-wider">Code</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-accent uppercase tracking-wider">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-accent uppercase tracking-wider">Stock</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-accent uppercase tracking-wider">Threshold</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-accent uppercase tracking-wider">Value</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-accent uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-secondary">
                            <i class="fas fa-warehouse text-4xl mb-3"></i>
                            <p class="text-lg">No products found</p>
                            <p class="text-sm">Try adjusting your search criteria</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <?php if ($product['image']): ?>
                                        <img src="../assets/images/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             class="w-12 h-12 object-cover rounded-lg">
                                    <?php else: ?>
                                        <div class="w-12 h-12 bg-gray-200 dark:bg-gray-600 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-box text-gray-400 dark:text-gray-400"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-primary"><?php echo htmlspecialchars($product['name']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-secondary">
                                <?php echo htmlspecialchars($product['product_code']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-secondary">
                                <?php echo htmlspecialchars($product['category'] ?? 'N/A'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $product['stock'] <= $product['low_stock_threshold'] ? 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900 dark:text-cyan-200 border border-cyan-300' : 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 border border-green-300'; ?>">
                                    <?php echo $product['stock']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-secondary">
                                <?php echo $product['low_stock_threshold']; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-primary">
                                <?php echo formatCurrency($product['stock'] * $product['sale_price']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <button onclick="showRestockModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['stock']; ?>)" 
                                            class="text-green-400 hover:text-green-300 neon-pulse" title="Restock">
                                        <i class="fas fa-plus-circle"></i>
                                    </button>
                                    <button onclick="showAdjustModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['stock']; ?>)" 
                                            class="text-cyan-400 hover:text-cyan-300 neon-pulse" title="Adjust Stock">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="showHistoryModal(<?php echo $product['id']; ?>)" 
                                            class="text-purple-400 hover:text-purple-300 neon-pulse" title="View History">
                                        <i class="fas fa-history"></i>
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
    <?php if ($total_pages > 1): ?>
        <div class="bg-transparent px-4 py-3 flex items-center justify-between border-t border-gray-200 dark:border-gray-700">
            <div class="flex-1 flex justify-between sm:hidden">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&threshold=<?php echo urlencode($threshold); ?>" 
                       class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Previous
                    </a>
                <?php endif; ?>
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&threshold=<?php echo urlencode($threshold); ?>" 
                       class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Next
                    </a>
                <?php endif; ?>
            </div>
            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm text-secondary">
                        Showing <span class="font-medium text-primary"><?php echo (($page - 1) * 10) + 1; ?></span> to 
                        <span class="font-medium text-primary"><?php echo min($page * 10, $total); ?></span> of 
                        <span class="font-medium text-primary"><?php echo $total; ?></span> results
                    </p>
                </div>
                <div>
                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&threshold=<?php echo urlencode($threshold); ?>" 
                               class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&threshold=<?php echo urlencode($threshold); ?>" 
                               class="relative inline-flex items-center px-4 py-2 border text-sm font-medium <?php echo $i == $page ? 'z-10 bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&threshold=<?php echo urlencode($threshold); ?>" 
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

<!-- Restock Modal -->
<div id="restockModal" class="fixed inset-0 bg-black bg-opacity-50 z-[9999] hidden flex items-center justify-center">
    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 max-w-md w-full mx-4 relative z-[10000] shadow-2xl">
        <h3 class="text-lg font-semibold mb-4">Restock Product</h3>
        <form id="restockForm" class="space-y-4">
            <input type="hidden" id="restockProductId" name="product_id">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product</label>
                <input type="text" id="restockProductName" readonly
                       class="w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-lg">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Current Stock</label>
                <input type="text" id="restockCurrentStock" readonly
                       class="w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-lg">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity to Add</label>
                <input type="number" name="quantity" min="1" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeRestockModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                    Restock
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Adjust Stock Modal -->
<div id="adjustModal" class="fixed inset-0 bg-black bg-opacity-50 z-[9999] hidden flex items-center justify-center">
    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 max-w-md w-full mx-4 relative z-[10000] shadow-2xl">
        <h3 class="text-lg font-semibold mb-4">Adjust Stock</h3>
        <form id="adjustForm" class="space-y-4">
            <input type="hidden" id="adjustProductId" name="product_id">
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product</label>
                <input type="text" id="adjustProductName" readonly
                       class="w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-lg">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Current Stock</label>
                <input type="text" id="adjustCurrentStock" readonly
                       class="w-full px-3 py-2 bg-gray-100 border border-gray-300 rounded-lg">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Adjustment Type</label>
                <select name="type" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="add">Add Stock</option>
                    <option value="subtract">Subtract Stock</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                <input type="number" name="quantity" min="1" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeAdjustModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Adjust
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Stock History Modal -->
<div id="historyModal" class="fixed inset-0 bg-black bg-opacity-50 z-[9999] hidden flex items-center justify-center">
    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 max-w-2xl w-full mx-4 max-h-96 overflow-y-auto relative z-[10000] shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold">Stock History</h3>
            <button onclick="closeHistoryModal()" class="text-gray-500 hover:text-gray-700">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="historyContent">
            <div class="text-center text-gray-500 py-8">
                <i class="fas fa-spinner fa-spin text-2xl mb-3"></i>
                <p>Loading history...</p>
            </div>
        </div>
    </div>
</div>

<script>
// JavaScript formatDate function
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function showRestockModal(productId, productName, currentStock) {
    document.getElementById('restockProductId').value = productId;
    document.getElementById('restockProductName').value = productName;
    document.getElementById('restockCurrentStock').value = currentStock;
    document.getElementById('restockModal').classList.remove('hidden');
}

function closeRestockModal() {
    document.getElementById('restockModal').classList.add('hidden');
    document.getElementById('restockForm').reset();
}

function showAdjustModal(productId, productName, currentStock) {
    document.getElementById('adjustProductId').value = productId;
    document.getElementById('adjustProductName').value = productName;
    document.getElementById('adjustCurrentStock').value = currentStock;
    document.getElementById('adjustModal').classList.remove('hidden');
}

function closeAdjustModal() {
    document.getElementById('adjustModal').classList.add('hidden');
    document.getElementById('adjustForm').reset();
}

function showHistoryModal(productId) {
    document.getElementById('historyModal').classList.remove('hidden');
    
    showLoading();
    fetch(`stock.php?action=history&product_id=${productId}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            displayHistory(data.product, data.logs);
        } else {
            document.getElementById('historyContent').innerHTML = `
                <div class="text-center text-red-500 py-8">
                    <i class="fas fa-exclamation-triangle text-2xl mb-3"></i>
                    <p>${data.message}</p>
                </div>
            `;
        }
    })
    .catch(error => {
        hideLoading();
        document.getElementById('historyContent').innerHTML = `
            <div class="text-center text-red-500 py-8">
                <i class="fas fa-exclamation-triangle text-2xl mb-3"></i>
                <p>Failed to load history</p>
            </div>
        `;
    });
}

function closeHistoryModal() {
    document.getElementById('historyModal').classList.add('hidden');
}

function displayHistory(product, logs) {
    let html = `
        <div class="mb-4 p-3 bg-gray-50 rounded-lg">
            <div class="font-medium">${product.name}</div>
            <div class="text-sm text-gray-500">${product.product_code}</div>
            <div class="text-sm text-gray-600">Current Stock: <span class="font-semibold">${product.stock}</span></div>
        </div>
    `;
    
    if (logs.length === 0) {
        html += `
            <div class="text-center text-gray-500 py-8">
                <i class="fas fa-history text-2xl mb-3"></i>
                <p>No stock history available</p>
            </div>
        `;
    } else {
        html += `
            <div class="space-y-2">
                ${logs.map(log => `
                    <div class="flex items-center justify-between p-3 border border-gray-200 rounded-lg">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center ${log.type === 'restock' ? 'bg-green-100' : 'bg-red-100'}">
                                <i class="fas ${log.type === 'restock' ? 'fa-plus text-green-600' : 'fa-minus text-red-600'} text-sm"></i>
                            </div>
                            <div>
                                <div class="font-medium">${log.type === 'restock' ? 'Stock Added' : 'Stock Sold'}</div>
                                <div class="text-sm text-gray-500">${formatDate(log.created_at)}</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="font-semibold ${log.type === 'restock' ? 'text-green-600' : 'text-red-600'}">
                                ${log.type === 'restock' ? '+' : '-'}${log.quantity}
                            </div>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    }
    
    document.getElementById('historyContent').innerHTML = html;
}

// Restock form submission
document.getElementById('restockForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    showLoading();
    const formData = new FormData(this);
    
    fetch('stock.php?action=restock', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            closeRestockModal();
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to restock product', 'error');
    });
});

// Adjust form submission
document.getElementById('adjustForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    showLoading();
    const formData = new FormData(this);
    
    fetch('stock.php?action=adjust', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            closeAdjustModal();
            showToast(data.message, 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast(data.message, 'error');
        }
    })
    .catch(error => {
        hideLoading();
        showToast('Failed to adjust stock', 'error');
    });
});
</script>

<?php
$content = ob_get_clean();
$layoutPath = __DIR__ . '/../layouts/main.php';
include $layoutPath;
?>
