<?php
$title = 'Stock Value Report';
$pageTitle = 'Stock Value Report';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Stock Value Report</h1>
        <p class="text-gray-600 mt-1">Detailed analysis of your inventory value and potential profit</p>
    </div>
    <div class="mt-4 sm:mt-0 flex space-x-3">
        <a href="stock.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition flex items-center">
            <i class="fas fa-arrow-left mr-2"></i>
            Back to Stock
        </a>
        <a href="?export=csv" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center">
            <i class="fas fa-download mr-2"></i>
            Export CSV
        </a>
    </div>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-box text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Products</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $stats['total_products']; ?></p>
                <p class="text-xs text-gray-500">Different items</p>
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
                <p class="text-xs text-gray-500">Units in inventory</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-coins text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Cost Value</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($stats['total_stock_cost']); ?></p>
                <p class="text-xs text-gray-500">Investment value</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-yellow-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-yellow-100 rounded-full">
                <i class="fas fa-chart-line text-yellow-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Sale Value</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($stats['total_stock_value']); ?></p>
                <p class="text-xs text-gray-500">Potential revenue</p>
            </div>
        </div>
    </div>
</div>

<!-- Profit Summary -->
<div class="bg-white rounded-lg shadow p-6 mb-8">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-900">Profit Analysis</h2>
        <div class="flex items-center space-x-4">
            <div class="text-center">
                <p class="text-sm text-gray-500">Total Potential Profit</p>
                <p class="text-2xl font-bold text-green-600">
                    <?php echo formatCurrency($stats['potential_profit']); ?>
                </p>
            </div>
            <div class="text-center">
                <p class="text-sm text-gray-500">Profit Margin</p>
                <p class="text-2xl font-bold text-blue-600">
                    <?php 
                    $margin = $stats['total_stock_value'] > 0 ? 
                        ($stats['potential_profit'] / $stats['total_stock_value']) * 100 : 0;
                    echo number_format($margin, 1) . '%';
                    ?>
                </p>
            </div>
        </div>
    </div>
    
    <div class="w-full bg-gray-200 rounded-full h-4">
        <div class="bg-gradient-to-r from-green-400 to-green-600 h-4 rounded-full" style="width: <?php echo min($margin, 100); ?>%"></div>
    </div>
</div>

<!-- Stock Value Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-lg font-semibold text-gray-900">Detailed Stock Value</h2>
        <p class="text-sm text-gray-600 mt-1">Complete breakdown of inventory value by product</p>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cost Price</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sale Price</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cost Value</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sale Value</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Profit</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Margin</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php
                $products = (new Product())->getAll(1, 1000)['products'];
                $totalCostValue = 0;
                $totalSaleValue = 0;
                $totalProfit = 0;
                ?>
                
                <?php foreach ($products as $product): ?>
                    <?php
                    $costValue = $product['stock'] * $product['cost_price'];
                    $saleValue = $product['stock'] * $product['sale_price'];
                    $profit = $saleValue - $costValue;
                    $margin = $saleValue > 0 ? ($profit / $saleValue) * 100 : 0;
                    
                    $totalCostValue += $costValue;
                    $totalSaleValue += $saleValue;
                    $totalProfit += $profit;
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
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $product['stock'] <= $product['low_stock_threshold'] ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800'; ?>">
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
                            <?php echo formatCurrency($costValue); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                            <?php echo formatCurrency($saleValue); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <span class="<?php echo $profit >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                                <?php echo formatCurrency($profit); ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $margin >= 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo number_format($margin, 1); ?>%
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            
            <tfoot class="bg-gray-50">
                <tr>
                    <td colspan="5" class="px-6 py-4 text-sm font-medium text-gray-900">Totals</td>
                    <td class="px-6 py-4 text-sm font-bold text-gray-900"><?php echo formatCurrency($totalCostValue); ?></td>
                    <td class="px-6 py-4 text-sm font-bold text-gray-900"><?php echo formatCurrency($totalSaleValue); ?></td>
                    <td class="px-6 py-4 text-sm font-bold <?php echo $totalProfit >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        <?php echo formatCurrency($totalProfit); ?>
                    </td>
                    <td class="px-6 py-4 text-sm font-bold text-gray-900">
                        <?php 
                        $avgMargin = $totalSaleValue > 0 ? ($totalProfit / $totalSaleValue) * 100 : 0;
                        echo number_format($avgMargin, 1) . '%';
                        ?>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Value Distribution Chart -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mt-8">
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Value Distribution</h2>
        <div class="space-y-4">
            <div>
                <div class="flex justify-between mb-1">
                    <span class="text-sm text-gray-600">Cost Value</span>
                    <span class="text-sm font-medium text-gray-900"><?php echo formatCurrency($stats['total_stock_cost']); ?></span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo $stats['total_stock_value'] > 0 ? ($stats['total_stock_cost'] / $stats['total_stock_value']) * 100 : 0; ?>%"></div>
                </div>
            </div>
            <div>
                <div class="flex justify-between mb-1">
                    <span class="text-sm text-gray-600">Profit</span>
                    <span class="text-sm font-medium text-green-600"><?php echo formatCurrency($stats['potential_profit']); ?></span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-green-600 h-2 rounded-full" style="width: <?php echo $stats['total_stock_value'] > 0 ? ($stats['potential_profit'] / $stats['total_stock_value']) * 100 : 0; ?>%"></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Key Metrics</h2>
        <div class="grid grid-cols-2 gap-4">
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-500">Avg. Cost per Unit</p>
                <p class="text-xl font-bold text-gray-900">
                    <?php 
                    $avgCost = $stats['total_stock'] > 0 ? $stats['total_stock_cost'] / $stats['total_stock'] : 0;
                    echo formatCurrency($avgCost);
                    ?>
                </p>
            </div>
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-500">Avg. Sale per Unit</p>
                <p class="text-xl font-bold text-gray-900">
                    <?php 
                    $avgSale = $stats['total_stock'] > 0 ? $stats['total_stock_value'] / $stats['total_stock'] : 0;
                    echo formatCurrency($avgSale);
                    ?>
                </p>
            </div>
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-500">Avg. Profit per Unit</p>
                <p class="text-xl font-bold text-green-600">
                    <?php 
                    $avgProfit = $stats['total_stock'] > 0 ? $stats['potential_profit'] / $stats['total_stock'] : 0;
                    echo formatCurrency($avgProfit);
                    ?>
                </p>
            </div>
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-500">ROI</p>
                <p class="text-xl font-bold text-blue-600">
                    <?php 
                    $roi = $stats['total_stock_cost'] > 0 ? ($stats['potential_profit'] / $stats['total_stock_cost']) * 100 : 0;
                    echo number_format($roi, 1) . '%';
                    ?>
                </p>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
