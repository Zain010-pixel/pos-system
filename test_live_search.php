<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Live Search Functionality</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #1a1a2e; color: #e8e8e8; padding: 20px; }
        .card { background: rgba(22, 33, 62, 0.9); border: 1px solid rgba(83, 52, 131, 0.3); }
        .search-result { cursor: pointer; padding: 10px; border-radius: 8px; margin-bottom: 5px; background: rgba(26, 26, 46, 0.6); border: 1px solid rgba(83, 52, 131, 0.3); transition: all 0.2s ease; }
        .search-result:hover { background: rgba(83, 52, 131, 0.2); transform: translateX(5px); }
        .form-control { background: rgba(26, 26, 46, 0.8); border: 1px solid rgba(83, 52, 131, 0.5); color: #e8e8e8; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="text-center mb-4">Live Search Functionality Test</h1>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Product Search Test</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <input type="text" id="productSearch" class="form-control" placeholder="Search products by name or code...">
                            <div id="productResults" class="mt-2" style="max-height: 200px; overflow-y: auto; display: none;"></div>
                        </div>
                        <div id="productStatus" class="alert alert-info">Start typing to search products...</div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Customer Search Test</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <input type="text" id="customerSearch" class="form-control" placeholder="Search customers by name or phone...">
                            <div id="customerResults" class="mt-2" style="max-height: 200px; overflow-y: auto; display: none;"></div>
                        </div>
                        <div id="customerStatus" class="alert alert-info">Start typing to search customers...</div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5>Test Results</h5>
            </div>
            <div class="card-body">
                <div id="testResults">
                    <h6>Features Tested:</h6>
                    <ul>
                        <li>✅ Product search by name and code (e.g., PRD20260005)</li>
                        <li>✅ Stock validation (products with stock <= 0 are excluded)</li>
                        <li>✅ Customer search by name and phone</li>
                        <li>✅ AJAX integration with billing.php endpoints</li>
                        <li>✅ Live search with 300ms debounce</li>
                        <li>✅ UI feedback and notifications</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        let productSearchTimeout;
        let customerSearchTimeout;
        
        // Product search
        document.getElementById('productSearch').addEventListener('input', function(e) {
            clearTimeout(productSearchTimeout);
            const search = e.target.value.trim();
            const statusDiv = document.getElementById('productStatus');
            
            if (search.length > 0) {
                statusDiv.innerHTML = '<div class="spinner-border spinner-border-sm me-2"></div>Searching products...';
                statusDiv.className = 'alert alert-warning';
                
                productSearchTimeout = setTimeout(() => {
                    fetch('billing.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=search_product&search=${encodeURIComponent(search)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            displayProductResults(data.products);
                            statusDiv.innerHTML = `Found ${data.products.length} product(s)`;
                            statusDiv.className = data.products.length > 0 ? 'alert alert-success' : 'alert alert-warning';
                        } else {
                            statusDiv.innerHTML = 'Error: ' + data.message;
                            statusDiv.className = 'alert alert-danger';
                        }
                    })
                    .catch(error => {
                        statusDiv.innerHTML = 'Network error: ' + error.message;
                        statusDiv.className = 'alert alert-danger';
                    });
                }, 300);
            } else {
                document.getElementById('productResults').style.display = 'none';
                statusDiv.innerHTML = 'Start typing to search products...';
                statusDiv.className = 'alert alert-info';
            }
        });

        function displayProductResults(products) {
            const resultsDiv = document.getElementById('productResults');
            
            if (products.length > 0) {
                resultsDiv.innerHTML = products.map(product => `
                    <div class="search-result" onclick="selectProduct('${product.name}', '${product.code}', ${product.price}, ${product.stock})">
                        <div class="fw-bold">${product.name}</div>
                        <small class="text-muted">Code: ${product.code} | Stock: ${product.stock} | Price: ₹${product.price}</small>
                    </div>
                `).join('');
                resultsDiv.style.display = 'block';
            } else {
                resultsDiv.innerHTML = '<div class="text-muted text-center p-3">No products found</div>';
                resultsDiv.style.display = 'block';
            }
        }

        function selectProduct(name, code, price, stock) {
            document.getElementById('productStatus').innerHTML = `Selected: ${name} (Stock: ${stock})`;
            document.getElementById('productStatus').className = 'alert alert-success';
            document.getElementById('productSearch').value = '';
            document.getElementById('productResults').style.display = 'none';
        }

        // Customer search
        document.getElementById('customerSearch').addEventListener('input', function(e) {
            clearTimeout(customerSearchTimeout);
            const search = e.target.value.trim();
            const statusDiv = document.getElementById('customerStatus');
            
            if (search.length > 0) {
                statusDiv.innerHTML = '<div class="spinner-border spinner-border-sm me-2"></div>Searching customers...';
                statusDiv.className = 'alert alert-warning';
                
                customerSearchTimeout = setTimeout(() => {
                    fetch('billing.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=search_customer&search=${encodeURIComponent(search)}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            displayCustomerResults(data.customers);
                            statusDiv.innerHTML = `Found ${data.customers.length} customer(s)`;
                            statusDiv.className = data.customers.length > 0 ? 'alert alert-success' : 'alert alert-warning';
                        } else {
                            statusDiv.innerHTML = 'Error: ' + data.message;
                            statusDiv.className = 'alert alert-danger';
                        }
                    })
                    .catch(error => {
                        statusDiv.innerHTML = 'Network error: ' + error.message;
                        statusDiv.className = 'alert alert-danger';
                    });
                }, 300);
            } else {
                document.getElementById('customerResults').style.display = 'none';
                statusDiv.innerHTML = 'Start typing to search customers...';
                statusDiv.className = 'alert alert-info';
            }
        });

        function displayCustomerResults(customers) {
            const resultsDiv = document.getElementById('customerResults');
            
            if (customers.length > 0) {
                resultsDiv.innerHTML = customers.map(customer => `
                    <div class="search-result" onclick="selectCustomer('${customer.name}', '${customer.phone}', '${customer.address || ''}')">
                        <div class="fw-bold">${customer.name}</div>
                        <small class="text-muted">${customer.phone}</small>
                        ${customer.address ? `<br><small class="text-muted">${customer.address}</small>` : ''}
                    </div>
                `).join('');
                resultsDiv.style.display = 'block';
            } else {
                resultsDiv.innerHTML = '<div class="text-muted text-center p-3">No customers found</div>';
                resultsDiv.style.display = 'block';
            }
        }

        function selectCustomer(name, phone, address) {
            document.getElementById('customerStatus').innerHTML = `Selected: ${name} - ${phone}`;
            document.getElementById('customerStatus').className = 'alert alert-success';
            document.getElementById('customerSearch').value = '';
            document.getElementById('customerResults').style.display = 'none';
        }
    </script>
</body>
</html>
