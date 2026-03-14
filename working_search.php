<!DOCTYPE html>
<html>
<head>
    <title>Working Product Search</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .search-box { width: 100%; padding: 15px; border: 2px solid #ddd; border-radius: 8px; font-size: 16px; margin-bottom: 20px; }
        .product-item { 
            padding: 20px; 
            margin: 10px 0; 
            border: 1px solid #e0e0e0; 
            border-radius: 8px; 
            cursor: pointer;
            transition: all 0.3s;
        }
        .product-item:hover { 
            background: #f0f9ff; 
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .in-stock { 
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        .out-stock { 
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }
        .stock-badge { 
            padding: 4px 8px; 
            border-radius: 20px; 
            font-size: 11px; 
            font-weight: bold;
        }
        .price { font-size: 18px; font-weight: bold; color: #1e293b; }
        .product-name { font-size: 16px; font-weight: 600; margin-bottom: 5px; }
        .product-code { font-size: 12px; color: #6b7280; margin-bottom: 8px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛒 Manzar POS - Product Search</h1>
        <p style="color: #666; margin-bottom: 20px;">Type to search products, or leave empty to see all products</p>
        
        <input type="text" id="searchInput" class="search-box" placeholder="🔍 Search products by name or code...">
        
        <div id="results"></div>
    </div>
    
    <script>
        // Test with real database data
        const searchInput = document.getElementById('searchInput');
        const resultsDiv = document.getElementById('results');
        
        function performSearch() {
            const query = searchInput.value.trim();
            console.log('Searching for:', query);
            
            // Show loading
            resultsDiv.innerHTML = '<div style="text-align: center; padding: 40px; color: #666;">🔍 Searching...</div>';
            
            // Real database call
            const formData = new FormData();
            formData.append('action', 'search_product');
            formData.append('search', query);
            
            fetch('sale_clean.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                console.log('Database response:', data);
                displayResults(data);
            })
            .catch(error => {
                console.error('Search error:', error);
                resultsDiv.innerHTML = '<div style="text-align: center; padding: 40px; color: red;">❌ Error: ' + error.message + '</div>';
            });
        }
        
        function displayResults(data) {
            resultsDiv.innerHTML = '';
            
            if (!data.success) {
                resultsDiv.innerHTML = '<div style="text-align: center; padding: 40px; color: red;">❌ Error: ' + (data.message || 'Unknown error') + '</div>';
                return;
            }
            
            if (!data.products || data.products.length === 0) {
                resultsDiv.innerHTML = '<div style="text-align: center; padding: 40px; color: #666;">📦 No products found</div>';
                return;
            }
            
            // Display products
            data.products.forEach(product => {
                const canAdd = product.stock > 0;
                const stockClass = canAdd ? 'in-stock' : 'out-stock';
                const stockText = canAdd ? '✓ In Stock' : '✗ Out of Stock';
                
                const productDiv = document.createElement('div');
                productDiv.className = 'product-item ' + stockClass;
                productDiv.innerHTML = `
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div style="flex: 1;">
                            <div class="product-name">${product.name}</div>
                            <div class="product-code">Code: ${product.product_code}</div>
                            <div style="display: flex; align-items: center; gap: 10px; margin-top: 8px;">
                                <span class="stock-badge ${stockClass}">${stockText}</span>
                                <span style="font-size: 14px; color: #666;">Stock: ${product.stock}</span>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div class="price">Rs.${parseFloat(product.sale_price).toFixed(2)}</div>
                            <div style="font-size: 12px; margin-top: 5px;">${canAdd ? '👆 Click to add' : '❌ Out of stock'}</div>
                        </div>
                    </div>
                `;
                
                if (canAdd) {
                    productDiv.onclick = function() {
                        alert('✅ Would add to cart: ${product.name}\\nID: ${product.id}\\nPrice: Rs.${product.sale_price}\\nThis confirms the search is working!');
                    };
                } else {
                    productDiv.onclick = function() {
                        alert('❌ Product is out of stock: ${product.name}');
                    };
                }
                
                resultsDiv.appendChild(productDiv);
            });
        }
        
        // Event listeners
        searchInput.addEventListener('input', performSearch);
        searchInput.addEventListener('keyup', performSearch);
        
        // Load all products on page load
        setTimeout(performSearch, 100);
    </script>
</body>
</html>
