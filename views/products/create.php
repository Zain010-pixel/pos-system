<?php
$title = 'Add Product';
$pageTitle = 'Add New Product';
ob_start();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Add New Product</h1>
    <p class="text-gray-600 mt-1">Enter product details to add to inventory</p>
</div>

<div class="bg-white rounded-lg shadow">
    <form method="POST" enctype="multipart/form-data" class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Product Name -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product Name *</label>
                <input type="text" name="name" id="productName" required
                       value="<?php echo htmlspecialchars($_SESSION['old']['name'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <?php if (isset($_SESSION['errors']['name'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['name']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Barcode Field -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Barcode/Code *</label>
                <input type="text" name="barcode" id="barcode" required
                       value="<?php echo htmlspecialchars($_SESSION['old']['barcode'] ?? ''); ?>"
                       placeholder="Scan barcode or enter manually (auto-generated if empty)"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                       autofocus>
                <p class="text-gray-500 text-sm mt-1">Scan with barcode scanner or enter manually. Leave empty to auto-generate.</p>
                <div id="barcodeStatus" class="text-sm mt-1 hidden"></div>
                <?php if (isset($_SESSION['errors']['barcode'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['barcode']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Category -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                <input type="text" name="category" list="categories"
                       value="<?php echo htmlspecialchars($_SESSION['old']['category'] ?? ''); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <datalist id="categories">
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category); ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            
            <!-- Cost Price -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cost Price *</label>
                <div class="relative">
                    <span class="absolute left-3 top-2 text-gray-500">$</span>
                    <input type="number" name="cost_price" step="0.01" min="0" required
                           value="<?php echo htmlspecialchars($_SESSION['old']['cost_price'] ?? ''); ?>"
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
                           value="<?php echo htmlspecialchars($_SESSION['old']['sale_price'] ?? ''); ?>"
                           class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <?php if (isset($_SESSION['errors']['sale_price'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['sale_price']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Stock -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Initial Stock</label>
                <input type="number" name="stock" min="0"
                       value="<?php echo htmlspecialchars($_SESSION['old']['stock'] ?? '0'); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <?php if (isset($_SESSION['errors']['stock'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['stock']; ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Low Stock Threshold -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Low Stock Alert</label>
                <input type="number" name="low_stock_threshold" min="0"
                       value="<?php echo htmlspecialchars($_SESSION['old']['low_stock_threshold'] ?? '5'); ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-gray-500 text-sm mt-1">Alert when stock reaches this level</p>
                <?php if (isset($_SESSION['errors']['low_stock_threshold'])): ?>
                    <p class="text-red-500 text-sm mt-1"><?php echo $_SESSION['errors']['low_stock_threshold']; ?></p>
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
                                <?php echo (isset($_SESSION['old']['supplier_id']) && $_SESSION['old']['supplier_id'] == $supplier['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($supplier['company_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Product Image -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Product Image</label>
                <input type="file" name="image" accept="image/*"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-gray-500 text-sm mt-1">JPG, PNG, GIF (Max 2MB)</p>
            </div>
        </div>
        
        <!-- Image Preview -->
        <div id="imagePreview" class="mt-4 hidden">
            <label class="block text-sm font-medium text-gray-700 mb-1">Image Preview</label>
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
                    Save Product
                </button>
            </div>
        </div>
    </form>
</div>

<script>
// Image preview functionality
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

// Barcode Scanner Functionality
let barcodeBuffer = '';
let barcodeTimeout = null;

document.getElementById('barcode').addEventListener('keypress', function(e) {
    // Clear previous timeout
    if (barcodeTimeout) {
        clearTimeout(barcodeTimeout);
    }
    
    // Add character to buffer
    barcodeBuffer += e.key;
    
    // Set timeout to process barcode (scanners typically input quickly)
    barcodeTimeout = setTimeout(() => {
        if (barcodeBuffer.length >= 3) { // Minimum barcode length
            processBarcode(barcodeBuffer);
        }
        barcodeBuffer = '';
    }, 100);
});

function processBarcode(barcode) {
    const barcodeInput = document.getElementById('barcode');
    const statusDiv = document.getElementById('barcodeStatus');
    
    // Set the barcode value
    barcodeInput.value = barcode;
    
    // Show scanning status
    statusDiv.innerHTML = '<span class="text-blue-600"><i class="fas fa-spinner fa-spin mr-1"></i>Checking barcode...</span>';
    statusDiv.classList.remove('hidden');
    
    // Fetch product information
    fetchProductByBarcode(barcode);
}

function fetchProductByBarcode(barcode) {
    const statusDiv = document.getElementById('barcodeStatus');
    
    fetch(`products.php?action=search_by_barcode&barcode=${encodeURIComponent(barcode)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.product) {
                // Product already exists
                statusDiv.innerHTML = '<span class="text-orange-600"><i class="fas fa-exclamation-triangle mr-1"></i>Product already exists!</span>';
                showToast(`Product with barcode ${barcode} already exists: ${data.product.name}`, 'warning');
                
                // Optionally fill the form with existing product data for reference
                document.getElementById('productName').value = data.product.name;
                document.querySelector('input[name="category"]').value = data.product.category || '';
                document.querySelector('input[name="cost_price"]').value = data.product.cost_price || '';
                document.querySelector('input[name="sale_price"]').value = data.product.sale_price || '';
                document.querySelector('input[name="stock"]').value = data.product.stock || '';
                
                // Disable save button to prevent duplicate
                const saveButton = document.querySelector('button[type="submit"]');
                if (saveButton) {
                    saveButton.disabled = true;
                    saveButton.textContent = 'Product Already Exists';
                    saveButton.classList.add('bg-gray-400', 'cursor-not-allowed');
                }
            } else {
                // New product - ready to create
                statusDiv.innerHTML = '<span class="text-green-600"><i class="fas fa-check-circle mr-1"></i>New product - ready to create</span>';
                showToast(`New barcode scanned: ${barcode}. Please fill product details.`, 'success');
                
                // Enable save button
                const saveButton = document.querySelector('button[type="submit"]');
                if (saveButton) {
                    saveButton.disabled = false;
                    saveButton.textContent = 'Save Product';
                    saveButton.classList.remove('bg-gray-400', 'cursor-not-allowed');
                }
                
                // Focus on product name for quick entry
                document.getElementById('productName').focus();
            }
        })
        .catch(error => {
            console.error('Error fetching product:', error);
            statusDiv.innerHTML = '<span class="text-red-600"><i class="fas fa-exclamation-triangle mr-1"></i>Error checking barcode</span>';
            showToast('Error checking barcode. Please try again.', 'error');
        });
}

// Manual entry functions
function enableManualEntry() {
    // Enable all fields for manual entry
    const fields = ['productName', 'barcode', 'category', 'cost_price', 'sale_price', 'stock'];
    fields.forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field) {
            field.disabled = false;
            field.classList.remove('bg-gray-100');
        }
    });
}

function setManualPrice() {
    const salePrice = prompt('Enter sale price:');
    if (salePrice !== null && salePrice !== '') {
        document.querySelector('input[name="sale_price"]').value = parseFloat(salePrice).toFixed(2);
        document.querySelector('input[name="sale_price"]').dispatchEvent(new Event('input', { bubbles: true }));
    }
}

function setManualQuantity() {
    const quantity = prompt('Enter quantity:');
    if (quantity !== null && quantity !== '') {
        document.querySelector('input[name="stock"]').value = parseInt(quantity);
        document.querySelector('input[name="stock"]').dispatchEvent(new Event('input', { bubbles: true }));
    }
}

function setManualSupplier() {
    // Show supplier selection dialog or set default
    const supplierSelect = document.querySelector('select[name="supplier_id"]');
    if (supplierSelect) {
        supplierSelect.focus();
    }
}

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
