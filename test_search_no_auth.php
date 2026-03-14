<?php
// No authentication required for testing
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// AJAX Handlers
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
    <title>Test Search No Auth</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="p-8">
    <h1 class="text-2xl font-bold mb-6">🔍 Test Search (No Auth)</h1>
    
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h2 class="text-lg font-semibold mb-4">Product Search</h2>
        <input type="text" id="productSearch" placeholder="Type to search..." 
               class="w-full px-4 py-3 border rounded-lg mb-4">
        <div id="searchResults" class="border rounded-lg p-4 min-h-[200px]">
            Results will appear here...
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Debug Info</h2>
        <div id="debugInfo" class="bg-gray-100 p-4 rounded text-sm font-mono">
            Debug information will appear here...
        </div>
    </div>

<script>
let debugInfo = document.getElementById('debugInfo');

function log(message) {
    console.log(message);
    debugInfo.innerHTML += message + '<br>';
}

// Test search function
function searchProducts(query) {
    log('=== SEARCH START ===');
    log('Query: ' + query);
    
    const resultsContainer = document.getElementById('searchResults');
    resultsContainer.innerHTML = 'Searching...';
    
    const formData = new FormData();
    formData.append('action', 'search_product');
    formData.append('search', query);
    
    log('Sending AJAX request to test_search_no_auth.php...');
    
    fetch('test_search_no_auth.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        log('Response status: ' + response.status);
        return response.json();
    })
    .then(data => {
        log('Response data: ' + JSON.stringify(data));
        
        if (data.success) {
            log('Success! Products found: ' + data.products.length);
            displayResults(data.products);
        } else {
            log('Error: ' + data.message);
            resultsContainer.innerHTML = '<div class="text-red-600">Error: ' + data.message + '</div>';
        }
    })
    .catch(error => {
        log('Network error: ' + error.message);
        resultsContainer.innerHTML = '<div class="text-red-600">Network error: ' + error.message + '</div>';
    });
    
    log('=== SEARCH END ===');
}

function displayResults(products) {
    const container = document.getElementById('searchResults');
    
    if (products.length === 0) {
        container.innerHTML = '<div class="text-gray-500">No products found</div>';
        return;
    }
    
    container.innerHTML = products.map(product => `
        <div class="p-3 border-b hover:bg-gray-50 cursor-pointer" onclick="log('Product clicked: ${product.name}')">
            <div class="font-medium">${product.name}</div>
            <div class="text-sm text-gray-600">${product.product_code} • Stock: ${product.stock} • ₹${product.sale_price}</div>
        </div>
    `).join('');
}

// Event listener
document.getElementById('productSearch').addEventListener('input', function(e) {
    searchProducts(e.target.value.trim());
});

// Test on load
window.addEventListener('load', function() {
    log('Page loaded');
    searchProducts('k'); // Test search for 'k'
});
</script>

</body>
</html>
