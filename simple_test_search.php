<?php
// Simple standalone test for product search
// This doesn't depend on any external files

// Direct database connection
try {
    $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    // If database doesn't exist, create it
    try {
        $conn = new PDO("mysql:host=localhost", "root", "");
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database
        $conn->exec("CREATE DATABASE IF NOT EXISTS manzar_pos");
        $conn->exec("USE manzar_pos");
        
        // Create products table
        $conn->exec("CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            product_code VARCHAR(100) NOT NULL,
            sale_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            stock INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Insert sample data if table is empty
        $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($count == 0) {
            $sampleProducts = [
                ['Laptop Pro 15"', 'LP001', 45000.00, 10],
                ['Wireless Mouse', 'WM001', 750.00, 25],
                ['Mechanical Keyboard', 'KB001', 2500.00, 15],
                ['USB-C Hub', 'HB001', 1200.00, 20],
                ['Monitor 24"', 'MN001', 8500.00, 8],
                ['Webcam HD', 'WC001', 1800.00, 12],
                ['Phone Stand', 'PS001', 350.00, 30],
                ['External SSD 1TB', 'SS001', 3500.00, 18]
            ];
            
            foreach ($sampleProducts as $product) {
                $stmt = $conn->prepare("INSERT INTO products (name, product_code, sale_price, stock) VALUES (?, ?, ?, ?)");
                $stmt->execute($product);
            }
        }
    } catch (Exception $e) {
        die("Database setup failed: " . $e->getMessage());
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'search_product':
            $search = $_POST['search'] ?? '';
            
            if (empty($search)) {
                // Return recent products
                $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock 
                                     FROM products 
                                     WHERE stock > 0 
                                     ORDER BY id DESC LIMIT 10");
                $stmt->execute();
            } else {
                // Search products
                $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock 
                                     FROM products 
                                     WHERE (name LIKE :search OR product_code LIKE :search) 
                                     AND stock > 0 
                                     ORDER BY name LIMIT 10");
                $searchParam = "%$search%";
                $stmt->bindParam(':search', $searchParam);
                $stmt->execute();
            }
            
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'products' => $products]);
            exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Product Search Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f8fafc; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .search-box { width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 6px; font-size: 16px; margin-bottom: 20px; }
        .search-box:focus { border-color: #3b82f6; outline: none; }
        .results { max-height: 300px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 6px; }
        .result-item { padding: 12px; border-bottom: 1px solid #f1f5f9; cursor: pointer; transition: background 0.2s; }
        .result-item:hover { background: #f8fafc; }
        .result-item:last-child { border-bottom: none; }
        .status { padding: 10px; border-radius: 6px; margin: 10px 0; }
        .success { background: #dcfce7; color: #166534; }
        .error { background: #fef2f2; color: #dc2626; }
        .info { background: #eff6ff; color: #1e40af; }
        h1 { color: #1f2937; text-align: center; }
        .btn { background: #3b82f6; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; margin: 10px 5px; }
        .btn:hover { background: #2563eb; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Simple Product Search Test</h1>
        
        <div class="info">
            <strong>Test product search functionality</strong>
        </div>
        
        <input type="text" id="productSearch" class="search-box" placeholder="Type to search products...">
        
        <div id="results" class="results" style="display: none;"></div>
        
        <div id="status" class="status info">Ready to test...</div>
        
        <div style="text-align: center; margin-top: 20px;">
            <button class="btn" onclick="testDatabase()">Test Database</button>
            <button class="btn" onclick="openSalePage()">Open Sale Page</button>
        </div>
    </div>

    <script>
        const resultsDiv = document.getElementById('results');
        const statusDiv = document.getElementById('status');
        
        function setStatus(message, type = 'info') {
            statusDiv.innerHTML = message;
            statusDiv.className = 'status ' + type;
        }
        
        // Test database
        async function testDatabase() {
            setStatus('Testing database...', 'info');
            
            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=search_product&search='
                });
                
                const data = await response.json();
                
                if (data.success) {
                    setStatus('✅ Database working! Found ' + data.products.length + ' products', 'success');
                    displayResults(data.products);
                } else {
                    setStatus('❌ Database test failed', 'error');
                }
            } catch (error) {
                setStatus('❌ Database test failed: ' + error.message, 'error');
            }
        }
        
        // Search products
        async function searchProducts(query) {
            if (query.length === 0) {
                resultsDiv.style.display = 'none';
                setStatus('Type something to search...', 'info');
                return;
            }
            
            setStatus('Searching...', 'info');
            resultsDiv.innerHTML = '<div style="padding: 12px; text-align: center;">Searching...</div>';
            resultsDiv.style.display = 'block';
            
            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=search_product&search=' + encodeURIComponent(query)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    setStatus('✅ Found ' + data.products.length + ' products', 'success');
                    displayResults(data.products);
                } else {
                    setStatus('❌ Search failed', 'error');
                }
            } catch (error) {
                setStatus('❌ Search failed: ' + error.message, 'error');
            }
        }
        
        // Display results
        function displayResults(products) {
            if (products.length === 0) {
                resultsDiv.innerHTML = '<div class="result-item">No products found</div>';
            } else {
                resultsDiv.innerHTML = products.map(product => `
                    <div class="result-item" onclick="selectProduct('${product.name}')">
                        <div style="font-weight: 500;">${product.name}</div>
                        <div style="font-size: 14px; color: #64748b;">
                            Code: ${product.product_code} • Price: ₹${product.sale_price} • Stock: ${product.stock}
                        </div>
                    </div>
                `).join('');
            }
            
            resultsDiv.style.display = 'block';
        }
        
        // Select product
        function selectProduct(name) {
            setStatus('✅ Selected: ' + name, 'success');
            document.getElementById('productSearch').value = '';
            resultsDiv.style.display = 'none';
        }
        
        // Open sale page
        function openSalePage() {
            window.open('sale.php', '_blank');
        }
        
        // Event listener
        let searchTimeout;
        document.getElementById('productSearch').addEventListener('input', function(e) {
            clearTimeout(searchTimeout);
            const query = e.target.value.trim();
            
            searchTimeout = setTimeout(() => {
                searchProducts(query);
            }, 300);
        });
        
        // Auto-test on load
        window.addEventListener('load', function() {
            setTimeout(testDatabase, 1000);
        });
    </script>
</body>
</html>
