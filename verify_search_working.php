<?php
session_start();
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

// Database connection
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Check if products exist
$products_exist = false;
try {
    $stmt = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock > 0");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $products_exist = $result['count'] > 0;
} catch (Exception $e) {
    // Continue anyway
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Verify Search Working</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="p-8">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold mb-6">🔍 Search Verification</h1>
        
        <?php if ($products_exist): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 p-4 rounded-lg mb-6">
                <h2 class="text-xl font-semibold mb-2">✅ Products Found in Database</h2>
                <p>There are <?php echo $result['count']; ?> products with stock available.</p>
                <p>The search functionality should work if you type in the search box below.</p>
            </div>
        <?php else: ?>
            <div class="bg-red-100 border border-red-400 text-red-700 p-4 rounded-lg mb-6">
                <h2 class="text-xl font-semibold mb-2">❌ No Products Found</h2>
                <p>No products found in database with stock > 0.</p>
                <p>Please add some sample products first:</p>
                <a href="add_sample_products.php" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 inline-block">Add Sample Products</a>
            </div>
        <?php endif; ?>
        
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold mb-4">Test Search Functionality</h2>
            <p class="mb-4">Type in the search box below to test the search functionality:</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="font-semibold mb-2">1. Test sale.php (Main File)</h3>
                    <a href="sale.php" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 inline-block">Go to sale.php</a>
                    <p class="text-sm text-gray-600 mt-2">This should now work exactly like sale_clean.php</p>
                </div>
                
                <div>
                    <h3 class="font-semibold mb-2">2. Test sale_clean.php (Working Reference)</h3>
                    <a href="sale_clean.php" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600 inline-block">Go to sale_clean.php</a>
                    <p class="text-sm text-gray-600 mt-2">This is the working reference version</p>
                </div>
            </div>
            
            <div class="mt-6 p-4 bg-gray-100 rounded">
                <h3 class="font-semibold mb-2">📝 Test Instructions:</h3>
                <ol class="list-decimal list-inside space-y-2">
                    <li>Test typing "k" in both search boxes</li>
                    <li>Test typing "keyboard" in both search boxes</li>
                    <li>Test typing "mouse" in both search boxes</li>
                    <li>Click on products to add them to cart</li>
                    <li>Verify the dropdown shows existing products</li>
                </ol>
            </div>
        </div>
    </div>
</body>
</html>
