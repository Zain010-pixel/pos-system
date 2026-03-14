<?php
// Quick setup script - this will add sample products if none exist
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<h2>Quick Setup - Adding Sample Products</h2>";

try {
    // Check if products exist
    $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
    $count = $stmt->fetch()['count'];
    
    echo "<p>Current products: $count</p>";
    
    if ($count == 0) {
        echo "<p>Adding sample products...</p>";
        
        // Add some quick sample products
        $products = [
            ['Laptop Dell Core i5', 'PRD001', 45000, 10],
            ['Wireless Mouse', 'PRD002', 1500, 50],
            ['USB Keyboard', 'PRD003', 2000, 30],
            ['Monitor 24"', 'PRD004', 12000, 15],
            ['Webcam HD', 'PRD005', 3500, 25]
        ];
        
        foreach ($products as $product) {
            $stmt = $conn->prepare("INSERT INTO products (name, product_code, sale_price, stock) VALUES (?, ?, ?, ?)");
            $stmt->execute([$product[0], $product[1], $product[2], $product[3]]);
            echo "<p style='color: green;'>✓ Added: " . $product[0] . "</p>";
        }
        
        echo "<p style='color: green; font-weight: bold;'>✅ Sample products added successfully!</p>";
    } else {
        echo "<p style='color: blue;'>ℹ️ Products already exist in database</p>";
        
        // Show existing products
        $stmt = $conn->query("SELECT name, product_code, sale_price, stock FROM products LIMIT 5");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Sample existing products:</h4>";
        foreach ($products as $product) {
            echo "<p>- " . $product['name'] . " (Stock: " . $product['stock'] . ")</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>Test Search Functionality</h3>";
    echo "<p><a href='sale_clean.php' target='_blank'>Open Sale Page</a> and try searching for:</p>";
    echo "<ul>";
    echo "<li><strong>laptop</strong></li>";
    echo "<li><strong>mouse</strong></li>";
    echo "<li><strong>usb</strong></li>";
    echo "<li>Or leave the search field empty to see all products</li>";
    echo "</ul>";
    
    echo "<p><a href='test_search_debug.php'>Debug Search Tool</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<script>
// Auto-redirect after 3 seconds
setTimeout(function() {
    window.open('sale_clean.php', '_blank');
}, 3000);
</script>

<p><a href="sale_clean.php">Go to Sale Page</a></p>
