<?php
$title = 'Inventory Report';
$pageTitle = 'Inventory Report';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Inventory Report</h1>
        <p class="text-gray-600 mt-1">Stock levels and inventory analysis</p>
    </div>
    <div class="mt-4 sm:mt-0 flex space-x-3">
        <a href="reports.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition flex items-center">
            <i class="fas fa-arrow-left mr-2"></i>
            Back to Reports
        </a>
        <a href="?export=csv" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center">
            <i class="fas fa-download mr-2"></i>
            Export CSV
        </a>
        <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
            <i class="fas fa-print mr-2"></i>
            Print
        </button>
    </div>
</div>

<!-- Report Period Selector -->
<div class="bg-white rounded-lg shadow p-6 mb-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Report Period</h2>
            <p class="text-sm text-gray-600 mt-1">Select time range for inventory analysis</p>
        </div>
        <div class="mt-4 sm:mt-0 flex space-x-3">
            <a href="?period=today" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                Today
            </a>
            <a href="?period=week" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                This Week
            </a>
            <a href="?period=month" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                This Month
            </a>
            <a href="?period=year" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                This Year
            </a>
        </div>
    </div>
</div>

<!-- Inventory Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-box text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Products</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $inventoryStats['total_products']; ?></p>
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
                <p class="text-2xl font-bold text-gray-900"><?php echo $inventoryStats['total_stock']; ?></p>
                <p class="text-xs text-gray-500">Units available</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-exclamation-triangle text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Low Stock Items</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $inventoryStats['low_stock_count']; ?></p>
                <p class="text-xs text-gray-500">Need attention</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-orange-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-orange-100 rounded-full">
                <i class="fas fa-coins text-orange-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Stock Value</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($inventoryStats['total_stock_value']); ?></p>
                <p class="text-xs text-gray-500">At current prices</p>
            </div>
        </div>
    </div>
</div>

<!-- Stock Status Overview -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    <!-- Stock Levels -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Stock Levels</h2>
        <div class="space-y-4">
            <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-green-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">In Stock</span>
                </div>
                <span class="text-sm font-bold text-green-600"><?php echo $inStockCount; ?></span>
            </div>
            <div class="flex items-center justify-between p-3 bg-yellow-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-yellow-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Low Stock</span>
                </div>
                <span class="text-sm font-bold text-yellow-600"><?php echo $lowStockCount; ?></span>
            </div>
            <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-red-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Out of Stock</span>
                </div>
                <span class="text-sm font-bold text-red-600"><?php echo $outOfStockCount; ?></span>
            </div>
        </div>
    </div>
    
    <!-- Stock Value by Category -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Stock Value by Category</h2>
        <div class="h-64">
            <canvas id="categoryValueChart"></canvas>
        </div>
    </div>
    
    <!-- Top Value Products -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Top Value Products</h2>
        <div class="space-y-3">
            <?php if (!empty($topValueProducts)): ?>
                <?php foreach (array_slice($topValueProducts, 0, 5) as $index => $product): ?>
                    <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors duration-150">
                        <div class="flex items-center">
                            <span class="w-8 h-8 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-sm font-bold">
                                <?php echo $index + 1; ?>
                            </span>
                            <div class="ml-3">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                <div class="text-xs text-gray-500">SKU: <?php echo htmlspecialchars($product['product_code']); ?></div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold text-gray-900"><?php echo formatCurrency($product['stock'] * $product['sale_price']); ?></div>
                            <div class="text-xs text-gray-500">Value</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-box text-4xl mb-3"></i>
                    <p>No products found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Low Stock Alert -->
