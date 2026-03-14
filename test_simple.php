<!DOCTYPE html>
<html>
<head>
    <title>Simple Test</title>
</head>
<body>
    <h2>Simple JavaScript Test</h2>
    
    <button onclick="test1()">Test 1 - Alert</button>
    <button onclick="test2()">Test 2 - Console</button>
    <button onclick="test3()">Test 3 - DOM</button>
    
    <div id="testDiv" style="margin: 20px; padding: 20px; background: #f0f0f0;"></div>
    
    <script>
    function test1() {
        alert('JavaScript is working!');
    }
    
    function test2() {
        console.log('Console logging is working!');
    }
    
    function test3() {
        document.getElementById('testDiv').innerHTML = 'DOM manipulation is working!';
    }
    </script>
    
    <h2>Test sale_clean.php functions</h2>
    <button onclick="testSearchManually()">Test Search Function</button>
    <button onclick="testEmptySearch()">Test Empty Search</button>
    <button onclick="testDirectSearch()">Test Direct Search</button>
    
    <div id="searchResults" style="margin: 20px; padding: 20px; background: #e0e0e0;"></div>
    
    <script>
    // Copy the functions from sale_clean.php to test them
    function testSearchManually() {
        console.log('Manual test search triggered');
        alert('testSearchManually function called!');
    }

    function testEmptySearch() {
        console.log('Empty search test triggered');
        alert('testEmptySearch function called!');
    }

    function testDirectSearch() {
        console.log('Direct search test triggered');
        const resultsContainer = document.getElementById('searchResults');
        
        if (resultsContainer) {
            resultsContainer.innerHTML = 'Direct search test worked!';
            resultsContainer.style.display = 'block';
        } else {
            alert('searchResults container not found!');
        }
    }
    </script>
</body>
</html>
