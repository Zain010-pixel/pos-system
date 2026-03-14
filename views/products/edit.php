<?php
$title = 'Edit Product';
$pageTitle = 'Edit Product';
ob_start();
?>

<div class="mb-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Edit Product</h1>
            <p class="text-gray-600 mt-1">Update product information and inventory details</p>
        </div>
        <div class="flex space-x-3">
            <a href="products.php?action=view&id=<?php echo $product['id']; ?>" 
               class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                <i class="fas fa-eye mr-2"></i>View Product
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

<?php if (isset($_SESSION['success'])): ?>
    <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4">
        <div class="flex items-center">
            <i class="fas fa-check-circle text-green-500 mr-3"></i>
            <span class="text-green-800"><?php echo $_SESSION['success']; ?></span>
        </div>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php endif; ?>

<div class="bg-white rounded-lg shadow">
    <form method="POST" enctype="multipart/form-data" class="p-6">
        <input type="hidden" name="id" value="<?php echo $product['id'] ?? ''; ?>">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Product Name -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product Name *</label>
                <input type="text" name="name" required
                       value="<?php echo htmlspecialchars($_SESSION['old']['name'] ?? $product['name'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <?php if (isset($_SESSION['errors']['name'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['name'] ?? ''; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Barcode Field -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Barcode</label>
                <input type="text" name="barcode" id="barcode"
                       value="<?php echo htmlspecialchars($_SESSION['old']['barcode'] ?? $product['barcode'] ?? ''); ?>"
                       placeholder="Enter barcode or leave empty to auto-generate"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-gray-500 text-sm mt-1">Update barcode or leave empty to auto-generate</p>
                <?php if (isset($_SESSION['errors']['barcode'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['barcode']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Product Code -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product Code</label>
                <input type="text" name="product_code" readonly
                       value="<?php echo htmlspecialchars($_SESSION['old']['product_code'] ?? $product['product_code'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-600">
                <p class="text-gray-500 text-sm mt-1">Auto-generated - cannot be changed</p>
            </div>
            
            <!-- Category -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                <input type="text" name="category" list="categories"
                       value="<?php echo htmlspecialchars($_SESSION['old']['category'] ?? $product['category'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <datalist id="categories">
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category); ?>">
                    <?php endforeach; ?>
                </datalist>
                <?php if (isset($_SESSION['errors']['category'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['category'] ?? ''; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Supplier -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Supplier</label>
                <select name="supplier_id" 
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Supplier</option>
                    <?php foreach ($suppliers as $supplier): ?>
                        <option value="<?php echo $supplier['id']; ?>" 
                                <?php echo (isset($_SESSION['old']['supplier_id']) ? $_SESSION['old']['supplier_id'] : $product['supplier_id'] ?? '') == $supplier['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($supplier['company_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($_SESSION['errors']['supplier_id'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['supplier_id']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Cost Price -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cost Price *</label>
                <div class="relative">
                    <span class="absolute left-3 top-2 text-gray-500">$</span>
                    <input type="number" name="cost_price" step="0.01" min="0" required
                           value="<?php echo htmlspecialchars($_SESSION['old']['cost_price'] ?? $product['cost_price'] ?? ''); ?>"
                           class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <?php if (isset($_SESSION['errors']['cost_price'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['cost_price']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Sale Price -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Sale Price *</label>
                <div class="relative">
                    <span class="absolute left-3 top-2 text-gray-500">$</span>
                    <input type="number" name="sale_price" step="0.01" min="0" required
                           value="<?php echo htmlspecialchars($_SESSION['old']['sale_price'] ?? $product['sale_price'] ?? ''); ?>"
                           class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <?php if (isset($_SESSION['errors']['sale_price'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['sale_price']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Stock -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Current Stock</label>
                <input type="number" name="stock" min="0"
                       value="<?php echo htmlspecialchars($_SESSION['old']['stock'] ?? $product['stock'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-gray-500 text-sm mt-1">Update current inventory count</p>
                <?php if (isset($_SESSION['errors']['stock'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['stock']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Low Stock Threshold -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Low Stock Alert</label>
                <input type="number" name="low_stock_threshold" min="0"
                       value="<?php echo htmlspecialchars($_SESSION['old']['low_stock_threshold'] ?? $product['low_stock_threshold'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-gray-500 text-sm mt-1">Alert when stock reaches this level</p>
                <?php if (isset($_SESSION['errors']['low_stock_threshold'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['low_stock_threshold']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Current Image -->
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Current Product Image</label>
                <?php if (!empty($product['image'])): ?>
                    <div class="flex items-center space-x-4">
                        <img src="assets/images/products/<?php echo htmlspecialchars($product['image'] ?? ''); ?>" 
                             alt="<?php echo htmlspecialchars($product['name'] ?? ''); ?>"
                             class="w-24 h-24 object-cover rounded-lg border border-gray-300">
                        <div>
                            <p class="text-sm text-gray-600">Current image</p>
                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($product['image'] ?? ''); ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-sm">No image currently uploaded</p>
                <?php endif; ?>
            </div>
            
            <!-- Product Image -->
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Update Product Image</label>
                <input type="file" name="image" accept="image/*"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-gray-500 text-sm mt-1">JPG, PNG, GIF (Max 2MB). Leave empty to keep current image.</p>
                <?php if (isset($_SESSION['errors']['image'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['image']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Description -->
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="4"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($_SESSION['old']['description'] ?? $product['description'] ?? ''); ?></textarea>
                <p class="text-gray-500 text-sm mt-1">Product description, features, specifications, etc.</p>
                <?php if (isset($_SESSION['errors']['description'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['description']; ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Image Preview -->
        <div id="imagePreview" class="mt-4 hidden">
            <label class="block text-sm font-medium text-gray-700 mb-1">New Image Preview</label>
            <img id="previewImg" src="" alt="Preview" class="w-32 h-32 object-cover rounded-lg border border-gray-300">
        </div>
        
        <!-- Form Actions -->
        <div class="mt-6 flex justify-between items-start space-x-3">
            <div class="flex space-x-3">
                <a href="products.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </a>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
                    <i class="fas fa-save mr-2"></i>
                    Update Product
                </button>
            </div>
        </div>
    </form>
</div>

<script>
// Image preview
document.querySelector('input[name="image"]').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImg');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    } else {
        preview.classList.add('hidden');
    }
});

// Show toast notification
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

// Calculate profit margin
document.querySelector('input[name="sale_price"]').addEventListener('input', function() {
    const costPrice = parseFloat(document.querySelector('input[name="cost_price"]').value) || 0;
    const salePrice = parseFloat(this.value) || 0;
    
    if (costPrice > 0 && salePrice > 0) {
        const margin = ((salePrice - costPrice) / costPrice * 100).toFixed(2);
        document.getElementById('profit-margin').innerText = `Profit Margin: ${margin}%`;
        // You could display this margin to the user if desired
    }
});

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const costPrice = parseFloat(document.querySelector('input[name="cost_price"]').value);
    const salePrice = parseFloat(document.querySelector('input[name="sale_price"]').value);
    
    if (salePrice < costPrice) {
        e.preventDefault();
        showToast('Sale price should be greater than or equal to cost price', 'error');
    }
});
</script>

<?php
unset($_SESSION['errors']);
unset($_SESSION['old']);
$content = ob_get_clean();
$layoutPath = __DIR__ . '/../layouts/main.php';
include $layoutPath;
?>
