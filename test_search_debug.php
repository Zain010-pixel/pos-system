<?php
// Debug script to test search functionality
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<h2>🔍 Search Debug Tool</h2>";

// Test 1: Check database connection
echo "<h3>1. Database Connection Test</h3>";
try {
    $stmt = $conn->query("SELECT 1");
    echo "<p style='color: green;'>✅ Database connection successful</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// Test 2: Check products table
echo "<h3>2. Products Table Check</h3>";
try {
    $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
    $count = $stmt->fetch()['count'];
    echo "<p>Total products: <strong>" . $count . "</strong></p>";
    
    if ($count == 0) {
        echo "<p style='color: red;'>❌ No products found in database!</p>";
        echo "<p><a href='setup_database.php'>Click here to setup sample data</a></p>";
    } else {
        echo "<p style='color: green;'>✅ Products found in database</p>";
        
        // Show sample products
        $stmt = $conn->query("SELECT id, name, product_code, sale_price, stock FROM products ORDER BY name ASC LIMIT 10");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Sample Products:</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Code</th><th>Price</th><th>Stock</th></tr>";
        foreach ($products as $product) {
            echo "<tr>";
            echo "<td>" . $product['id'] . "</td>";
            echo "<td>" . $product['name'] . "</td>";
            echo "<td>" . $product['product_code'] . "</td>";
            echo "<td>Rs." . number_format($product['sale_price'], 2) . "</td>";
            echo "<td>" . $product['stock'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking products: " . $e->getMessage() . "</p>";
}

// Test 3: Simulate search request
echo "<h3>3. Search Functionality Test</h3>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_search'])) {
    $search = $_POST['test_search'] ?? '';
    
    echo "<p><strong>Testing search for:</strong> '" . htmlspecialchars($search) . "'</p>";
    
    try {
        if (empty($search)) {
            $query = "SELECT id, name, product_code, sale_price, stock 
                     FROM products 
                     WHERE stock > 0 
                     ORDER BY id DESC LIMIT 10";
            $stmt = $conn->prepare($query);
            $stmt->execute();
        } else {
            $query = "SELECT id, name, product_code, sale_price, stock 
                     FROM products 
                     WHERE (name LIKE :search OR product_code LIKE :search) 
                     ORDER BY name ASC LIMIT 20";
            $stmt = $conn->prepare($query);
            $searchParam = "%$search%";
            $stmt->bindParam(':search', $searchParam);
            $stmt->execute();
        }
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p><strong>Results found:</strong> " . count($products) . "</p>";
        
        if (count($products) > 0) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Name</th><th>Code</th><th>Price</th><th>Stock</th></tr>";
            foreach ($products as $product) {
                echo "<tr>";
                echo "<td>" . $product['id'] . "</td>";
                echo "<td>" . $product['name'] . "</td>";
                echo "<td>" . $product['product_code'] . "</td>";
                echo "<td>Rs." . number_format($product['sale_price'], 2) . "</td>";
                echo "<td>" . $product['stock'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Test JSON response
            header('Content-Type: application/json');
            echo "<h4>JSON Response (what the JavaScript expects):</h4>";
            echo "<pre style='background: #f5f5f5; padding: 10px;'>";
            echo json_encode(['success' => true, 'products' => $products], JSON_PRETTY_PRINT);
            echo "</pre>";
        } else {
            echo "<p style='color: orange;'>⚠️ No products found for search term: '" . htmlspecialchars($search) . "'</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Search error: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p>Use the form below to test search functionality</p>";
}

// Test 4: Check sale_clean.php endpoint
echo "<h3>4. Test sale_clean.php Search Endpoint</h3>";
?>
<form method="post" style="margin: 20px 0;">
    <label for="test_search">Search Term:</label>
    <input type="text" id="test_search" name="test_search" value="" placeholder="Type 'laptop', 'mouse', etc.">
    <button type="submit">Test Search</button>
</form>

<script>
function testSaleCleanEndpoint() {
    const resultsDiv = document.getElementById('endpointResults');
    resultsDiv.innerHTML = 'Testing...';
    
    fetch('sale_clean.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=search_product&search=laptop'
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        resultsDiv.innerHTML = '<h4>Endpoint Response:</h4><pre style="background: #f5f5f5; padding: 10px;">' + JSON.stringify(data, null, 2) + '</pre>';
    })
    .catch(error => {
        console.error('Error:', error);
        resultsDiv.innerHTML = '<p style="color: red;">Error: ' + error.message + '</p>';
    });
}
</script>

<button onclick="testSaleCleanEndpoint()">Test sale_clean.php Endpoint</button>
<div id="endpointResults"></div>

<hr>

<h3>5. Quick Setup (if needed)</h3>
<p>If no products exist, click below to add sample data:</p>
<a href="setup_database.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Setup Sample Data</a>

<p><a href="sale_clean.php">Go to Sale Page</a></p>
</body>
</html>
