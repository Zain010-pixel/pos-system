<!DOCTYPE html>
<html>
<head>
    <title>Working Search Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .product-item { 
            padding: 15px; 
            margin: 10px 0; 
            border: 1px solid #ddd; 
            border-radius: 8px; 
            background: #f9f9f9; 
            cursor: pointer;
        }
        .product-item:hover { background: #e9e9e9; }
        .in-stock { color: green; font-weight: bold; }
        .out-stock { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <h2>Product Search Test</h2>
    
    <input type="text" id="searchInput" placeholder="Search products..." style="width: 300px; padding: 10px; margin-bottom: 10px;">
    <button onclick="testSearch('')">Show All</button>
    <button onclick="testSearch('laptop')">Search Laptop</button>
    <button onclick="testSearch('mouse')">Search Mouse</button>
    
    <div id="results"></div>
    
    <script>
    // Test with hardcoded data first
    const allProducts = [
        {id: 1, name: 'Laptop Dell Core i5', product_code: 'PRD001', sale_price: 45000, stock: 10},
        {id: 2, name: 'Wireless Mouse', product_code: 'PRD002', sale_price: 1500, stock: 50},
        {id: 3, name: 'Mechanical Keyboard', product_code: 'PRD003', sale_price: 2000, stock: 30},
        {id: 4, name: 'Samsung Monitor', product_code: 'PRD004', sale_price: 12000, stock: 15},
        {id: 5, name: 'USB Cable', product_code: 'PRD005', sale_price: 200, stock: 100}
    ];
    
    function testSearch(query) {
        console.log('Searching for:', query);
        const resultsDiv = document.getElementById('results');
        resultsDiv.innerHTML = '<h3>Results for: "' + query + '"</h3>';
        
        let filtered = allProducts;
        if (query.length > 0) {
            filtered = allProducts.filter(p => 
                p.name.toLowerCase().includes(query.toLowerCase()) || 
                p.product_code.toLowerCase().includes(query.toLowerCase())
            );
        }
        
        if (filtered.length === 0) {
            resultsDiv.innerHTML += '<p>No products found</p>';
            return;
        }
        
        filtered.forEach(product => {
            const canAdd = product.stock > 0;
            const stockClass = canAdd ? 'in-stock' : 'out-stock';
            const stockText = canAdd ? 'In Stock (' + product.stock + ')' : 'Out of Stock';
            
            resultsDiv.innerHTML += `
                <div class="product-item" onclick="handleClick(${product.id}, '${product.name}', ${product.stock})">
                    <h4>${product.name}</h4>
                    <p>Code: ${product.product_code}</p>
                    <p>Price: Rs.${product.sale_price}</p>
                    <p class="${stockClass}">${stockText}</p>
                </div>
            `;
        });
    }
    
    function handleClick(id, name, stock) {
        if (stock > 0) {
            alert('Would add to cart: ' + name + ' (ID: ' + id + ')');
        } else {
            alert('Product is out of stock: ' + name);
        }
    }
    
    // Test on load
    testSearch('');
    </script>
</body>
</html>
