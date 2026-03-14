<?php
// Debug script to test search for "k"
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<h2>🔍 Debug Search for 'k'</h2>";

// Test 1: Check if products exist with "k" in name
echo "<h3>Test 1: Products with 'k' in name</h3>";
$stmt = $conn->query("SELECT id, name, product_code, sale_price, stock FROM products WHERE name LIKE '%k%' OR product_code LIKE '%k%' ORDER BY name ASC LIMIT 10");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($products) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Name</th><th>Code</th><th>Price</th><th>Stock</th></tr>";
    
    foreach ($products as $product) {
        echo "<tr>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$product['id']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$product['name']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd; font-family: monospace;'>{$product['product_code']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>Rs.{$product['sale_price']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$product['stock']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No products found with 'k' in name or code</p>";
}

// Test 2: Check if search endpoint works
echo "<h3>Test 2: Search endpoint test</h3>";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'search_product') {
    $search = $_POST['search'] ?? '';
    
    echo "<p>Searching for: <strong>' . htmlspecialchars($search) . '</strong></p>";
    
    $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock FROM products WHERE name LIKE ? OR product_code LIKE ? ORDER BY name ASC LIMIT 20");
    $stmt->execute(['search' => "%$search%"]);
    
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h4>Results found: " . count($products) . "</h4>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
    echo "<tr style='background: #e8f5e8;'><th>ID</th><th>Name</th><th>Code</th><th>Price</th><th>Stock</th></tr>";
    
    foreach ($products as $product) {
        echo "<tr>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$product['id']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$product['name']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd; font-family: monospace;'>{$product['product_code']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>Rs.{$product['sale_price']}</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>{$product['stock']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test 3: Show exact SQL query
echo "<h3>Test 3: SQL Query being executed</h3>";
$sql = "SELECT id, name, product_code, sale_price, stock FROM products WHERE name LIKE ? OR product_code LIKE ? ORDER BY name ASC LIMIT 20";
echo "<p>SQL: <code>" . htmlspecialchars($sql) . "</code></p>";
echo "<p>Search parameter: <code>" . htmlspecialchars("%$search%") . "</code></p>";
}

// Test form
?>
<form method="post" style="margin: 20px 0; padding: 20px; background: #f8f9fa; border-radius: 8px;">
    <input type="text" name="search" placeholder="Type 'k' to test search" style="width: 300px; padding: 10px; margin-bottom: 10px;">
    <button type="submit" name="test_search" style="background: #3b82f6; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">Test Search</button>
</form>

<hr>

<!-- JavaScript test -->
<script>
// Test search directly from browser
function testBrowserSearch() {
    const formData = new FormData();
    formData.append('action', 'search_product');
    formData.append('search', 'k');
    
    fetch('sale_clean.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        console.log('Browser search results:', data);
        alert('Found ' + data.products.length + ' products with "k"');
    })
    .catch(error => {
        console.error('Browser search error:', error);
        alert('Search error: ' + error.message);
    });
}
</script>

<button onclick="testBrowserSearch()" style="background: #10b981; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin: 20px;">Test Browser Search for 'k'</button>

<p><a href="sale_clean.php">← Back to Sale Page</a></p>
?>
