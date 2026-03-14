<!DOCTYPE html>
<html>
<head>
    <title>Test Search Result</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .result { margin: 10px 0; padding: 15px; border-radius: 8px; }
        .success { background: #d4edda; color: white; padding: 10px; border-radius: 4px; }
        .error { background: #fee2e2; color: white; padding: 10px; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>🔍 Search Test Results</h1>
    
    <?php
    // Test the search functionality
    $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "<div class='result'>";
    
    // Test 1: Check if search endpoint works correctly
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'search_product') {
        $search = $_POST['search'] ?? 'k';
        
        echo "<h3>Testing search for: <strong>' . htmlspecialchars($search) . '</strong></h3>";
        
        // Execute the exact same query as the frontend
        $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock FROM products WHERE name LIKE ? OR product_code LIKE ? ORDER BY name ASC LIMIT 20");
        $stmt->execute(['search' => "%$search%"]);
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>SQL Query: <code>" . htmlspecialchars("SELECT id, name, product_code, sale_price, stock FROM products WHERE name LIKE ? OR product_code LIKE ? ORDER BY name ASC LIMIT 20") . "</code></h4>";
        echo "<h4>Search parameter: <code>" . htmlspecialchars("%$search%") . "</code></h4>";
        echo "<h4>Results found: " . count($products) . "</h4>";
        
        if ($products && count($products) > 0) {
            echo "<div class='success'>✅ SUCCESS: Found " . count($products) . " products with 'k'</div>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
            echo "<tr style='background: #e8f5e8;'><th>ID</th><th>Name</th><th>Code</th><th>Price</th><th>Stock</th></tr>";
            
            foreach ($products as $product) {
                $canAdd = $product['stock'] > 0;
                $bgColor = $canAdd ? '#d4edda' : '#fee2e2';
                echo "<tr>";
                echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$product['id']}</td>";
                echo "<td style='padding: 8px; border: 1px solid #ddd; background: $bgColor;'>{$product['name']}</td>";
                echo "<td style='padding: 8px; border: 1px solid #ddd; font-family: monospace;'>{$product['product_code']}</td>";
                echo "<td style='padding: 8px; border: 1px solid #ddd;'>Rs.{$product['sale_price']}</td>";
                echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$product['stock']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<div class='error'>❌ FAILED: No products found for 'k'</div>";
        }
        
        echo "</div>";
    } else {
        echo "<div class='error'>❌ Please use POST method</div>";
    }
    ?>
    
    <hr>
    
    <h2>🎯 What This Means:</h2>
    <div class="result">
        <p><strong>If SUCCESS:</strong> The search logic in sale_clean.php is working correctly when you type "k".</p>
        <p><strong>If FAILED:</strong> There might be an issue with the search endpoint or the frontend isn't calling it correctly.</p>
    </div>
    
    <script>
    // Auto-test the search
    setTimeout(function() {
        const formData = new FormData();
        formData.append('action', 'search_product');
        formData.append('search', 'k');
        
        fetch('sale_clean.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.products && data.products.length > 0) {
                alert('✅ SUCCESS: Found ' + data.products.length + ' products with "k"');
            } else {
                alert('❌ FAILED: No products found');
            }
        })
        .catch(error => {
            alert('❌ ERROR: ' + error.message);
        });
    }, 1000);
    </script>
    
    <p><a href="sale_clean.php">← Back to Sale Page</a></p>
</body>
</html>
