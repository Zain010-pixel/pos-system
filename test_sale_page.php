<!DOCTYPE html>
<html>
<head>
    <title>Sale Page Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-2xl font-bold mb-6">🧪 Sale Page JavaScript Test</h1>
        
        <div class="bg-white p-6 rounded-lg shadow mb-6">
            <h2 class="text-xl font-semibold mb-4">JavaScript Status Check</h2>
            <div id="status" class="space-y-2"></div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow mb-6">
            <h2 class="text-xl font-semibold mb-4">Lucide Icons Test</h2>
            <div id="icons-test">
                <i data-lucide="search" class="w-6 h-6"></i>
                <i data-lucide="user" class="w-6 h-6"></i>
                <i data-lucide="shopping-cart" class="w-6 h-6"></i>
            </div>
            <div id="icons-status" class="mt-4"></div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow mb-6">
            <h2 class="text-xl font-semibold mb-4">Event Listener Test</h2>
            <input type="text" id="test-input" placeholder="Type here to test events..." 
                   class="w-full px-4 py-2 border rounded-lg">
            <div id="event-output" class="mt-4 text-sm text-gray-600"></div>
        </div>
        
        <div class="bg-white p-6 rounded-lg shadow">
            <h2 class="text-xl font-semibold mb-4">AJAX Test</h2>
            <button onclick="testAJAX()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
                Test AJAX Request
            </button>
            <div id="ajax-output" class="mt-4 text-sm text-gray-600"></div>
        </div>
    </div>

    <script>
        // Test JavaScript functionality
        function runTests() {
            const status = document.getElementById('status');
            let results = [];
            
            // Test 1: Lucide availability
            if (typeof lucide !== 'undefined') {
                results.push('✅ Lucide library loaded');
                
                // Test 2: Lucide createIcons
                try {
                    lucide.createIcons();
                    results.push('✅ Lucide createIcons() works');
                    
                    // Check if icons were created
                    setTimeout(() => {
                        const icons = document.querySelectorAll('[data-lucide] svg');
                        if (icons.length > 0) {
                            document.getElementById('icons-status').innerHTML = '✅ Icons rendered successfully';
                        } else {
                            document.getElementById('icons-status').innerHTML = '❌ Icons not rendered';
                        }
                    }, 100);
                } catch (e) {
                    results.push('❌ Lucide createIcons() failed: ' + e.message);
                }
            } else {
                results.push('❌ Lucide library not loaded');
            }
            
            // Test 3: Event listeners
            try {
                const input = document.getElementById('test-input');
                input.addEventListener('input', function(e) {
                    document.getElementById('event-output').textContent = 'Event triggered: ' + e.target.value;
                });
                results.push('✅ Event listeners work');
            } catch (e) {
                results.push('❌ Event listeners failed: ' + e.message);
            }
            
            // Test 4: DOM ready
            if (document.readyState === 'complete') {
                results.push('✅ DOM fully loaded');
            } else {
                results.push('⚠️ DOM still loading');
            }
            
            status.innerHTML = results.map(r => `<div class="p-2 rounded ${r.startsWith('✅') ? 'bg-green-100 text-green-800' : r.startsWith('❌') ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'}">${r}</div>`).join('');
        }
        
        // Test AJAX functionality
        function testAJAX() {
            const output = document.getElementById('ajax-output');
            output.innerHTML = 'Testing AJAX...';
            
            fetch('test_search_ajax.php', {
                method: 'POST',
                body: 'action=search_product&search=test'
            })
            .then(response => {
                output.innerHTML = `Response status: ${response.status}`;
                return response.json();
            })
            .then(data => {
                output.innerHTML = `✅ AJAX Success: ${JSON.stringify(data)}`;
            })
            .catch(error => {
                output.innerHTML = `❌ AJAX Error: ${error.message}`;
            });
        }
        
        // Run tests when page loads
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(runTests, 100);
        });
    </script>
</body>
</html>