<?php if ($lowStockCount > 0): ?>
<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-8">
    <div class="flex items-center">
        <i class="fas fa-exclamation-triangle text-yellow-600 text-xl mr-3"></i>
        <div>
            <h3 class="text-lg font-semibold text-yellow-800">Low Stock Alert</h3>
            <p class="text-yellow-700"><?php echo $lowStockCount; ?> items need immediate attention</p>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Inventory Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-lg font-semibold text-gray-900">Inventory Details</h2>
        <p class="text-sm text-gray-600 mt-1">Complete inventory analysis and stock levels</p>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cost Price</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sale Price</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock Value</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($allProducts)): ?>
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-box text-4xl mb-3"></i>
                            <p class="text-lg">No products found</p>
                            <p class="text-sm">Add products to see inventory data</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($allProducts as $product): ?>
                        <?php 
                        $stockStatus = $product['stock'] <= $product['low_stock_threshold'] ? 'Low Stock' : 'In Stock';
                        if ($product['stock'] == 0) $stockStatus = 'Out of Stock';
                        ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <?php if ($product['image']): ?>
                                        <img src="assets/images/products/<?php echo htmlspecialchars($product['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             class="w-10 h-10 object-cover rounded-lg border border-gray-200">
                                    <?php else: ?>
                                        <div class="w-10 h-10 bg-gray-200 rounded-lg flex items-center justify-center border border-gray-300">
                                            <i class="fas fa-box text-gray-400 text-sm"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="ml-3">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                    <div class="text-xs text-gray-500">SKU: <?php echo htmlspecialchars($product['product_code']); ?></div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($product['category'] ?? 'N/A'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $stockStatus === 'Out of Stock' ? 'bg-red-100 text-red-800' : ($stockStatus === 'Low Stock' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'); ?>">
                                    <?php echo $product['stock']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo formatCurrency($product['cost_price']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo formatCurrency($product['sale_price']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                <?php echo formatCurrency($product['stock'] * $product['sale_price']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $stockStatus === 'Out of Stock' ? 'bg-red-100 text-red-800' : ($stockStatus === 'Low Stock' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'); ?>">
                                    <?php echo $stockStatus; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <button onclick="viewProduct(<?php echo $product['id']; ?>)" class="text-blue-600 hover:text-blue-900 mr-2">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button onclick="editProduct(<?php echo $product['id']; ?>)" class="text-green-600 hover:text-green-900 mr-2">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')" class="text-red-600 hover:text-red-900">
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
    <?php if ($totalPages > 1): ?>
        <div class="bg-white px-4 py-3 border-t border-gray-200">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center space-x-2 text-sm text-gray-700">
                    <span>Showing <?php echo (($page - 1) * 10) + 1; ?> to <?php echo min($page * 10, $total); ?> of <?php echo $total; ?> products</span>
                </div>
                
                <div class="flex items-center space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&period=<?php echo urlencode($_GET['period'] ?? ''); ?>" 
                           class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition flex items-center">
                            <i class="fas fa-chevron-left mr-1"></i>
                            Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($totalPages, $page + 2);
                    for ($i = $start_page; $i <= $end_page; $i++): 
                    ?>
                        <?php if ($i == $page): ?>
                            <button class="px-3 py-2 bg-blue-600 text-white rounded-md text-sm font-medium transition">
                                <?php echo $i; ?>
                            </button>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&period=<?php echo urlencode($_GET['period'] ?? ''); ?>" 
                               class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&period=<?php echo urlencode($_GET['period'] ?? ''); ?>" 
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

<!-- Category Value Chart -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Category Value Chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('categoryValueChart').getContext('2d');
    
    // Sample data - replace with actual data from your database
    const categoryData = <?php echo json_encode($categoryData ?? []); ?>;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: categoryData.map(item => item.category),
            datasets: [{
                label: 'Stock Value',
                data: categoryData.map(item => item.data),
                backgroundColor: 'rgba(59, 130, 246, 0.8)',
                borderColor: 'rgb(59, 130, 246)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
});

function viewProduct(id) {
    window.open(`products.php?action=view&id=${id}`, '_blank');
}

function editProduct(id) {
    window.open(`products.php?action=edit&id=${id}`, '_blank');
}

function deleteProduct(id, name) {
    if (confirm('Are you sure you want to delete "' . $name . '"? This action cannot be undone.')) {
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
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
