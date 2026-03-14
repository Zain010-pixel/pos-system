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
        <a href="products.php" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition flex items-center">
            <i class="fas fa-arrow-left mr-2"></i>
            Back to Products
        </a>
        <button onclick="window.print()" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition flex items-center">
            <i class="fas fa-print mr-2"></i>
            Print Report
        </button>
    </div>
</div>

<!-- Low Stock Products -->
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
                            Status
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Actions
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
                            <td class="px-4 py-3 text-sm">
                                <div class="flex space-x-2">
                                    <button onclick="restockProduct(<?php echo $product['id']; ?>)" 
                                            class="px-3 py-1 bg-blue-500 text-white text-xs rounded hover:bg-blue-600 transition">
                                        <i class="fas fa-plus mr-1"></i>
                                        Restock
                                    </button>
                                    <a href="products.php?action=edit&id=<?php echo $product['id']; ?>" 
                                       class="px-3 py-1 bg-gray-500 text-white text-xs rounded hover:bg-gray-600 transition">
                                        <i class="fas fa-edit mr-1"></i>
                                        Edit
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Summary -->
        <div class="mt-6 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
            <h3 class="text-lg font-semibold text-primary mb-3">Summary</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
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
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Restock Modal -->
<div id="restockModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="glass-card rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold text-primary mb-4">Restock Product</h3>
        <form id="restockForm" class="space-y-4">
            <input type="hidden" id="restockProductId" name="product_id">
            
            <div>
                <label class="block text-sm font-medium text-secondary mb-1">Product Name</label>
                <input type="text" id="restockProductName" readonly 
                       class="w-full px-3 py-2 bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg text-primary">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-secondary mb-1">Current Stock</label>
                <input type="text" id="restockCurrentStock" readonly 
                       class="w-full px-3 py-2 bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg text-primary">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-secondary mb-1">Restock Quantity</label>
                <input type="number" id="restockQuantity" name="quantity" min="1" required
                       class="w-full px-3 py-2 bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-400 text-primary">
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeRestockModal()" 
                        class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                    <i class="fas fa-plus mr-2"></i>
                    Restock
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function restockProduct(productId) {
    const product = <?php echo json_encode($products); ?>.find(p => p.id == productId);
    
    if (product) {
        document.getElementById('restockProductId').value = product.id;
        document.getElementById('restockProductName').value = product.name;
        document.getElementById('restockCurrentStock').value = product.stock;
        document.getElementById('restockQuantity').value = '';
        document.getElementById('restockModal').classList.remove('hidden');
    }
}

function closeRestockModal() {
    document.getElementById('restockModal').classList.add('hidden');
}

// Handle restock form submission
document.getElementById('restockForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('stock.php?action=restock', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            closeRestockModal();
            showToast('Stock updated successfully', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Failed to update stock', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred', 'error');
    });
});
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
