<?php
$title = 'Low Stock Report';
$pageTitle = 'Low Stock Report';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-primary">Low Stock Report</h1>
        <p class="text-secondary mt-1">Products that need to be restocked</p>
    </div>
    <div class="mt-4 sm:mt-0 flex space-x-3">
        <a href="stock.php" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition flex items-center">
            <i class="fas fa-arrow-left mr-2"></i>
            Back to Stock
        </a>
        <a href="stock.php?action=low_stock_report&export=csv" class="px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition flex items-center">
            <i class="fas fa-download mr-2"></i>
            Export CSV
        </a>
    </div>
</div>

<!-- Low Stock Report -->
<div class="glass-card rounded-lg p-6">
    <?php if (empty($products)): ?>
        <div class="text-center py-8">
            <i class="fas fa-check-circle text-4xl text-green-500 mb-4"></i>
            <h3 class="text-xl font-semibold text-primary mb-2">All Products Are Well Stocked</h3>
            <p class="text-secondary">No products are currently below the low stock threshold.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Product Code
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Product Name
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Category
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Current Stock
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Low Stock Threshold
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Cost Price
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Sale Price
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Total Cost Value
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Total Sale Value
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Potential Profit
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Status
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    <?php foreach ($products as $product): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                            <td class="px-4 py-3 text-sm">
                                <span class="font-mono text-xs bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded">
                                    <?php echo htmlspecialchars($product['product_code']); ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm font-medium">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <?php echo htmlspecialchars($product['category']); ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <span class="font-semibold <?php echo $product['stock'] <= 0 ? 'text-red-600' : 'text-yellow-600'; ?>">
                                    <?php echo number_format($product['stock']); ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <?php echo number_format($product['low_stock_threshold']); ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                Rs. <?php echo number_format($product['cost_price'], 2); ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                Rs. <?php echo number_format($product['sale_price'], 2); ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                Rs. <?php echo number_format($product['stock'] * $product['cost_price'], 2); ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                Rs. <?php echo number_format($product['stock'] * $product['sale_price'], 2); ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                Rs. <?php 
                                $profit = ($product['stock'] * $product['sale_price']) - ($product['stock'] * $product['cost_price']);
                                echo number_format($profit, 2); 
                                ?>
                            </td>
                            <td class="px-4 py-3 text-sm">
                                <?php if ($product['stock'] <= 0): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                        Out of Stock
                                    </span>
                                <?php elseif ($product['stock'] <= $product['low_stock_threshold']): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                        Low Stock
                                    </span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                        In Stock
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Summary -->
        <div class="mt-6 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
            <h3 class="text-lg font-semibold text-primary mb-3">Report Summary</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="text-center">
                    <p class="text-sm text-secondary">Total Low Stock Items</p>
                    <p class="text-2xl font-bold text-primary"><?php echo count($products); ?></p>
                </div>
                <div class="text-center">
                    <p class="text-sm text-secondary">Out of Stock</p>
                    <p class="text-2xl font-bold text-red-600">
                        <?php 
                        $outOfStock = array_filter($products, function($p) { return $p['stock'] <= 0; });
                        echo count($outOfStock); 
                        ?>
                    </p>
                </div>
                <div class="text-center">
                    <p class="text-sm text-secondary">Low Stock (Available)</p>
                    <p class="text-2xl font-bold text-yellow-600">
                        <?php 
                        $lowStock = array_filter($products, function($p) { return $p['stock'] > 0 && $p['stock'] <= $p['low_stock_threshold']; });
                        echo count($lowStock); 
                        ?>
                    </p>
                </div>
                <div class="text-center">
                    <p class="text-sm text-secondary">Total Potential Loss</p>
                    <p class="text-2xl font-bold text-red-600">
                        Rs. <?php 
                        $totalLoss = array_sum(array_map(function($p) { 
                            // Calculate potential loss as lost profit if these items run out
                            $profitPerUnit = $p['sale_price'] - $p['cost_price'];
                            return $p['stock'] * $profitPerUnit; 
                        }, $products));
                        echo number_format($totalLoss, 2); 
                        ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
@media print {
    /* Hide non-print elements */
    .no-print {
        display: none !important;
    }
    
    /* Clean receipt-style layout */
    body, html {
        background: white !important;
        color: black !important;
        font-family: Arial, sans-serif !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    
    /* Override all dark styles */
    * {
        background: transparent !important;
        background-color: transparent !important;
        color: black !important;
        box-shadow: none !important;
    }

    /* Main container - white background */
    .glass-card {
        background: white !important;
        background-color: white !important;
        color: black !important;
        border: none !important;
        box-shadow: none !important;
        padding: 20px !important;
    }
    
    /* Table styling - clean and minimal */
    table {
        font-size: 12px !important;
        background: transparent !important;
        color: black !important;
        border-collapse: collapse !important;
        width: 100% !important;
        margin: 10px 0 !important;
    }
    
    /* Table cells - white background with subtle borders */
    th, td {
        background: white !important;
        background-color: white !important;
        color: black !important;
        border-bottom: 1px solid #e0e0e0 !important;
        border-top: none !important;
        border-left: none !important;
        border-right: none !important;
        padding: 8px 5px !important;
    }
    
    /* Headers - subtle gray background */
    th {
        background: #f8f8f8 !important;
        background-color: #f8f8f8 !important;
        color: black !important;
        font-weight: bold !important;
        text-align: left !important;
        border-bottom: 2px solid #333 !important;
    }
    
    /* Override ALL background classes to white/transparent */
    [class*="bg-"], .bg-gray-50, .bg-gray-100, .bg-red-100, .bg-yellow-100, .bg-green-100,
    .dark\:bg-gray-800, .dark\:bg-gray-900, .dark\:text-white {
        background: white !important;
        background-color: white !important;
        color: black !important;
    }
    
    /* Status badges - simple with gray borders */
    .bg-red-100, .bg-red-900,
    .bg-yellow-100, .bg-yellow-900,
    .bg-green-100, .bg-green-900 {
        background: white !important;
        color: black !important;
        border: 1px solid #999 !important;
        padding: 2px 6px !important;
        font-size: 10px !important;
    }
    
    /* All text to black */
    [class*="text-"], .text-primary, .text-secondary, .text-red-600, .text-yellow-600, .text-green-600,
    .dark\:text-gray-200, .dark\:text-gray-400 {
        color: black !important;
    }
    
    /* Summary section - minimal styling */
    .grid > div {
        background: white !important;
        background-color: white !important;
        color: black !important;
        border: 1px solid #e0e0e0 !important;
        padding: 8px !important;
        margin: 5px 0 !important;
    }
    
    /* Remove all shadows and effects */
    body *, html * {
        background: white !important;
        background-color: white !important;
        color: black !important;
        box-shadow: none !important;
        text-shadow: none !important;
    }
    
    /* Force inline styles */
    [style] {
        background: white !important;
        background-color: white !important;
        color: black !important;
    }
    
    /* Page setup */
    @page {
        margin: 20mm !important;
        size: A4 !important;
    }
}
</style>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
