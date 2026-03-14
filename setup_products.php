<?php
// Add sample products for testing
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<h2>Setting up Sample Products</h2>";

try {
    // Check if products already exist
    $checkQuery = "SELECT COUNT(*) as count FROM products";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->execute();
    $count = $checkStmt->fetchColumn();
    
    echo "<p>Current products count: " . $count . "</p>";
    
    if ($count < 5) {
        // Add sample products
        $sampleProducts = [
            ['Dell Laptop Core i5', 'PRD20240001', 45000, 10, 'Laptops'],
            ['HP Wireless Mouse', 'PRD20240002', 1500, 50, 'Accessories'],
            ['Mechanical Keyboard RGB', 'PRD20240003', 2000, 30, 'Accessories'],
            ['Samsung 24" Monitor', 'PRD20240004', 12000, 15, 'Monitors'],
            ['USB Type-C Cable', 'PRD20240005', 200, 100, 'Cables'],
            ['Webcam HD 1080p', 'PRD20240006', 3500, 25, 'Accessories'],
            ['Laptop Stand Adjustable', 'PRD20240007', 1800, 20, 'Accessories'],
            ['External Hard Drive 1TB', 'PRD20240008', 5500, 35, 'Storage'],
            ['Wireless Headphones', 'PRD20240009', 3200, 40, 'Audio'],
            ['Power Bank 10000mAh', 'PRD20240010', 2800, 60, 'Accessories']
        ];
        
        foreach ($sampleProducts as $product) {
            $insertQuery = "INSERT IGNORE INTO products (name, product_code, sale_price, stock, category) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insertQuery);
            $result = $stmt->execute([$product[0], $product[1], $product[2], $product[3], $product[4]]);
            
            if ($result) {
                echo "<p style='color: green;'>✓ Added: " . $product[0] . " (Code: " . $product[1] . ", Price: Rs." . $product[2] . ", Stock: " . $product[3] . ")</p>";
            } else {
                echo "<p style='color: orange;'>⚠ Already exists: " . $product[0] . "</p>";
            }
        }
        
        echo "<h3>Products Added Successfully!</h3>";
        echo "<p><a href='sale_clean.php'>Go to Sale Page</a></p>";
        
    } else {
        echo "<p>Sample products already exist in the database.</p>";
    }
    
    // Display current products
    echo "<h3>Current Products in Database:</h3>";
    $query = "SELECT id, name, product_code, sale_price, stock, category FROM products ORDER BY name ASC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th style='padding: 8px;'>ID</th>";
    echo "<th style='padding: 8px;'>Name</th>";
    echo "<th style='padding: 8px;'>Code</th>";
    echo "<th style='padding: 8px;'>Category</th>";
    echo "<th style='padding: 8px;'>Price</th>";
    echo "<th style='padding: 8px;'>Stock</th>";
    echo "</tr>";
    
    foreach ($products as $product) {
        $rowStyle = $product['stock'] > 0 ? 'background: #f0fff0;' : 'background: #fff0f0;';
        echo "<tr style='" . $rowStyle . "'>";
        echo "<td style='padding: 8px;'>" . $product['id'] . "</td>";
        echo "<td style='padding: 8px;'>" . $product['name'] . "</td>";
        echo "<td style='padding: 8px; font-family: monospace;'>" . $product['product_code'] . "</td>";
        echo "<td style='padding: 8px;'>" . ($product['category'] ?? 'N/A') . "</td>";
        echo "<td style='padding: 8px; text-align: right;'>Rs." . number_format($product['sale_price'], 2) . "</td>";
        echo "<td style='padding: 8px; text-align: center;'>" . $product['stock'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p style='margin-top: 20px;'><strong>Total Products:</strong> " . count($products) . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<p style="margin-top: 20px;">
    <a href="sale_clean.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go to Sale Page</a>
</p>
