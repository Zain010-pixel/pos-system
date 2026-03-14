<?php
// Add sample customers for testing
$conn = new PDO("mysql:host=localhost;dbname=manzar_pos", "root", "");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<h2>Setting up Sample Customers</h2>";

try {
    // Check if customers already exist
    $checkQuery = "SELECT COUNT(*) as count FROM customers";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->execute();
    $count = $checkStmt->fetchColumn();
    
    echo "<p>Current customers count: " . $count . "</p>";
    
    if ($count < 3) {
        // Add sample customers
        $sampleCustomers = [
            ['Ahmed AliC', '03001234567', 'ahmed@email.com', 'Karachi, Pakistan'],
            ['Bilal KhanC', '03112345678', 'bilal@email.com', 'Lahore, Pakistan'],
            ['Muhammad UsmanC', '03223456789', 'usman@email.com', 'Islamabad, Pakistan'],
            ['Fatima ZahraC', '03334567890', 'fatima@email.com', 'Peshawar, Pakistan'],
            ['Sara AhmedC', '03445678901', 'sara@email.com', 'Rawalpindi, Pakistan']
        ];
        
        foreach ($sampleCustomers as $customer) {
            $insertQuery = "INSERT IGNORE INTO customers (name, phone, email, address) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($insertQuery);
            $result = $stmt->execute([$customer[0], $customer[1], $customer[2], $customer[3]]);
            
            if ($result) {
                echo "<p style='color: green;'>✓ Added: " . $customer[0] . " (Phone: " . $customer[1] . ")</p>";
            } else {
                echo "<p style='color: orange;'>⚠ Already exists: " . $customer[0] . "</p>";
            }
        }
        
        echo "<h3>Customers Added Successfully!</h3>";
        
    } else {
        echo "<p>Sample customers already exist in the database.</p>";
    }
    
    // Display current customers
    echo "<h3>Current Customers in Database:</h3>";
    $query = "SELECT id, name, phone, email, address FROM customers ORDER BY name ASC";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th style='padding: 8px;'>ID</th>";
    echo "<th style='padding: 8px;'>Name</th>";
    echo "<th style='padding: 8px;'>Phone</th>";
    echo "<th style='padding: 8px;'>Email</th>";
    echo "<th style='padding: 8px;'>Address</th>";
    echo "</tr>";
    
    foreach ($customers as $customer) {
        echo "<tr>";
        echo "<td style='padding: 8px;'>" . $customer['id'] . "</td>";
        echo "<td style='padding: 8px;'>" . $customer['name'] . "</td>";
        echo "<td style='padding: 8px;'>" . $customer['phone'] . "</td>";
        echo "<td style='padding: 8px;'>" . ($customer['email'] ?? 'N/A') . "</td>";
        echo "<td style='padding: 8px;'>" . ($customer['address'] ?? 'N/A') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p style='margin-top: 20px;'><strong>Total Customers:</strong> " . count($customers) . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>

<p style="margin-top: 20px;">
    <a href="sale_clean.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go to Sale Page</a> |
    <a href="setup_products.php" style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Setup Products</a>
</p>
