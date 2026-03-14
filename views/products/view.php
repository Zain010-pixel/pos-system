<?php
$title = 'Product Details';
$pageTitle = 'View Product';
ob_start();
?>

<div class="mb-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Product Details</h1>
            <p class="text-gray-600 mt-1">View complete product information and stock history</p>
        </div>
        <div class="flex space-x-3">
            <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" 
               class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                <i class="fas fa-edit mr-2"></i>Edit Product
            </a>
            <a href="products.php" 
               class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Products
            </a>
        </div>
    </div>
</div>

<?php if (isset($_SESSION['error'])): ?>
    <div class="mb-6 bg-red-50 border border-red-200 rounded-lg p-4">
        <div class="flex items-center">
            <i class="fas fa-exclamation-triangle text-red-500 mr-3"></i>
            <span class="text-red-800"><?php echo $_SESSION['error']; ?></span>
        </div>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Product Information -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Basic Information -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Basic Information</h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Product Code</label>
                        <p class="text-gray-900 font-mono"><?php echo htmlspecialchars($product['product_code'] ?? ''); ?></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Product Name</label>
                        <p class="text-gray-900 font-semibold"><?php echo htmlspecialchars($product['name'] ?? ''); ?></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                        <p class="text-gray-900"><?php echo htmlspecialchars($product['category'] ?? 'Uncategorized'); ?></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Supplier</label>
                        <p class="text-gray-900"><?php echo htmlspecialchars($product['supplier_name'] ?? 'No Supplier'); ?></p>
                    </div>
                </div>
                
                <?php if (!empty($product['description'])): ?>
                    <div class="mt-6">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <p class="text-gray-900"><?php echo nl2br(htmlspecialchars($product['description'] ?? '')); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pricing Information -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Pricing Information</h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cost Price</label>
                        <p class="text-2xl font-bold text-gray-900">Rs. <?php echo number_format($product['cost_price'] ?? 0, 2); ?></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sale Price</label>
                        <p class="text-2xl font-bold text-green-600">Rs. <?php echo number_format($product['sale_price'] ?? 0, 2); ?></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Profit Margin</label>
                        <p class="text-2xl font-bold text-blue-600">
                            <?php 
                            $costPrice = $product['cost_price'] ?? 0;
                            $salePrice = $product['sale_price'] ?? 0;
                            $margin = $costPrice > 0 ? (($salePrice - $costPrice) / $costPrice * 100) : 0;
                            echo number_format($margin, 1) . '%'; 
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stock Information -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Stock Information</h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Current Stock</label>
                        <p class="text-2xl font-bold <?php echo ($product['stock'] ?? 0) <= ($product['low_stock_threshold'] ?? 5) ? 'text-red-600' : 'text-green-600'; ?>">
                            <?php echo $product['stock'] ?? 0; ?> units
                        </p>
                        <?php if (($product['stock'] ?? 0) <= ($product['low_stock_threshold'] ?? 5)): ?>
                            <p class="text-sm text-red-600 mt-1">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                Below low stock threshold (<?php echo $product['low_stock_threshold'] ?? 5; ?>)
                            </p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Low Stock Alert</label>
                        <p class="text-2xl font-bold text-orange-600"><?php echo $product['low_stock_threshold'] ?? 5; ?> units</p>
                    </div>
                </div>
                
                <div class="mt-6">
                    <a href="products.php?action=restock&id=<?php echo $product['id']; ?>" 
                       class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        <i class="fas fa-plus mr-2"></i>Restock
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock History -->
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Stock History</h2>
        </div>
        <div class="p-6">
            <?php if (empty($stockLogs)): ?>
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-history text-4xl mb-3"></i>
                    <p>No stock history available</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Notes</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($stockLogs as $log): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo date('M j, Y H:i', strtotime($log['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $log['type'] === 'sale' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'; ?>">
                                            <?php echo ucfirst($log['type']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <span class="<?php echo $log['type'] === 'sale' ? 'text-red-600' : 'text-green-600'; ?>">
                                            <?php echo $log['type'] === 'sale' ? '-' : '+'; ?><?php echo $log['quantity']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        <?php echo htmlspecialchars($log['notes'] ?? ''); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Product Image -->
<div class="space-y-6">
    <div class="bg-white rounded-lg shadow">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Product Image</h2>
        </div>
        <div class="p-6">
            <?php if (!empty($product['image'])): ?>
                <img src="assets/images/products/<?php echo htmlspecialchars($product['image'] ?? ''); ?>" 
                     alt="<?php echo htmlspecialchars($product['name'] ?? ''); ?>"
                     class="w-full max-w-sm rounded-lg shadow-md">
            <?php else: ?>
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-image text-4xl mb-3"></i>
                    <p>No product image available</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Page functionality - QR code removed
</script>

<?php
$content = ob_get_clean();
$layoutPath = __DIR__ . '/../layouts/main.php';
include $layoutPath;
?>
