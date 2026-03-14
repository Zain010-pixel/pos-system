<?php
// Quick test to verify database and add sample data
try {
    $conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Database connected<br>";
    
    // Check if products exist
    $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "📦 Products found: " . $result['count'] . "<br>";
    
    if ($result['count'] == 0) {
        echo "❌ No products found. Adding sample products...<br>";
        
        // Add sample products
        $products = [
            ['Laptop Dell Core i5', 'LP001', 45000.00, 10],
            ['Mouse Wireless', 'MO001', 500.00, 50],
            ['Keyboard Mechanical', 'KB001', 2500.00, 25],
            ['Monitor 24 inch', 'MN001', 12000.00, 15],
            ['USB Flash Drive 32GB', 'USB001', 300.00, 100]
        ];
        
        $stmt = $conn->prepare("INSERT INTO products (name, product_code, sale_price, stock) VALUES (?, ?, ?, ?)");
        foreach ($products as $product) {
            $stmt->execute($product);
            echo "✅ Added: " . $product[0] . "<br>";
        }
    }
    
    // Test search API
    echo "<br>🔍 Testing search API...<br>";
    $search = '';
    $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock FROM products ORDER BY id DESC LIMIT 10");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'products' => $products]);
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
