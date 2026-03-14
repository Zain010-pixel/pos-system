<?php
// Test authenticated search functionality
session_start();

// Simulate login
$_SESSION['user_id'] = 1;
$_SESSION['user_name'] = 'Test User';
$_SESSION['logged_in'] = true;

require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Direct PDO connection
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Handle AJAX request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    
    switch ($action) {
        case 'search_product':
            $search = $_POST['search'] ?? '';
            
            try {
                if (empty($search)) {
                    $query = "SELECT id, name, product_code, sale_price, stock 
                             FROM products 
                             WHERE stock > 0 
                             ORDER BY id DESC LIMIT 10";
                    $stmt = $conn->prepare($query);
                    $stmt->execute();
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $query = "SELECT id, name, product_code, sale_price, stock 
                             FROM products 
                             WHERE (name LIKE :search OR product_code LIKE :search) 
                             AND stock > 0 
                             ORDER BY name LIMIT 10";
                    $stmt = $conn->prepare($query);
                    $searchParam = "%$search%";
                    $stmt->bindParam(':search', $searchParam);
                    $stmt->execute();
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                echo json_encode(['success' => true, 'products' => $products]);
                exit;
                
            } catch (Exception $e) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Database error: ' . $e->getMessage()
                ]);
                exit;
            }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Authenticated Search Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-3xl font-bold mb-6">🔐 Authenticated Search Test</h1>
        
        <div class="bg-green-100 p-4 rounded mb-6">
            <p class="text-green-800">✅ Logged in as: <?php echo $_SESSION['user_name']; ?></p>
            <p class="text-green-700">Session ID: <?php echo session_id(); ?></p>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-semibold mb-4">Product Search</h2>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-2">Search Products:</label>
                    <div style="position: relative;">
                        <input type="text" id="productSearch" placeholder="🔍 Search products by name or code..." 
                               class="w-full px-4 py-3 bg-slate-50 border border-slate-300 rounded-lg pl-12 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-lg">
                        <i data-lucide="search" class="w-5 h-5 absolute left-4 top-3.5 text-slate-400"></i>
                    </div>
                    <div id="searchResults" style="margin-top: 8px; background: white; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-height: 200px; overflow-y: auto; display: none;">
                        <!-- Results will be populated here -->
                    </div>
                </div>
                
                <div class="bg-gray-100 p-4 rounded">
                    <h3 class="font-semibold mb-2">Debug Info:</h3>
                    <div id="debug-info" class="text-sm font-mono"></div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let debugInfo = document.getElementById('debug-info');
        
        function log(message) {
            const timestamp = new Date().toLocaleTimeString();
            debugInfo.innerHTML += `[${timestamp}] ${message}<br>`;
            console.log(message);
        }
        
        // Search functionality
        function searchProducts(query) {
            const resultsContainer = document.getElementById('searchResults');
            
            log(`Searching for: "${query}"`);
            
            resultsContainer.innerHTML = '<div style="padding: 12px; text-align: center; color: #64748b;">Searching...</div>';
            resultsContainer.style.display = 'block';
            
            const formData = new FormData();
            formData.append('action', 'search_product');
            formData.append('search', query);
            
            fetch('test_authenticated_search.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                log(`Response status: ${response.status}`);
                return response.json();
            })
            .then(data => {
                log(`Response received: success=${data.success}, products=${data.products ? data.products.length : 0}`);
                
                if (data.success) {
                    displaySearchResults(data.products);
                } else {
                    log(`Error: ${data.message}`);
                    resultsContainer.innerHTML = `<div style="padding: 12px; color: #dc2626;">Error: ${data.message}</div>`;
                }
            })
            .catch(error => {
                log(`Network error: ${error.message}`);
                resultsContainer.innerHTML = `<div style="padding: 12px; color: #dc2626;">Network error: ${error.message}</div>`;
            });
        }
        
        function displaySearchResults(products) {
            const container = document.getElementById('searchResults');
            
            log(`Displaying ${products.length} products`);
            
            if (products.length === 0) {
                container.innerHTML = '<div style="padding: 12px 16px; text-align: center; color: #64748b; font-size: 14px;">No products found</div>';
                return;
            }
            
            container.innerHTML = products.map(product => {
                const stockStatus = product.stock <= 0 ? 'Out of Stock' : `Stock: ${product.stock}`;
                const stockClass = product.stock <= 0 ? 'color: #dc2626;' : 'color: #16a34a;';
                
                return `
                    <div style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; cursor: pointer;"
                         onclick="log('Product selected: ${product.name}')">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div style="flex: 1;">
                                <div style="font-weight: 500; color: #1e293b;">${product.name}</div>
                                <div style="font-size: 14px; color: #64748b; margin-top: 4px;">
                                    ${product.product_code} • <span style="${stockClass}">${stockStatus}</span>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-weight: 600; color: #1e293b;">₹${product.sale_price}</div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
            
            container.style.display = 'block';
        }
        
        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            log('Page loaded');
            
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
                log('Lucide icons initialized');
            }
            
            const productSearchInput = document.getElementById('productSearch');
            productSearchInput.addEventListener('input', function(e) {
                searchProducts(e.target.value.trim());
            });
            
            productSearchInput.addEventListener('focus', function() {
                searchProducts('');
            });
            
            log('Event listeners attached');
        });
    </script>
</body>
</html>
