<?php
$title = 'Edit Expense';
$pageTitle = 'Edit Expense';
ob_start();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Edit Expense</h1>
    <p class="text-gray-600 mt-1">Update expense details</p>
</div>

<div class="max-w-2xl mx-auto">
    <div class="glass-card rounded-lg p-6">
        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category *</label>
                    <select name="category" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-900">
                        <?php 
                        $defaultCategories = ['Rent', 'Utilities', 'Supplies', 'Marketing', 'Equipment', 'Transportation', 'Insurance', 'Taxes', 'Other'];
                        foreach ($defaultCategories as $category): ?>
                            <option value="<?php echo htmlspecialchars($category); ?>" 
                                    <?php echo (isset($_POST['category']) && $_POST['category'] === $category) || $expense['category'] === $category ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category); ?>
                            </option>
                        <?php endforeach; ?>
                        
                        <?php foreach ($categories as $category): ?>
                            <?php if (!in_array($category, $defaultCategories)): ?>
                                <option value="<?php echo htmlspecialchars($category); ?>" 
                                        <?php echo (isset($_POST['category']) && $_POST['category'] === $category) || $expense['category'] === $category ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date *</label>
                    <input type="date" name="date" required
                           value="<?php echo htmlspecialchars($_POST['date'] ?? $expense['date']); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-900">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Amount *</label>
                <div class="relative">
                    <span class="absolute left-3 top-2.5 text-gray-500">$</span>
                    <input type="number" name="amount" step="0.01" min="0" required
                           value="<?php echo htmlspecialchars($_POST['amount'] ?? $expense['amount']); ?>"
                           class="w-full pl-8 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-900"
                           placeholder="0.00">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                <textarea name="description" rows="3"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-900"
                          placeholder="Enter expense details..."><?php echo htmlspecialchars($_POST['description'] ?? $expense['description'] ?? ''); ?></textarea>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Receipt Image</label>
                <div class="space-y-3">
                    <input type="file" name="receipt_image" accept="image/*"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white text-gray-900">
                    
                    <?php if ($expense['receipt_image']): ?>
                        <div class="flex items-center space-x-3 p-3 bg-gray-50 rounded-lg">
                            <i class="fas fa-image text-gray-400"></i>
                            <span class="text-sm text-gray-600">Current receipt:</span>
                            <a href="../assets/receipts/<?php echo htmlspecialchars($expense['receipt_image']); ?>" 
                               target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">
                                View Current Receipt
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <span class="text-sm text-gray-500">Leave empty to keep current receipt</span>
                </div>
            </div>
            
            <div class="flex justify-end space-x-4">
                <a href="expenses.php" class="px-6 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    <i class="fas fa-save mr-2"></i>
                    Update Expense
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const amount = parseFloat(document.querySelector('input[name="amount"]').value);
        const category = document.querySelector('select[name="category"]').value;
        const date = document.querySelector('input[name="date"]').value;
        
        if (!category) {
            e.preventDefault();
            showToast('Please select a category', 'error');
            return;
        }
        
        if (!amount || amount <= 0) {
            e.preventDefault();
            showToast('Please enter a valid amount', 'error');
            return;
        }
        
        if (!date) {
            e.preventDefault();
            showToast('Please select a date', 'error');
            return;
        }
    });
});
</script>

<?php
$content = ob_get_clean();
$layoutPath = __DIR__ . '/../layouts/main.php';
include $layoutPath;
?>
