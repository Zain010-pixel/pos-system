<?php
// Test script to check products and search functionality
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<h2>Database Connection Test</h2>";

// Check if products table exists and has data
try {
    $checkQuery = "SELECT COUNT(*) as product_count FROM products LIMIT 1";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->execute();
    $productCount = $checkStmt->fetchColumn();
    echo "<p>Products table count: " . $productCount . "</p>";
    
    if ($productCount > 0) {
        // Get sample products
        $query = "SELECT id, name, product_code, sale_price, stock FROM products ORDER BY id DESC LIMIT 5";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Sample Products:</h3>";
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Name</th><th>Code</th><th>Price</th><th>Stock</th></tr>";
        foreach ($products as $product) {
            echo "<tr>";
            echo "<td>" . $product['id'] . "</td>";
            echo "<td>" . $product['name'] . "</td>";
            echo "<td>" . $product['product_code'] . "</td>";
            echo "<td>" . $product['sale_price'] . "</td>";
            echo "<td>" . $product['stock'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Test search functionality
        echo "<h3>Search Test:</h3>";
        
        // Test empty search
        $query = "SELECT id, name, product_code, sale_price, stock FROM products WHERE stock > 0 ORDER BY id DESC LIMIT 3";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Empty search (recent products with stock): " . count($products) . " found</p>";
        
        // Test search with a common term
        $searchTerm = "laptop";
        $query = "SELECT id, name, product_code, sale_price, stock FROM products WHERE (name LIKE ? OR product_code LIKE ?) AND stock > 0 ORDER BY name ASC LIMIT 5";
        $stmt = $conn->prepare($query);
        $searchParam = "%$searchTerm%";
        $stmt->bindParam(1, $searchParam);
        $stmt->bindParam(2, $searchParam);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<p>Search for '$searchTerm': " . count($products) . " found</p>";
        
    } else {
        echo "<p style='color: red;'>No products found in database!</p>";
        
        // Add some sample products for testing
        echo "<h3>Adding Sample Products...</h3>";
        $sampleProducts = [
            ['Dell Laptop', 'PRD20240001', 45000, 10],
            ['HP Mouse', 'PRD20240002', 1500, 50],
            ['Keyboard', 'PRD20240003', 2000, 30],
            ['Monitor', 'PRD20240004', 12000, 15],
            ['USB Cable', 'PRD20240005', 200, 100]
        ];
        
        foreach ($sampleProducts as $product) {
            $insertQuery = "INSERT INTO products (name, product_code, sale_price, stock) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($insertQuery);
            $stmt->execute([$product[0], $product[1], $product[2], $product[3]]);
            echo "<p>Added: " . $product[0] . " (Code: " . $product[1] . ")</p>";
        }
        
        echo "<p style='color: green;'>Sample products added successfully!</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

// Test the AJAX search endpoint
echo "<h2>AJAX Search Endpoint Test</h2>";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_search'])) {
    $search = $_POST['test_search'] ?? '';
    
    try {
        if (empty($search)) {
            $query = "SELECT id, name, product_code, sale_price, stock FROM products WHERE stock > 0 ORDER BY id DESC LIMIT 10";
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $query = "SELECT id, name, product_code, sale_price, stock FROM products WHERE (name LIKE ? OR product_code LIKE ?) AND stock > 0 ORDER BY name ASC LIMIT 20";
            $stmt = $conn->prepare($query);
            $searchParam = "%$search%";
            $stmt->bindParam(1, $searchParam);
            $stmt->bindParam(2, $searchParam);
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'products' => $products]);
        exit;
        
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Test Products</title>
</head>
<body>
    <h2>Test AJAX Search</h2>
    <form method="post">
        <input type="text" name="test_search" placeholder="Search term...">
        <button type="submit">Test Search</button>
    </form>
    
    <h2>Test sale_clean.php Search</h2>
    <button onclick="testSaleCleanSearch()">Test sale_clean.php Search</button>
    <div id="testResults"></div>
    
    <script>
    function testSaleCleanSearch() {
        const resultsDiv = document.getElementById('testResults');
        resultsDiv.innerHTML = 'Testing...';
        
        // Test the search endpoint from sale_clean.php
        fetch('sale_clean.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=search_product&search=laptop'
        })
        .then(response => response.json())
        .then(data => {
            resultsDiv.innerHTML = '<h3>Results:</h3><pre>' + JSON.stringify(data, null, 2) + '</pre>';
        })
        .catch(error => {
            resultsDiv.innerHTML = '<p style="color: red;">Error: ' + error.message + '</p>';
        });
    }
    </script>
</body>
</html>
