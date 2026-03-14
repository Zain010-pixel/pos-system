<?php
require_once 'config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<!DOCTYPE html>
<html>
<head>
    <title>Add Sample Customers</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f8fafc; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .status { padding: 15px; border-radius: 6px; margin: 15px 0; font-weight: bold; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #22c55e; }
        .error { background: #fef2f2; color: #dc2626; border: 1px solid #ef4444; }
        .warning { background: #fffbeb; color: #92400e; border: 1px solid #f59e0b; }
        .btn { background: #22c55e; color: white; padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; margin: 10px 5px; text-decoration: none; display: inline-block; }
        .btn:hover { background: #16a34a; }
        h1 { color: #1f2937; text-align: center; }
        .customer-list { margin: 20px 0; }
        .customer-item { background: #f8fafc; padding: 15px; border-radius: 6px; margin: 10px 0; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>👥 Add Sample Customers for Testing</h1>";
    
    // Check current customer count
    $stmt = $conn->query("SELECT COUNT(*) as total FROM customers");
    $currentCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<div class='status " . ($currentCount > 0 ? 'success' : 'warning') . "'>";
    echo "Current Customers in Database: $currentCount";
    echo "</div>";
    
    if ($currentCount > 0) {
        echo "<div class='status success'>✅ Customers already exist! Ready for testing.</div>";
        echo "<div class='customer-list'>";
        echo "<h3>📋 Current Customers:</h3>";
        
        $stmt = $conn->query("SELECT id, name, phone, email FROM customers LIMIT 5");
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($customers as $customer) {
            echo "<div class='customer-item'>";
            echo "<strong>ID:</strong> " . $customer['id'] . "<br>";
            echo "<strong>Name:</strong> " . htmlspecialchars($customer['name']) . "<br>";
            echo "<strong>Phone:</strong> " . htmlspecialchars($customer['phone']) . "<br>";
            echo "<strong>Email:</strong> " . htmlspecialchars($customer['email'] ?? 'N/A');
            echo "</div>";
        }
        
        echo "</div>";
        echo "<div style='text-align: center; margin-top: 20px;'>";
        echo "<a href='sale.php' class='btn'>🛒 Go to Sale Page</a>";
        echo "</div>";
    } else {
        echo "<div class='status warning'>⚠️ No customers found. Adding sample customers...</div>";
        
        // Add sample customers
        $sampleCustomers = [
            [
                'name' => 'John Doe',
                'phone' => '9876543210',
                'email' => 'john.doe@example.com',
                'address' => '123 Main St, City, State 12345'
            ],
            [
                'name' => 'Jane Smith',
                'phone' => '9876543211',
                'email' => 'jane.smith@example.com',
                'address' => '456 Oak Ave, City, State 67890'
            ],
            [
                'name' => 'Robert Johnson',
                'phone' => '9876543212',
                'email' => 'robert.j@example.com',
                'address' => '789 Pine Rd, City, State 11111'
            ],
            [
                'name' => 'Emily Davis',
                'phone' => '9876543213',
                'email' => 'emily.d@example.com',
                'address' => '321 Elm St, City, State 22222'
            ],
            [
                'name' => 'Michael Wilson',
                'phone' => '9876543214',
                'email' => 'michael.w@example.com',
                'address' => '654 Maple Dr, City, State 33333'
            ]
        ];
        
        $addedCount = 0;
        foreach ($sampleCustomers as $customerData) {
            try {
                $stmt = $conn->prepare("INSERT INTO customers (name, phone, email, address) VALUES (:name, :phone, :email, :address)");
                $stmt->bindParam(':name', $customerData['name']);
                $stmt->bindParam(':phone', $customerData['phone']);
                $stmt->bindParam(':email', $customerData['email']);
                $stmt->bindParam(':address', $customerData['address']);
                
                if ($stmt->execute()) {
                    $addedCount++;
                    echo "<div class='status success'>✅ Added: " . htmlspecialchars($customerData['name']) . "</div>";
                } else {
                    echo "<div class='status error'>❌ Failed to add: " . htmlspecialchars($customerData['name']) . "</div>";
                }
            } catch (Exception $e) {
                echo "<div class='status error'>❌ Failed to add: " . htmlspecialchars($customerData['name']) . " - " . htmlspecialchars($e->getMessage()) . "</div>";
            }
        }
        
        echo "<div class='status " . ($addedCount > 0 ? 'success' : 'error') . "'>";
        echo "Results: $addedCount/" . count($sampleCustomers) . " customers added successfully";
        echo "</div>";
        
        if ($addedCount > 0) {
            echo "<div class='customer-list'>";
            echo "<h3>🎉 Sample Customers Added Successfully!</h3>";
            echo "<p><strong>Now you can test the customer search on the sale page:</strong></p>";
            echo "<ul>";
            echo "<li>✅ Customer search should work</li>";
            echo "<li>✅ Type 'john' or 'jane' to test</li>";
            echo "<li>✅ Phone number search should work</li>";
            echo "<li>✅ Customer selection should work</li>";
            echo "</ul>";
            echo "</div>";
            
            echo "<div style='text-align: center; margin-top: 20px;'>";
            echo "<a href='sale.php' class='btn'>🛒 Test Sale Page Now</a>";
            echo "<a href='customers.php' class='btn'>👥 Manage Customers</a>";
            echo "</div>";
        }
    }
    
    echo "</div></body></html>";

} catch (Exception $e) {
    echo "<div class='status error'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<div style='background: #f8fafc; padding: 15px; border-radius: 6px; margin: 10px 0; font-family: monospace;'>";
    echo "Error in file: " . htmlspecialchars($e->getFile()) . " on line: " . htmlspecialchars($e->getLine()) . "</div>";
}
?>
