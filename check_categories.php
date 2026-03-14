<?php
require_once 'config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<h2>Products and Categories in Database</h2>";
    
    // Get all products with their categories
    $stmt = $conn->query("
        SELECT id, name, category, sale_price, stock 
        FROM products 
        ORDER BY category, name
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Product Categories Found:</h3>";
    $categories = [];
    foreach ($products as $product) {
        $category = $product['category'] ?? 'Uncategorized';
        if (!isset($categories[$category])) {
            $categories[$category] = 0;
        }
        $categories[$category]++;
    }
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Category</th><th>Product Count</th></tr>";
    foreach ($categories as $category => $count) {
        echo "<tr><td>" . htmlspecialchars($category) . "</td><td>$count</td></tr>";
    }
    echo "</table>";
    
    echo "<h3>Sample Products:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th></tr>";
    
    $count = 0;
    foreach ($products as $product) {
        if ($count >= 10) break; // Show only first 10 products
        echo "<tr>";
        echo "<td>" . $product['id'] . "</td>";
        echo "<td>" . htmlspecialchars($product['name']) . "</td>";
        echo "<td>" . htmlspecialchars($product['category'] ?? 'Uncategorized') . "</td>";
        echo "<td>$" . number_format($product['sale_price'], 2) . "</td>";
        echo "<td>" . $product['stock'] . "</td>";
        echo "</tr>";
        $count++;
    }
    echo "</table>";
    
    // Check if there are sales
    $stmt = $conn->query("SELECT COUNT(*) as count FROM sales");
    $salesCount = $stmt->fetch()['count'];
    echo "<h3>Sales in Database: $salesCount</h3>";
    
    if ($salesCount > 0) {
        // Get sales by category
        $stmt = $conn->query("
            SELECT p.category, COUNT(si.id) as total_sold, SUM(si.quantity * si.unit_price) as total_revenue
            FROM sales s
            JOIN sale_items si ON s.id = si.sale_id
            JOIN products p ON si.product_id = p.id
            GROUP BY p.category
            ORDER BY total_sold DESC
        ");
        $salesByCategory = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Sales by Category:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Category</th><th>Units Sold</th><th>Revenue</th></tr>";
        
        foreach ($salesByCategory as $category) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($category['category'] ?? 'Uncategorized') . "</td>";
            echo "<td>" . $category['total_sold'] . "</td>";
            echo "<td>$" . number_format($category['total_revenue'], 2) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<h2>Error: " . $e->getMessage() . "</h2>";
}
?>
