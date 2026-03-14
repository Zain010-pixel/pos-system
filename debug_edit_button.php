<!DOCTYPE html>
<html>
<head>
    <title>Edit Button Debug</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .debug { background: #f0f0f0; padding: 15px; margin: 10px 0; border: 1px solid #333; }
        .success { background: #d4edda; }
        .error { background: #f8d7da; }
        button { padding: 10px 20px; margin: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Edit Button Debug Test</h1>
    
    <div class="debug">
        <h2>Step 1: Test editCustomer Function</h2>
        <button onclick="testEditFunction()">Test editCustomer(5)</button>
        <div id="functionResult"></div>
    </div>
    
    <div class="debug">
        <h2>Step 2: Open Customer Page</h2>
        <button onclick="openCustomerPage()">Open Customer Page</button>
        <p>On the customer page, try clicking the edit button and check console for errors</p>
    </div>
    
    <div class="debug">
        <h2>Step 3: Manual URL Test</h2>
        <button onclick="testManualURL()">Test Manual Redirect</button>
        <div id="urlResult"></div>
    </div>

    <script>
        function testEditFunction() {
            const resultDiv = document.getElementById('functionResult');
            resultDiv.innerHTML = 'Testing editCustomer function...';
            
            try {
                // Test if editCustomer function exists
                if (typeof editCustomer === 'function') {
                    resultDiv.innerHTML += '<br>✅ editCustomer function exists';
                    
                    // Call the function
                    editCustomer(5);
                    resultDiv.innerHTML += '<br>✅ editCustomer(5) called';
                } else {
                    resultDiv.innerHTML += '<br>❌ editCustomer function NOT found';
                }
            } catch (error) {
                resultDiv.innerHTML += '<br>❌ Error: ' + error.message;
            }
        }
        
        function openCustomerPage() {
            window.open('http://localhost/manzar-pos/customers.php', '_blank');
        }
        
        function testManualURL() {
            const resultDiv = document.getElementById('urlResult');
            resultDiv.innerHTML = 'Testing manual redirect...';
            
            try {
                window.location.href = 'customers.php?edit=5';
            } catch (error) {
                resultDiv.innerHTML += '<br>❌ Redirect error: ' + error.message;
            }
        }
        
        // Check for editCustomer function on page load
        window.addEventListener('load', function() {
            if (typeof editCustomer === 'function') {
                console.log('✅ editCustomer function is available');
            } else {
                console.error('❌ editCustomer function NOT found');
            }
        });
    </script>
</body>
</html>
