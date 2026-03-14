<!DOCTYPE html>
<html>
<head>
    <title>Quick Search Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .test-box { margin: 20px 0; padding: 20px; border: 2px solid #ddd; border-radius: 8px; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; }
        .error { background: #fee2e2; color: #dc3545; padding: 10px; border-radius: 4px; }
        .product { padding: 10px; margin: 5px 0; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; }
        .in-stock { background: #d4edda; }
        .out-stock { background: #fee2e2; }
    </style>
</head>
<body>
    <h1>🔍 Quick Search Test</h1>
    
    <div class="test-box">
        <h3>Test 1: Direct Database Search for 'k'</h3>
        <?php
        $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $conn->query("SELECT id, name, product_code, sale_price, stock FROM products WHERE name LIKE '%k%' OR product_code LIKE '%k%' ORDER BY name ASC LIMIT 10");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p>Found " . count($products) . " products with 'k' in name or code:</p>";
        foreach ($products as $product) {
            $canAdd = $product['stock'] > 0;
            $class = $canAdd ? 'in-stock' : 'out-stock';
            echo "<div class='product $class'>";
            echo "<strong>{$product['name']}</strong> ({$product['product_code']}) - Rs.{$product['sale_price']} - Stock: {$product['stock']}";
            echo "</div>";
        }
        ?>
    </div>
    
    <div class="test-box">
        <h3>Test 2: Frontend Search Test</h3>
        <input type="text" id="testSearch" placeholder="Type 'k' here..." style="width: 300px; padding: 10px; margin-bottom: 10px;">
        <button onclick="testSearch()" style="background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">Test Search</button>
        <div id="searchResults" style="margin-top: 20px;"></div>
    </div>
    
    <script>
    function testSearch() {
        const query = document.getElementById('testSearch').value.trim();
        const resultsDiv = document.getElementById('searchResults');
        
        console.log('Testing search for:', query);
        resultsDiv.innerHTML = '<p>🔍 Searching...</p>';
        
        const formData = new FormData();
        formData.append('action', 'search_product');
        formData.append('search', query);
        
        fetch('sale_clean.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            console.log('Search response:', data);
            resultsDiv.innerHTML = '';
            
            if (data.success && data.products && data.products.length > 0) {
                resultsDiv.innerHTML = '<div class="success">✅ Found ' + data.products.length + ' products</div>';
                data.products.forEach(product => {
                    const canAdd = product.stock > 0;
                    const className = canAdd ? 'in-stock' : 'out-stock';
                    resultsDiv.innerHTML += `
                        <div class="product ${className}" onclick="alert('Clicked: ${product.name}')">
                            <strong>${product.name}</strong> (${product.product_code}) - Rs.${product.sale_price} - Stock: ${product.stock}
                        </div>
                    `;
                });
            } else {
                resultsDiv.innerHTML = '<div class="error">❌ No products found or error occurred</div>';
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            resultsDiv.innerHTML = '<div class="error">❌ Search failed: ' + error.message + '</div>';
        });
    }
    
    // Auto-test on page load
    setTimeout(() => {
        document.getElementById('testSearch').value = 'k';
        testSearch();
    }, 1000);
    </script>
    
    <p><a href="sale_clean.php">← Back to Sale Page</a></p>
</body>
</html>
