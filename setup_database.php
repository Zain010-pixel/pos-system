<?php
// Complete database setup script
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Manzar POS - Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .btn { background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn-success { background: #28a745; }
        .btn-warning { background: #ffc107; color: black; }
    </style>
</head>
<body>
    <h1>🖥️ Manzar Computer POS - Database Setup</h1>
    
    <div class='info'>
        <p>This script will set up sample data for testing the POS system.</p>
    </div>";

try {
    echo "<h2>📦 Setting up Products</h2>";
    
    // Check products count
    $checkQuery = "SELECT COUNT(*) as count FROM products";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->execute();
    $productCount = $checkStmt->fetchColumn();
    
    echo "<p>Current products count: <strong>" . $productCount . "</strong></p>";
    
    if ($productCount < 10) {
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
            ['Power Bank 10000mAh', 'PRD20240010', 2800, 60, 'Accessories'],
            ['Gaming Mouse Pad', 'PRD20240011', 800, 75, 'Accessories'],
            ['HDMI Cable 2m', 'PRD20240012', 300, 90, 'Cables'],
            ['USB Hub 4-Port', 'PRD20240013', 1200, 45, 'Accessories'],
            ['Laptop Cooling Pad', 'PRD20240014', 2200, 28, 'Accessories'],
            ['Bluetooth Speaker', 'PRD20240015', 3800, 32, 'Audio']
        ];
        
        foreach ($sampleProducts as $product) {
            $insertQuery = "INSERT IGNORE INTO products (name, product_code, sale_price, stock, category) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insertQuery);
            $result = $stmt->execute([$product[0], $product[1], $product[2], $product[3], $product[4]]);
            
            if ($result) {
                echo "<p class='success'>✓ Added: " . $product[0] . " (Code: " . $product[1] . ", Price: Rs." . $product[2] . ", Stock: " . $product[3] . ")</p>";
            } else {
                echo "<p class='info'>⚠ Already exists: " . $product[0] . "</p>";
            }
        }
    } else {
        echo "<p class='info'>Products already exist in the database.</p>";
    }
    
    echo "<h2>👥 Setting up Customers</h2>";
    
    // Check customers count
    $checkQuery = "SELECT COUNT(*) as count FROM customers";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->execute();
    $customerCount = $checkStmt->fetchColumn();
    
    echo "<p>Current customers count: <strong>" . $customerCount . "</strong></p>";
    
    if ($customerCount < 5) {
        $sampleCustomers = [
            ['Ahmed AliC', '03001234567', 'ahmed@email.com', 'Karachi, Pakistan'],
            ['Bilal KhanC', '03112345678', 'bilal@email.com', 'Lahore, Pakistan'],
            ['Muhammad UsmanC', '03223456789', 'usman@email.com', 'Islamabad, Pakistan'],
            ['Fatima ZahraC', '03334567890', 'fatima@email.com', 'Peshawar, Pakistan'],
            ['Sara AhmedC', '03445678901', 'sara@email.com', 'Rawalpindi, Pakistan'],
            ['Omar HassanC', '03556789012', 'omar@email.com', 'Faisalabad, Pakistan'],
            ['Ayesha KhanC', '03667890123', 'ayesha@email.com', 'Multan, Pakistan']
        ];
        
        foreach ($sampleCustomers as $customer) {
            $insertQuery = "INSERT IGNORE INTO customers (name, phone, email, address) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($insertQuery);
            $result = $stmt->execute([$customer[0], $customer[1], $customer[2], $customer[3]]);
            
            if ($result) {
                echo "<p class='success'>✓ Added: " . $customer[0] . " (Phone: " . $customer[1] . ")</p>";
            } else {
                echo "<p class='info'>⚠ Already exists: " . $customer[0] . "</p>";
            }
        }
    } else {
        echo "<p class='info'>Customers already exist in the database.</p>";
    }
    
    // Display summary
    echo "<h2>📊 Database Summary</h2>";
    
    // Products summary
    $query = "SELECT COUNT(*) as total, SUM(stock) as total_stock FROM products";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $productStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3>Products Summary:</h3>";
    echo "<p><strong>Total Products:</strong> " . $productStats['total'] . "</p>";
    echo "<p><strong>Total Stock Value:</strong> " . $productStats['total_stock'] . " items</p>";
    echo "</div>";
    
    // Customers summary
    $query = "SELECT COUNT(*) as total FROM customers";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $customerStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3>Customers Summary:</h3>";
    echo "<p><strong>Total Customers:</strong> " . $customerStats['total'] . "</p>";
    echo "</div>";
    
    // Show some sample products
    echo "<h3>📦 Sample Products:</h3>";
    $query = "SELECT id, name, product_code, sale_price, stock, category FROM products ORDER BY name ASC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Name</th><th>Code</th><th>Category</th><th>Price</th><th>Stock</th></tr>";
    foreach ($products as $product) {
        $stockStatus = $product['stock'] > 0 ? '✓' : '✗';
        echo "<tr>";
        echo "<td>" . $product['id'] . "</td>";
        echo "<td>" . $product['name'] . "</td>";
        echo "<td><code>" . $product['product_code'] . "</code></td>";
        echo "<td>" . ($product['category'] ?? 'N/A') . "</td>";
        echo "<td>Rs." . number_format($product['sale_price'], 2) . "</td>";
        echo "<td>" . $product['stock'] . " " . $stockStatus . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Show some sample customers
    echo "<h3>👥 Sample Customers:</h3>";
    $query = "SELECT id, name, phone, address FROM customers ORDER BY name ASC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Name</th><th>Phone</th><th>Address</th></tr>";
    foreach ($customers as $customer) {
        echo "<tr>";
        echo "<td>" . $customer['id'] . "</td>";
        echo "<td>" . $customer['name'] . "</td>";
        echo "<td>" . $customer['phone'] . "</td>";
        echo "<td>" . ($customer['address'] ?? 'N/A') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='margin-top: 30px; padding: 20px; background: #d4edda; border-radius: 5px;'>";
    echo "<h2 class='success'>✅ Database Setup Complete!</h2>";
    echo "<p>Your Manzar POS system is now ready with sample data.</p>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ul>";
    echo "<li>Go to the sale page to test product search functionality</li>";
    echo "<li>Try searching for products like 'laptop', 'mouse', 'keyboard'</li>";
    echo "<li>Add products to cart and complete a sale</li>";
    echo "<li>Test customer search and selection</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<div style='margin-top: 20px;'>";
echo "<a href='sale_clean.php' class='btn btn-success'>🛒 Go to Sale Page</a>";
echo "<a href='index.php' class='btn'>🏠 Go to Dashboard</a>";
echo "<a href='products.php' class='btn'>📦 Manage Products</a>";
echo "</div>";

echo "</body>
</html>";
?>
