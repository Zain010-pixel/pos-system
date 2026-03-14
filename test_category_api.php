<!DOCTYPE html>
<html>
<head>
    <title>Test Category API</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .result { background: #f5f5f5; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #ffebee; color: #c62828; }
        .success { background: #e8f5e8; color: #2e7d32; }
    </style>
</head>
<body>
    <h2>Testing Category API Endpoint</h2>
    
    <button onclick="testCategoryAPI()">Test Category Data API</button>
    <button onclick="testDirectQuery()">Test Direct Database Query</button>
    
    <div id="results"></div>
    
    <script>
    async function testCategoryAPI() {
        try {
            const response = await fetch('reports.php?action=category_data&format=json');
            const data = await response.json();
            
            document.getElementById('results').innerHTML = `
                <div class="result ${data.error ? 'error' : 'success'}">
                    <h3>API Response:</h3>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                    ${data.error ? `<p><strong>Error:</strong> ${data.error}</p>` : ''}
                </div>
            `;
        } catch (error) {
            document.getElementById('results').innerHTML = `
                <div class="result error">
                    <h3>Fetch Error:</h3>
                    <p>${error.message}</p>
                </div>
            `;
        }
    }
    
    async function testDirectQuery() {
        try {
            const response = await fetch('check_categories.php');
            const text = await response.text();
            
            document.getElementById('results').innerHTML = `
                <div class="result success">
                    <h3>Direct Database Query Results:</h3>
                    <div>${text}</div>
                </div>
            `;
        } catch (error) {
            document.getElementById('results').innerHTML = `
                <div class="result error">
                    <h3>Direct Query Error:</h3>
                    <p>${error.message}</p>
                </div>
            `;
        }
    }
    </script>
</body>
</html>
