<!DOCTYPE html>
<html>
<head>
    <title>Minimal Working Search</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f8f9fa; }
        .search-container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .search-input { width: 100%; padding: 15px; border: 2px solid #ddd; border-radius: 8px; font-size: 16px; margin-bottom: 20px; box-sizing: border-box; }
        .product { padding: 20px; margin: 10px 0; border: 1px solid #e0e0e0; border-radius: 8px; background: #f8f9fa; cursor: pointer; transition: all 0.3s; }
        .product:hover { background: #e8f5e8; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .product-name { font-size: 18px; font-weight: 600; color: #1f2937; margin-bottom: 8px; }
        .product-code { font-size: 14px; color: #6b7280; margin-bottom: 8px; }
        .product-price { font-size: 20px; font-weight: 700; color: #1f2937; }
        .stock-badge { display: inline-block; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: bold; margin-bottom: 8px; }
        .in-stock { background: #10b981; color: white; }
        .out-stock { background: #ef4444; color: white; }
        .add-button { background: #3b82f6; color: white; padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; margin-top: 10px; }
        .add-button:hover { background: #2563eb; }
        .no-stock { background: #6b7280; cursor: not-allowed; }
    </style>
</head>
<body>
    <div class="search-container">
        <h1>🔍 Product Search</h1>
        <p>Search for products or leave empty to see all products</p>
        
        <input type="text" id="searchInput" class="search-input" placeholder="Search products...">
        
        <div id="results"></div>
    </div>
    
    <script>
        const searchInput = document.getElementById('searchInput');
        const resultsDiv = document.getElementById('results');
        
        // Test data
        const products = [
            {id: 1, name: 'Laptop Dell Core i5', product_code: 'PRD001', sale_price: 45000, stock: 10},
            {id: 2, name: 'Wireless Mouse', product_code: 'PRD002', sale_price: 1500, stock: 50},
            {id: 3, name: 'Mechanical Keyboard', product_code: 'PRD003', sale_price: 2000, stock: 30},
            {id: 4, name: 'Samsung Monitor', product_code: 'PRD004', sale_price: 12000, stock: 15},
            {id: 5, name: 'USB Cable', product_code: 'PRD005', sale_price: 200, stock: 100}
        ];
        
        function search(query) {
            console.log('Searching for:', query);
            resultsDiv.innerHTML = '';
            
            let filtered = products;
            if (query && query.length > 0) {
                const searchTerm = query.toLowerCase();
                filtered = products.filter(p => 
                    p.name.toLowerCase().includes(searchTerm) || 
                    p.product_code.toLowerCase().includes(searchTerm)
                );
            }
            
            if (filtered.length === 0) {
                resultsDiv.innerHTML = '<p style="text-align: center; padding: 40px; color: #666;">📦 No products found</p>';
                return;
            }
            
            filtered.forEach(product => {
                const canAdd = product.stock > 0;
                const stockClass = canAdd ? 'in-stock' : 'out-stock';
                const stockText = canAdd ? 'IN STOCK' : 'OUT OF STOCK';
                const buttonClass = canAdd ? 'add-button' : 'add-button no-stock';
                const buttonText = canAdd ? 'Add to Cart' : 'Out of Stock';
                
                const productDiv = document.createElement('div');
                productDiv.className = 'product';
                productDiv.innerHTML = `
                    <div class="product-name">${product.name}</div>
                    <div class="product-code">📋 ${product.product_code}</div>
                    <div class="product-price">Rs.${product.sale_price.toLocaleString()}</div>
                    <div class="stock-badge ${stockClass}">${stockText} (${product.stock} units)</div>
                    ${canAdd ? `<button class="${buttonClass}" onclick="addToCart(${product.id}, '${product.name}')">${buttonText}</button>` : ''}
                `;
                
                resultsDiv.appendChild(productDiv);
            });
        }
        
        // Event listeners
        searchInput.addEventListener('input', function() {
            search(this.value);
        });
        
        searchInput.addEventListener('keyup', function() {
            search(this.value);
        });
        
        // Show all products on load
        search('');
    </script>
</body>
</html>
