<?php
$title = 'Stock Management';
$pageTitle = 'Stock Management';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Stock Management</h1>
        <p class="text-gray-600 mt-1">Manage your inventory and track stock levels</p>
    </div>
    <div class="mt-4 sm:mt-0 flex space-x-3">
        <a href="stock.php?action=low_stock_report" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition flex items-center">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            Low Stock Report
        </a>
        <a href="stock.php?action=stock_value" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center">
            <i class="fas fa-chart-line mr-2"></i>
            Stock Value
        </a>
        <button onclick="showBulkRestockModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
            <i class="fas fa-truck mr-2"></i>
            Bulk Restock
        </button>
    </div>
</div>

<!-- Enhanced Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-box text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Products</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['total_products']; ?></p>
                <p class="text-xs text-gray-500">In catalog</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-warehouse text-green-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Stock</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['total_stock']; ?></p>
                <p class="text-xs text-gray-500">Units available</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-red-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-red-100 rounded-full">
                <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Low Stock Items</p>
                <p class="text-2xl font-bold text-red-600"><?php echo $stats['low_stock_count']; ?></p>
                <p class="text-xs text-gray-500">Need attention</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-coins text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Stock Value</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($stats['total_stock_value']); ?></p>
                <p class="text-xs text-gray-500">Total value</p>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Search and Sort -->
