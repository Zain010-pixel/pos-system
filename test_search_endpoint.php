<!DOCTYPE html>
<html>
<head>
    <title>Test Search Endpoint</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .product { 
            padding: 15px; 
            margin: 10px 0; 
            border: 1px solid #ddd; 
            border-radius: 8px; 
            background: #f9f9f9; 
            cursor: pointer;
        }
        .product:hover { background: #e9e9e9; }
    </style>
</head>
<body>
    <h2>Test Search Endpoint Directly</h2>
    
    <button onclick="testEndpoint('')">Test Empty Search</button>
    <button onclick="testEndpoint('laptop')">Test Search 'laptop'</button>
    <button onclick="testEndpoint('mouse')">Test Search 'mouse'</button>
    
    <div id="results"></div>
    
    <script>
    function testEndpoint(searchTerm) {
        console.log('Testing endpoint with search:', searchTerm);
        
        const formData = new FormData();
        formData.append('action', 'search_product');
        formData.append('search', searchTerm);
        
        fetch('sale_clean.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Response data:', data);
            displayResults(data);
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('results').innerHTML = '<p style="color: red;">Error: ' + error.message + '</p>';
        });
    }
    
    function displayResults(data) {
        const resultsDiv = document.getElementById('results');
        resultsDiv.innerHTML = '<h3>Results:</h3>';
        
        if (data.success && data.products) {
            if (data.products.length === 0) {
                resultsDiv.innerHTML += '<p>No products found</p>';
            } else {
                data.products.forEach(product => {
                    resultsDiv.innerHTML += `
                        <div class="product">
                            <h4>${product.name} (${product.product_code})</h4>
                            <p>Price: Rs.${product.sale_price}</p>
                            <p>Stock: ${product.stock}</p>
                            <p><strong>Status: ${product.stock > 0 ? 'In Stock' : 'Out of Stock'}</strong></p>
                        </div>
                    `;
                });
            }
        } else {
            resultsDiv.innerHTML += '<p style="color: red;">Error: ' + (data.message || 'Unknown error') + '</p>';
        }
    }
    
    // Test on load
    testEndpoint('');
    </script>
</body>
</html>
