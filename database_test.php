<?php
// Enhanced database test with detailed error reporting
header('Content-Type: application/json');

try {
    // Test 1: Check if XAMPP is running
    $host = 'localhost';
    $dbname = 'manzar_pos';
    $username = 'root';
    $password = '';
    
    $response = [
        'success' => false,
        'step' => 'connection_test',
        'message' => '',
        'details' => []
    ];
    
    // Test basic MySQL connection without database
    try {
        $conn = new PDO("mysql:host=$host", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $response['details'][] = "✅ MySQL server connection successful";
    } catch (Exception $e) {
        $response['message'] = "Cannot connect to MySQL server: " . $e->getMessage();
        $response['details'][] = "❌ MySQL server connection failed";
        echo json_encode($response);
        exit;
    }
    
    // Test 2: Check if database exists
    try {
        $stmt = $conn->query("SHOW DATABASES LIKE '$dbname'");
        $dbExists = $stmt->rowCount() > 0;
        
        if ($dbExists) {
            $response['details'][] = "✅ Database '$dbname' exists";
        } else {
            $response['message'] = "Database '$dbname' does not exist";
            $response['details'][] = "❌ Database '$dbname' not found";
            
            // Try to create the database
            try {
                $conn->exec("CREATE DATABASE $dbname");
                $response['details'][] = "✅ Database '$dbname' created successfully";
            } catch (Exception $e) {
                $response['details'][] = "❌ Failed to create database: " . $e->getMessage();
                echo json_encode($response);
                exit;
            }
        }
    } catch (Exception $e) {
        $response['message'] = "Error checking database: " . $e->getMessage();
        echo json_encode($response);
        exit;
    }
    
    // Test 3: Connect to the specific database
    try {
        $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $response['details'][] = "✅ Connected to database '$dbname'";
    } catch (Exception $e) {
        $response['message'] = "Cannot connect to database '$dbname': " . $e->getMessage();
        $response['details'][] = "❌ Database connection failed";
        echo json_encode($response);
        exit;
    }
    
    // Test 4: Check if products table exists
    try {
        $stmt = $conn->query("SHOW TABLES LIKE 'products'");
        $tableExists = $stmt->rowCount() > 0;
        
        if ($tableExists) {
            $response['details'][] = "✅ Products table exists";
        } else {
            $response['details'][] = "❌ Products table not found";
            
            // Create products table
            $createTableSQL = "CREATE TABLE products (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                product_code VARCHAR(100) NOT NULL,
                sale_price DECIMAL(10,2) NOT NULL,
                stock INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            
            try {
                $conn->exec($createTableSQL);
                $response['details'][] = "✅ Products table created successfully";
            } catch (Exception $e) {
                $response['details'][] = "❌ Failed to create products table: " . $e->getMessage();
            }
        }
    } catch (Exception $e) {
        $response['message'] = "Error checking products table: " . $e->getMessage();
        echo json_encode($response);
        exit;
    }
    
    // Test 5: Check if products table has data
    try {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($count > 0) {
            $response['details'][] = "✅ Products table has $count records";
        } else {
            $response['details'][] = "⚠️ Products table is empty";
            
            // Insert sample products
            $sampleProducts = [
                ['Laptop Pro 15"', 'LP001', 45000.00, 10],
                ['Wireless Mouse', 'WM001', 750.00, 25],
                ['Mechanical Keyboard', 'KB001', 2500.00, 15],
                ['USB-C Hub', 'HB001', 1200.00, 20],
                ['Monitor 24"', 'MN001', 8500.00, 8]
            ];
            
            try {
                $insertSQL = "INSERT INTO products (name, product_code, sale_price, stock) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($insertSQL);
                
                foreach ($sampleProducts as $product) {
                    $stmt->execute($product);
                }
                
                $response['details'][] = "✅ Sample products inserted successfully";
            } catch (Exception $e) {
                $response['details'][] = "❌ Failed to insert sample products: " . $e->getMessage();
            }
        }
    } catch (Exception $e) {
        $response['message'] = "Error checking products data: " . $e->getMessage();
        echo json_encode($response);
        exit;
    }
    
    // Test 6: Final test - try a sample search
    try {
        $stmt = $conn->prepare("SELECT id, name, product_code, sale_price, stock 
                              FROM products 
                              WHERE stock > 0 
                              ORDER BY name LIMIT 3");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $response['details'][] = "✅ Sample search successful - found " . count($products) . " products";
        $response['products'] = $products;
        
    } catch (Exception $e) {
        $response['message'] = "Error testing search: " . $e->getMessage();
        echo json_encode($response);
        exit;
    }
    
    // All tests passed
    $response['success'] = true;
    $response['message'] = "All database tests passed successfully";
    $response['step'] = 'completed';
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'step' => 'fatal_error',
        'message' => "Fatal error: " . $e->getMessage(),
        'details' => ["❌ " . $e->getMessage()]
    ]);
}
?>
