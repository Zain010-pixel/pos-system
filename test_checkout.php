<!DOCTYPE html>
<html>
<head>
    <title>Checkout Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .test-result { margin: 10px 0; padding: 10px; border-radius: 4px; }
        .success { background: #dcfce7; color: #22c55e; }
        .error { background: #fef2f2; color: #ef4444; }
        .info { background: #eff6ff; color: #3b82f6; }
        button { padding: 10px 20px; background: #3b82f6; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #2563eb; }
    </style>
</head>
<body>
    <h1>🧪 Checkout Functionality Test</h1>
    
    <div id="testResults"></div>
    
    <button onclick="testCheckout()">Test Complete Sale</button>
    
    <script>
        function addResult(message, type = 'info') {
            const resultsDiv = document.getElementById('testResults');
            const div = document.createElement('div');
            div.className = `test-result ${type}`;
            div.innerHTML = message;
            resultsDiv.appendChild(div);
        }
        
        function testCheckout() {
            addResult('🔄 Starting checkout test...', 'info');
            
            // Test 1: Check if billing.php is accessible
            fetch('billing.php')
                .then(response => {
                    if (response.ok) {
                        addResult('✅ billing.php is accessible', 'success');
                        testSyncCart();
                    } else {
                        addResult('❌ billing.php not accessible', 'error');
                    }
                })
                .catch(error => {
                    addResult('❌ Error accessing billing.php: ' + error.message, 'error');
                });
        }
        
        function testSyncCart() {
            addResult('🔄 Testing cart sync...', 'info');
            
            const testCart = {
                '1': {
                    'id': 1,
                    'name': 'Test Product',
                    'price': 10.00,
                    'quantity': 2,
                    'total': 20.00
                }
            };
            
            const testCartSummary = {
                'subtotal': 20.00,
                'discount': 0,
                'tax': 1.00,
                'total': 21.00,
                'profit': 5.00
            };
            
            const formData = new FormData();
            formData.append('cart', JSON.stringify(testCart));
            formData.append('cart_summary', JSON.stringify(testCartSummary));
            
            fetch('billing.php?action=sync_cart', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addResult('✅ Cart sync successful', 'success');
                    testCheckoutProcess();
                } else {
                    addResult('❌ Cart sync failed: ' + data.message, 'error');
                }
            })
            .catch(error => {
                addResult('❌ Cart sync error: ' + error.message, 'error');
            });
        }
        
        function testCheckoutProcess() {
            addResult('🔄 Testing checkout process...', 'info');
            
            const checkoutData = new FormData();
            checkoutData.append('customer_id', '');
            checkoutData.append('payment_method', 'cash');
            checkoutData.append('paid_amount', '25.00');
            
            fetch('billing.php?action=checkout', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: checkoutData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addResult('✅ Checkout successful!', 'success');
                    addResult(`📄 Invoice created: ${data.invoice_number}`, 'success');
                    addResult(`🆔 Invoice ID: ${data.invoice_id}`, 'success');
                } else {
                    addResult('❌ Checkout failed: ' + data.message, 'error');
                }
            })
            .catch(error => {
                addResult('❌ Checkout error: ' + error.message, 'error');
            });
        }
        
        // Test page load
        addResult('📄 Checkout test page loaded', 'info');
        addResult('🔍 Click "Test Complete Sale" to run tests', 'info');
    </script>
</body>
</html>
