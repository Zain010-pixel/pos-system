<!DOCTYPE html>
<html>
<head>
    <title>Customer Edit Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .test-btn { padding: 10px 20px; margin: 10px; background: #007bff; color: white; border: none; cursor: pointer; }
        .result { margin: 10px 0; padding: 10px; border: 1px solid #ddd; }
    </style>
</head>
<body>
    <h1>Customer Edit Function Test</h1>
    
    <h2>Step 1: Test API Directly</h2>
    <button class="test-btn" onclick="testAPI()">Test Customer API (ID=1)</button>
    <div id="apiResult" class="result"></div>
    
    <h2>Step 2: Go to Customer Page</h2>
    <button class="test-btn" onclick="goToCustomers()">Open Customer Page</button>
    <p>On the customer page, click the edit button (pencil icon) next to any customer</p>
    
    <h2>Debug Console</h2>
    <p>Open browser console (F12) to see debug messages</p>
    
    <script>
        function testAPI() {
            const resultDiv = document.getElementById('apiResult');
            resultDiv.innerHTML = 'Testing API...';
            
            fetch('http://localhost/manzar-pos/api/customers.php?id=1', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(response => {
                console.log('API Status:', response.status);
                resultDiv.innerHTML += '<br>Status: ' + response.status;
                
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('API Data:', data);
                resultDiv.innerHTML += '<br><strong>✅ Success!</strong><br>';
                resultDiv.innerHTML += '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
                
                if (data.success) {
                    resultDiv.innerHTML += '<br>✅ Customer data loaded: ' + data.customer.name;
                } else {
                    resultDiv.innerHTML += '<br>❌ Error: ' + data.message;
                }
            })
            .catch(error => {
                console.error('API Error:', error);
                resultDiv.innerHTML += '<br><strong>❌ Error:</strong> ' + error.message;
            });
        }
        
        function goToCustomers() {
            window.open('http://localhost/manzar-pos/customers.php', '_blank');
        }
        
        // Auto-test API on page load
        window.addEventListener('load', function() {
            console.log('Page loaded. Testing API automatically...');
            testAPI();
        });
    </script>
</body>
</html>
