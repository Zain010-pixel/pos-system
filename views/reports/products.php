<?php
$title = 'Product Report';
$pageTitle = 'Product Report';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Product Report</h1>
        <p class="text-gray-600 mt-1">Product performance and inventory analysis</p>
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
            <p class="text-sm text-gray-600 mt-1">Select time range for product analysis</p>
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

<!-- Product Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-box text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Products</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $totalProducts; ?></p>
                <p class="text-xs text-gray-500">In catalog</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-shopping-cart text-green-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Sold</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $totalSold; ?></p>
                <p class="text-xs text-gray-500">Units sold</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-coins text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Revenue</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($totalRevenue); ?></p>
                <p class="text-xs text-gray-500">From products</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-orange-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-orange-100 rounded-full">
                <i class="fas fa-chart-line text-orange-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Avg Price</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($avgPrice); ?></p>
                <p class="text-xs text-gray-500">Per unit</p>
            </div>
        </div>
    </div>
</div>

<!-- Top Products Chart -->
<div class="bg-white rounded-lg shadow p-6 mb-8">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Top Selling Products</h2>
    <div class="h-80">
        <canvas id="topProductsChart"></canvas>
    </div>
</div>

<!-- Category Performance -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
    <!-- Category Sales Chart -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Sales by Category</h2>
        <div class="h-64">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>
    
    <!-- Stock Status -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Stock Status</h2>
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
</div>

<!-- Products Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-lg font-semibold text-gray-900">Product Details</h2>
        <p class="text-sm text-gray-600 mt-1">Complete product performance analysis</p>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sold</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Revenue</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($allProducts)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-box text-4xl mb-3"></i>
                            <p class="text-lg">No products found</p>
                            <p class="text-sm">Add products to see performance data</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($allProducts as $product): ?>
                        <?php 
                        $sold = $product['total_sold'] ?? 0;
                        $revenue = $sold * $product['sale_price'];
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
                                    <div class="ml-3">
                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($product['category'] ?? 'N/A'); ?></div>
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
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $product['stock'] <= $product['low_stock_threshold'] ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'; ?>">
                                    <?php echo $product['stock']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                <?php echo $sold; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo formatCurrency($product['sale_price']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                <?php echo formatCurrency($revenue); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $stockStatus === 'Out of Stock' ? 'bg-red-100 text-red-800' : ($stockStatus === 'Low Stock' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'); ?>">
                                    <?php echo $stockStatus; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Top Products Chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('topProductsChart').getContext('2d');
    
    // Sample data - replace with actual data from your database
    const topProducts = <?php echo json_encode($topProducts ?? []); ?>;
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: topProducts.map(item => item.name),
            datasets: [{
                label: 'Units Sold',
                data: topProducts.map(item => item.total_sold),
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
                    beginAtZero: true
                }
            }
        }
    });
    
    // Category Chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    const categoryData = <?php echo json_encode($categoryData ?? []); ?>;
    
    new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: categoryData.map(item => item.category),
            datasets: [{
                data: categoryData.map(item => item.total_sold),
                backgroundColor: [
                    'rgba(255, 99, 132, 0.8)',
                    'rgba(54, 162, 235, 0.8)',
                    'rgba(255, 206, 86, 0.8)',
                    'rgba(75, 192, 192, 0.8)',
                    'rgba(153, 102, 255, 0.8)',
                    'rgba(255, 159, 64, 0.8)'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right'
                }
            }
        }
    });
});
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