<div class="bg-white rounded-lg shadow p-4 mb-6">
    <form method="GET" class="space-y-4">
        <div class="flex flex-col lg:flex-row gap-4">
            <div class="flex-1">
                <div class="relative">
                    <input type="text" name="search" placeholder="Search products by name, code, or category..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                </div>
            </div>
            
            <div class="flex gap-2">
                <select name="sort" onchange="this.form.submit()" 
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="name_asc" <?php echo ($_GET['sort'] ?? 'name_asc') === 'name_asc' ? 'selected' : ''; ?>>
                        <i class="fas fa-sort-alpha-down mr-1"></i>Name A-Z
                    </option>
                    <option value="name_desc" <?php echo ($_GET['sort'] ?? 'name_asc') === 'name_desc' ? 'selected' : ''; ?>>
                        <i class="fas fa-sort-alpha-up mr-1"></i>Name Z-A
                    </option>
                    <option value="stock_asc" <?php echo ($_GET['sort'] ?? 'name_asc') === 'stock_asc' ? 'selected' : ''; ?>>
                        <i class="fas fa-sort-numeric-down mr-1"></i>Stock Low-High
                    </option>
                    <option value="stock_desc" <?php echo ($_GET['sort'] ?? 'name_asc') === 'stock_desc' ? 'selected' : ''; ?>>
                        <i class="fas fa-sort-numeric-up mr-1"></i>Stock High-Low
                    </option>
                    <option value="value_desc" <?php echo ($_GET['sort'] ?? 'name_asc') === 'value_desc' ? 'selected' : ''; ?>>
                        <i class="fas fa-coins mr-1"></i>Value High-Low
                    </option>
                    <option value="value_asc" <?php echo ($_GET['sort'] ?? 'name_asc') === 'value_asc' ? 'selected' : ''; ?>>
                        <i class="fas fa-coins mr-1"></i>Value Low-High
                    </option>
                </select>
                
                <select name="stock_status" onchange="this.form.submit()" 
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="all" <?php echo ($_GET['stock_status'] ?? 'all') === 'all' ? 'selected' : ''; ?>>
                        <i class="fas fa-list mr-1"></i>All Stock
                    </option>
                    <option value="low" <?php echo ($_GET['stock_status'] ?? 'all') === 'low' ? 'selected' : ''; ?>>
                        <i class="fas fa-exclamation-triangle mr-1"></i>Low Stock
                    </option>
                    <option value="out" <?php echo ($_GET['stock_status'] ?? 'all') === 'out' ? 'selected' : ''; ?>>
                        <i class="fas fa-times-circle mr-1"></i>Out of Stock
                    </option>
                    <option value="normal" <?php echo ($_GET['stock_status'] ?? 'all') === 'normal' ? 'selected' : ''; ?>>
                        <i class="fas fa-check-circle mr-1"></i>Normal Stock
                    </option>
                </select>
                
                <input type="number" name="threshold" placeholder="Threshold" min="0"
                       value="<?php echo htmlspecialchars($threshold); ?>"
                       class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
                
                <?php if (!empty($search) || !empty($threshold) || isset($_GET['sort']) || isset($_GET['stock_status'])): ?>
                    <a href="stock.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                        <i class="fas fa-times mr-2"></i>Clear
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>
    
    <?php if (!empty($search) || !empty($threshold) || isset($_GET['stock_status'])): ?>
        <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                    <span class="text-blue-800">
                        <?php if (!empty($search)): ?>
                            Found <?php echo $total; ?> products matching "<?php echo htmlspecialchars($search); ?>"
                        <?php else: ?>
                            Showing <?php echo $total; ?> products
                        <?php endif; ?>
                        <?php if ($_GET['stock_status'] === 'low'): ?>
                            (Low Stock Only)
                        <?php elseif ($_GET['stock_status'] === 'out'): ?>
                            (Out of Stock Only)
                        <?php elseif ($_GET['stock_status'] === 'normal'): ?>
                            (Normal Stock Only)
                        <?php endif; ?>
                    </span>
                </div>
                <?php if (!empty($threshold)): ?>
                    <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded text-sm font-medium">
                        Threshold: <?php echo $threshold; ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Enhanced Products Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Threshold</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Value</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-warehouse text-4xl mb-3"></i>
                            <p class="text-lg">No products found</p>
                            <p class="text-sm">Try adjusting your search criteria</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <?php 
                        $stockLevel = $product['stock'];
                        $threshold = $product['low_stock_threshold'];
                        $isLowStock = $stockLevel <= $threshold;
                        $isOutOfStock = $stockLevel == 0;
                        $stockStatus = $isOutOfStock ? 'out' : ($isLowStock ? 'low' : 'normal');
                        
                        // Apply stock status filter
                        if (isset($_GET['stock_status']) && $_GET['stock_status'] !== 'all') {
                            if ($_GET['stock_status'] === 'low' && !$isLowStock) continue;
                            if ($_GET['stock_status'] === 'out' && !$isOutOfStock) continue;
                            if ($_GET['stock_status'] === 'normal' && $isLowStock) continue;
                        }
                        ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-150 <?php echo $isOutOfStock ? 'bg-red-50' : ($isLowStock ? 'bg-yellow-50' : ''); ?>">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <?php if ($product['image']): ?>
                                        <img src="assets/images/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             class="w-12 h-12 object-cover rounded-lg border border-gray-200">
                                    <?php else: ?>
                                        <div class="w-12 h-12 bg-gray-200 rounded-lg flex items-center justify-center border border-gray-300">
                                            <i class="fas fa-box text-gray-400"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                        <?php if ($isOutOfStock): ?>
                                            <span class="text-xs text-red-600 font-medium">Out of Stock</span>
                                        <?php elseif ($isLowStock): ?>
                                            <span class="text-xs text-yellow-600 font-medium">Low Stock</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <span class="font-mono"><?php echo htmlspecialchars($product['product_code']); ?></span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($product['category'] ?? 'N/A'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($isOutOfStock): ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 border border-red-300">
                                        <i class="fas fa-times-circle mr-1"></i>
                                        <?php echo $stockLevel; ?>
                                    </span>
                                <?php elseif ($isLowStock): ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 border border-yellow-300">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>
                                        <?php echo $stockLevel; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 border border-green-300">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        <?php echo $stockLevel; ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo $threshold; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                <?php echo formatCurrency($stockLevel * $product['sale_price']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ($isOutOfStock): ?>
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                        Critical
                                    </span>
                                <?php elseif ($isLowStock): ?>
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        Low Stock
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        Normal
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <button onclick="showRestockModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $stockLevel; ?>)" 
                                            class="text-green-600 hover:text-green-900 p-1 rounded hover:bg-green-50 transition-colors duration-150" 
                                            title="Restock">
                                        <i class="fas fa-plus-circle"></i>
                                    </button>
                                    <button onclick="showAdjustModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $stockLevel; ?>)" 
                                            class="text-blue-600 hover:text-blue-900 p-1 rounded hover:bg-blue-50 transition-colors duration-150" 
                                            title="Adjust Stock">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="showHistoryModal(<?php echo $product['id']; ?>)" 
                                            class="text-purple-600 hover:text-purple-900 p-1 rounded hover:bg-purple-50 transition-colors duration-150" 
                                            title="View History">
                                        <i class="fas fa-history"></i>
                                    </button>
                                    <?php if ($isLowStock): ?>
                                        <button onclick="showQuickRestockModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $threshold; ?>)" 
                                                class="text-orange-600 hover:text-orange-900 p-1 rounded hover:bg-orange-50 transition-colors duration-150" 
                                                title="Quick Restock to Threshold">
                                            <i class="fas fa-bolt"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Enhanced Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="bg-white px-4 py-3 border-t border-gray-200">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center space-x-2 text-sm text-gray-700">
                    <span>Showing <?php echo (($page - 1) * 10) + 1; ?> to <?php echo min($page * 10, $total); ?> of <?php echo $total; ?> products</span>
                    <?php if (!empty($search)): ?>
                        <span class="ml-2 text-blue-600">for "<?php echo htmlspecialchars($search); ?>"</span>
                    <?php endif; ?>
                </div>
                
                <div class="flex items-center space-x-2">
                    <?php if ($page > 1): ?>
                        <button onclick="window.location.href='?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&threshold=<?php echo urlencode($threshold); ?>&sort=<?php echo urlencode($_GET['sort'] ?? ''); ?>&stock_status=<?php echo urlencode($_GET['stock_status'] ?? ''); ?>'" 
                               class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition flex items-center">
                            <i class="fas fa-chevron-left mr-1"></i>
                            Previous
                        </button>
                    <?php endif; ?>
                    
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    for ($i = $start_page; $i <= $end_page; $i++): 
                    ?>
                        <?php if ($i == $page): ?>
                            <button class="px-3 py-2 bg-blue-600 text-white rounded-md text-sm font-medium transition">
                                <?php echo $i; ?>
                            </button>
                        <?php else: ?>
                            <button onclick="window.location.href='?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&threshold=<?php echo urlencode($threshold); ?>&sort=<?php echo urlencode($_GET['sort'] ?? ''); ?>&stock_status=<?php echo urlencode($_GET['stock_status'] ?? ''); ?>'" 
                                   class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition">
                                <?php echo $i; ?>
                            </button>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <button onclick="window.location.href='?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&threshold=<?php echo urlencode($threshold); ?>&sort=<?php echo urlencode($_GET['sort'] ?? ''); ?>&stock_status=<?php echo urlencode($_GET['stock_status'] ?? ''); ?>'" 
                               class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition">
                            Next
                            <i class="fas fa-chevron-right ml-1"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Restock Modal -->
<div id="restockModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">Restock Product</h3>
        <form id="restockForm" class="space-y-4">
            <input type="hidden" id="restockProductId">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product</label>
                <p id="restockProductName" class="text-gray-900 font-medium"></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Current Stock</label>
                <p id="restockCurrentStock" class="text-gray-900"></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity to Add</label>
                <input type="number" id="restockQuantity" min="1" required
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
<div id="adjustModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">Adjust Stock</h3>
        <form id="adjustForm" class="space-y-4">
            <input type="hidden" id="adjustProductId">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product</label>
                <p id="adjustProductName" class="text-gray-900 font-medium"></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Current Stock</label>
                <p id="adjustCurrentStock" class="text-gray-900"></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Adjustment Type</label>
                <select id="adjustType" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="add">Add Stock</option>
                    <option value="subtract">Subtract Stock</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label>
                <input type="number" id="adjustQuantity" min="1" required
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

<!-- Quick Restock Modal -->
<div id="quickRestockModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">Quick Restock to Threshold</h3>
        <form id="quickRestockForm" class="space-y-4">
            <input type="hidden" id="quickRestockProductId">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product</label>
                <p id="quickRestockProductName" class="text-gray-900 font-medium"></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Current Stock</label>
                <p id="quickRestockCurrentStock" class="text-gray-900"></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Threshold</label>
                <p id="quickRestockThreshold" class="text-gray-900"></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quick Restock Amount</label>
                <input type="number" id="quickRestockAmount" min="1" readonly
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeQuickRestockModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 transition">
                    Quick Restock
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Modal functions
function showRestockModal(productId, productName, currentStock) {
    document.getElementById('restockProductId').value = productId;
    document.getElementById('restockProductName').textContent = productName;
    document.getElementById('restockCurrentStock').textContent = currentStock;
    document.getElementById('restockQuantity').value = '';
    document.getElementById('restockModal').classList.remove('hidden');
}

function closeRestockModal() {
    document.getElementById('restockModal').classList.add('hidden');
    document.getElementById('restockForm').reset();
}

function showAdjustModal(productId, productName, currentStock) {
    document.getElementById('adjustProductId').value = productId;
    document.getElementById('adjustProductName').textContent = productName;
    document.getElementById('adjustCurrentStock').textContent = currentStock;
    document.getElementById('adjustQuantity').value = '';
    document.getElementById('adjustModal').classList.remove('hidden');
}

function closeAdjustModal() {
    document.getElementById('adjustModal').classList.add('hidden');
    document.getElementById('adjustForm').reset();
}

function showQuickRestockModal(productId, productName, currentStock, threshold) {
    const restockAmount = threshold - currentStock + 10; // Add 10 extra units
    document.getElementById('quickRestockProductId').value = productId;
    document.getElementById('quickRestockProductName').textContent = productName;
    document.getElementById('quickRestockCurrentStock').textContent = currentStock;
    document.getElementById('quickRestockThreshold').textContent = threshold;
    document.getElementById('quickRestockAmount').value = restockAmount;
    document.getElementById('quickRestockModal').classList.remove('hidden');
}

function closeQuickRestockModal() {
    document.getElementById('quickRestockModal').classList.add('hidden');
    document.getElementById('quickRestockForm').reset();
}

function showHistoryModal(productId) {
    // Implementation for stock history modal
    alert('Stock history feature coming soon!');
}

function showBulkRestockModal() {
    // Implementation for bulk restock modal
    alert('Bulk restock feature coming soon!');
}

// Form submissions
document.getElementById('restockForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const productId = document.getElementById('restockProductId').value;
    const quantity = document.getElementById('restockQuantity').value;
    
    fetch('stock.php?action=restock', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeRestockModal();
            location.reload();
        } else {
            alert(data.message);
        }
    });
});

document.getElementById('adjustForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const productId = document.getElementById('adjustProductId').value;
    const quantity = document.getElementById('adjustQuantity').value;
    const type = document.getElementById('adjustType').value;
    
    fetch('stock.php?action=adjustStock', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=${productId}&quantity=${quantity}&type=${type}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeAdjustModal();
            location.reload();
        } else {
            alert(data.message);
        }
    });
});

document.getElementById('quickRestockForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const productId = document.getElementById('quickRestockProductId').value;
    const quantity = document.getElementById('quickRestockAmount').value;
    
    fetch('stock.php?action=restock', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeQuickRestockModal();
            location.reload();
        } else {
            alert(data.message);
        }
    });
});
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
