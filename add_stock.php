<?php
// Add stock to existing products
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<h2>📦 Adding Stock to Products</h2>";

try {
    // Get all products with zero stock
    $stmt = $conn->query("SELECT id, name, product_code, stock FROM products WHERE stock = 0 ORDER BY name");
    $zeroStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Products with zero stock:</h3>";
    echo "<p>Found " . count($zeroStockProducts) . " products with zero stock</p>";
    
    if (count($zeroStockProducts) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Product</th><th>Code</th><th>Current Stock</th><th>New Stock</th></tr>";
        
        foreach ($zeroStockProducts as $product) {
            $newStock = rand(10, 50); // Add random stock between 10-50
            
            // Update the product stock
            $updateStmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $updateStmt->execute([$newStock, $product['id']]);
            
            echo "<tr>";
            echo "<td>" . $product['name'] . "</td>";
            echo "<td>" . $product['product_code'] . "</td>";
            echo "<td style='color: red; text-align: center;'>" . $product['stock'] . "</td>";
            echo "<td style='color: green; text-align: center; font-weight: bold;'>" . $newStock . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "<p style='color: green; font-size: 18px; margin-top: 20px;'>✅ Stock added successfully!</p>";
    } else {
        echo "<p style='color: blue;'>All products already have stock!</p>";
    }
    
    // Show updated product summary
    echo "<h3>Updated Product Summary:</h3>";
    $stmt = $conn->query("SELECT COUNT(*) as total, SUM(stock) as total_stock, COUNT(CASE WHEN stock > 0 THEN 1 END) as in_stock FROM products");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<p><strong>Total Products:</strong> " . $stats['total'] . "</p>";
    echo "<p><strong>Products in Stock:</strong> " . $stats['in_stock'] . "</p>";
    echo "<p><strong>Total Stock Items:</strong> " . $stats['total_stock'] . "</p>";
    echo "</div>";
    
    // Show sample products with stock
    echo "<h3>Sample Products Now Available:</h3>";
    $stmt = $conn->query("SELECT name, product_code, sale_price, stock FROM products WHERE stock > 0 ORDER BY name ASC LIMIT 10");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Product Name</th><th>Code</th><th>Price</th><th>Stock</th></tr>";
    foreach ($products as $product) {
        echo "<tr>";
        echo "<td>" . $product['name'] . "</td>";
        echo "<td>" . $product['product_code'] . "</td>";
        echo "<td>Rs." . number_format($product['sale_price'], 2) . "</td>";
        echo "<td style='text-align: center; color: green; font-weight: bold;'>" . $product['stock'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    echo "<h3>🎉 Ready to Test!</h3>";
    echo "<p>Now you can test the product search functionality:</p>";
    echo "<ul>";
    echo "<li>Go to <a href='sale_clean.php' target='_blank'>Sale Page</a></li>";
    echo "<li>Click in the search box and type: <strong>mouse</strong>, <strong>keyboard</strong>, <strong>laptop</strong></li>";
    echo "<li>Or click the '📦 Show All Products' button</li>";
    echo "<li>Products with stock will be green and clickable</li>";
    echo "<li>Products without stock will be red and show 'Out of stock'</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<script>
// Auto-redirect to sale page after 3 seconds
setTimeout(function() {
    window.open('sale_clean.php', '_blank');
}, 3000);
</script>

<p style="margin-top: 20px;">
    <a href="sale_clean.php" target="_blank" style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">🛒 Test Sale Page</a>
    <a href="test_search_debug.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-left: 10px;">🔍 Debug Tools</a>
</p>
