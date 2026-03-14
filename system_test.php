<?php
/**
 * Comprehensive System Testing Script
 * Tests all major components of the Manzar POS System
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Manzar POS System - Comprehensive Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .test-section { background: white; padding: 20px; margin: 20px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .success { color: #22c55e; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .warning { color: #f59e0b; font-weight: bold; }
        .info { color: #3b82f6; font-weight: bold; }
        .test-result { margin: 10px 0; padding: 10px; border-radius: 4px; }
        .test-result.success { background: #dcfce7; border-left: 4px solid #22c55e; }
        .test-result.error { background: #fef2f2; border-left: 4px solid #ef4444; }
        .test-result.warning { background: #fef3c7; border-left: 4px solid #f59e0b; }
        .test-result.info { background: #eff6ff; border-left: 4px solid #3b82f6; }
        h1, h2 { color: #1f2937; }
        .progress { width: 100%; height: 20px; background: #e5e7eb; border-radius: 10px; overflow: hidden; }
        .progress-bar { height: 100%; background: linear-gradient(90deg, #3b82f6, #06b6d4); transition: width 0.3s; }
        .summary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
        .summary h2 { margin: 0 0 10px 0; }
        .summary-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; }
        .summary-stat { text-align: center; }
        .summary-stat .number { font-size: 2em; font-weight: bold; }
        .summary-stat .label { font-size: 0.9em; opacity: 0.9; }
    </style>
</head>
<body>
    <h1>🧪 Manzar POS System - Comprehensive Testing</h1>
    
    <div class='progress'>
        <div class='progress-bar' id='progressBar' style='width: 0%'></div>
    </div>
    
    <div id='testResults'></div>";

// Test results storage
$tests = [];
$totalTests = 0;
$passedTests = 0;
$failedTests = 0;
$warningTests = 0;

function runTest($testName, $testFunction, $category = 'General') {
    global $tests, $totalTests, $passedTests, $failedTests, $warningTests;
    
    $totalTests++;
    
    try {
        $result = $testFunction();
        $status = $result['status'] ?? 'success';
        $message = $result['message'] ?? 'Test passed';
        $details = $result['details'] ?? '';
        
        $tests[] = [
            'name' => $testName,
            'category' => $category,
            'status' => $status,
            'message' => $message,
            'details' => $details
        ];
        
        if ($status === 'success') $passedTests++;
        elseif ($status === 'error') $failedTests++;
        else $warningTests++;
        
        // Update progress
        $progress = ($totalTests / 30) * 100; // Assuming ~30 tests total
        echo "<script>document.getElementById('progressBar').style.width = '{$progress}%';</script>";
        flush();
        
    } catch (Exception $e) {
        $failedTests++;
        $tests[] = [
            'name' => $testName,
            'category' => $category,
            'status' => 'error',
            'message' => 'Exception: ' . $e->getMessage(),
            'details' => 'File: ' . $e->getFile() . ' Line: ' . $e->getLine()
        ];
    }
}

// 1. Database Connection Tests
runTest('Database Connection', function() {
    try {
        require_once 'config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        if ($conn) {
            // Test basic query
            $stmt = $conn->query("SELECT 1 as test");
            $result = $stmt->fetch();
            
            if ($result['test'] == 1) {
                return [
                    'status' => 'success',
                    'message' => 'Database connection successful',
                    'details' => 'Connected to MySQL server successfully'
                ];
            }
        }
        
        return ['status' => 'error', 'message' => 'Database query failed'];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Database connection failed: ' . $e->getMessage()];
    }
}, 'Database');

runTest('Database Tables Exist', function() {
    try {
        require_once 'config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        $requiredTables = ['users', 'products', 'customers', 'suppliers', 'invoices', 'invoice_items', 'stock_logs', 'customer_loyalty', 'loyalty_transactions', 'expenses'];
        $existingTables = [];
        
        foreach ($requiredTables as $table) {
            $stmt = $conn->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$table]);
            if ($stmt->rowCount() > 0) {
                $existingTables[] = $table;
            }
        }
        
        if (count($existingTables) === count($requiredTables)) {
            return [
                'status' => 'success',
                'message' => 'All required tables exist',
                'details' => 'Found ' . count($existingTables) . ' tables: ' . implode(', ', $existingTables)
            ];
        } else {
            return [
                'status' => 'warning',
                'message' => 'Some tables missing',
                'details' => 'Found ' . count($existingTables) . '/' . count($requiredTables) . ' tables'
            ];
        }
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Table check failed: ' . $e->getMessage()];
    }
}, 'Database');

// 2. Authentication System Tests
runTest('Authentication Class', function() {
    try {
        require_once 'includes/auth.php';
        if (class_exists('Auth')) {
            return [
                'status' => 'success',
                'message' => 'Authentication class loaded',
                'details' => 'Auth class is properly defined'
            ];
        }
        return ['status' => 'error', 'message' => 'Auth class not found'];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Auth test failed: ' . $e->getMessage()];
    }
}, 'Authentication');

runTest('Session Management', function() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (session_status() === PHP_SESSION_ACTIVE) {
        return [
            'status' => 'success',
            'message' => 'Session management working',
            'details' => 'PHP sessions are active'
        ];
    }
    
    return ['status' => 'error', 'message' => 'Session management failed'];
}, 'Authentication');

// 3. Model Classes Tests
runTest('Product Model', function() {
    try {
        require_once 'models/Product.php';
        if (class_exists('Product')) {
            $product = new Product();
            return [
                'status' => 'success',
                'message' => 'Product model loaded',
                'details' => 'Product class instantiated successfully'
            ];
        }
        return ['status' => 'error', 'message' => 'Product model not found'];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Product model test failed: ' . $e->getMessage()];
    }
}, 'Models');

runTest('Customer Model', function() {
    try {
        require_once 'models/Customer.php';
        if (class_exists('Customer')) {
            $customer = new Customer();
            return [
                'status' => 'success',
                'message' => 'Customer model loaded',
                'details' => 'Customer class instantiated successfully'
            ];
        }
        return ['status' => 'error', 'message' => 'Customer model not found'];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Customer model test failed: ' . $e->getMessage()];
    }
}, 'Models');

runTest('Invoice Model', function() {
    try {
        require_once 'models/Invoice.php';
        if (class_exists('Invoice')) {
            $invoice = new Invoice();
            return [
                'status' => 'success',
                'message' => 'Invoice model loaded',
                'details' => 'Invoice class instantiated successfully'
            ];
        }
        return ['status' => 'error', 'message' => 'Invoice model not found'];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Invoice model test failed: ' . $e->getMessage()];
    }
}, 'Models');

runTest('Loyalty Model', function() {
    try {
        require_once 'models/Loyalty.php';
        if (class_exists('Loyalty')) {
            $loyalty = new Loyalty();
            return [
                'status' => 'success',
                'message' => 'Loyalty model loaded',
                'details' => 'Loyalty class instantiated successfully'
            ];
        }
        return ['status' => 'error', 'message' => 'Loyalty model not found'];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Loyalty model test failed: ' . $e->getMessage()];
    }
}, 'Models');

// 4. Controller Tests
runTest('Billing Controller', function() {
    try {
        require_once 'controllers/BillingController.php';
        if (class_exists('BillingController')) {
            return [
                'status' => 'success',
                'message' => 'Billing controller loaded',
                'details' => 'BillingController class is properly defined'
            ];
        }
        return ['status' => 'error', 'message' => 'Billing controller not found'];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Billing controller test failed: ' . $e->getMessage()];
    }
}, 'Controllers');

// 5. File Structure Tests
runTest('Core Files Exist', function() {
    $requiredFiles = [
        'config/database.php',
        'includes/auth.php',
        'includes/functions.php',
        'index.php',
        'login.php',
        'dashboard.php',
        'billing.php',
        'views/layouts/main.php'
    ];
    
    $missingFiles = [];
    foreach ($requiredFiles as $file) {
        if (!file_exists($file)) {
            $missingFiles[] = $file;
        }
    }
    
    if (empty($missingFiles)) {
        return [
            'status' => 'success',
            'message' => 'All core files exist',
            'details' => count($requiredFiles) . ' core files found'
        ];
    } else {
        return [
            'status' => 'error',
            'message' => 'Missing core files',
            'details' => 'Missing: ' . implode(', ', $missingFiles)
        ];
    }
}, 'File Structure');

runTest('View Files Exist', function() {
    $requiredViews = [
        'views/dashboard/index.php',
        'views/billing/index.php',
        'views/products/index.php',
        'views/customers/index.php',
        'views/stock/index.php',
        'views/reports/index.php'
    ];
    
    $missingViews = [];
    foreach ($requiredViews as $view) {
        if (!file_exists($view)) {
            $missingViews[] = $view;
        }
    }
    
    if (empty($missingViews)) {
        return [
            'status' => 'success',
            'message' => 'All view files exist',
            'details' => count($requiredViews) . ' view files found'
        ];
    } else {
        return [
            'status' => 'warning',
            'message' => 'Some view files missing',
            'details' => 'Missing: ' . implode(', ', $missingViews)
        ];
    }
}, 'File Structure');

// 6. Function Tests
runTest('Helper Functions', function() {
    try {
        require_once 'includes/functions.php';
        
        $tests = [
            'sanitizeInput' => function_exists('sanitizeInput'),
            'formatCurrency' => function_exists('formatCurrency'),
            'formatDate' => function_exists('formatDate'),
            'validateEmail' => function_exists('validateEmail')
        ];
        
        $passed = array_filter($tests);
        $total = count($tests);
        
        if (count($passed) === $total) {
            return [
                'status' => 'success',
                'message' => 'All helper functions available',
                'details' => $total . ' functions found'
            ];
        } else {
            return [
                'status' => 'warning',
                'message' => 'Some helper functions missing',
                'details' => count($passed) . '/' . $total . ' functions found'
            ];
        }
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Function test failed: ' . $e->getMessage()];
    }
}, 'Functions');

// 7. Security Tests
runTest('Password Hashing', function() {
    if (function_exists('password_hash') && function_exists('password_verify')) {
        $password = 'test123';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        if (password_verify($password, $hash)) {
            return [
                'status' => 'success',
                'message' => 'Password hashing working',
                'details' => 'PHP password functions available'
            ];
        }
    }
    
    return ['status' => 'error', 'message' => 'Password hashing not working'];
}, 'Security');

runTest('Input Sanitization', function() {
    try {
        require_once 'includes/functions.php';
        
        $testInput = '<script>alert("xss")</script>';
        $sanitized = sanitizeInput($testInput);
        
        if ($sanitized !== $testInput && strpos($sanitized, '<script>') === false) {
            return [
                'status' => 'success',
                'message' => 'Input sanitization working',
                'details' => 'XSS protection active'
            ];
        }
        
        return ['status' => 'warning', 'message' => 'Input sanitization may not be working properly'];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Sanitization test failed: ' . $e->getMessage()];
    }
}, 'Security');

// 8. Database Operations Tests
runTest('User Table Operations', function() {
    try {
        require_once 'config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        // Test if we can query users table
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users");
        $stmt->execute();
        $result = $stmt->fetch();
        
        return [
            'status' => 'success',
            'message' => 'User table accessible',
            'details' => $result['count'] . ' users in database'
        ];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'User table test failed: ' . $e->getMessage()];
    }
}, 'Database Operations');

runTest('Product Table Operations', function() {
    try {
        require_once 'config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        // Test if we can query products table
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products");
        $stmt->execute();
        $result = $stmt->fetch();
        
        return [
            'status' => 'success',
            'message' => 'Product table accessible',
            'details' => $result['count'] . ' products in database'
        ];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Product table test failed: ' . $e->getMessage()];
    }
}, 'Database Operations');

// 9. Feature Tests
runTest('Barcode Support', function() {
    try {
        require_once 'config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if barcode column exists in products table
        $stmt = $conn->prepare("SHOW COLUMNS FROM products LIKE 'barcode'");
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            return [
                'status' => 'success',
                'message' => 'Barcode support available',
                'details' => 'Barcode column exists in products table'
            ];
        } else {
            return [
                'status' => 'warning',
                'message' => 'Barcode column missing',
                'details' => 'Barcode support may not be fully functional'
            ];
        }
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Barcode test failed: ' . $e->getMessage()];
    }
}, 'Features');

runTest('Loyalty System Support', function() {
    try {
        require_once 'config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if loyalty tables exist
        $tables = ['customer_loyalty', 'loyalty_transactions'];
        $existingTables = 0;
        
        foreach ($tables as $table) {
            $stmt = $conn->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$table]);
            if ($stmt->rowCount() > 0) {
                $existingTables++;
            }
        }
        
        if ($existingTables === count($tables)) {
            return [
                'status' => 'success',
                'message' => 'Loyalty system available',
                'details' => 'All loyalty tables exist'
            ];
        } else {
            return [
                'status' => 'warning',
                'message' => 'Loyalty system partially available',
                'details' => $existingTables . '/' . count($tables) . ' loyalty tables found'
            ];
        }
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Loyalty test failed: ' . $e->getMessage()];
    }
}, 'Features');

// 10. Performance Tests
runTest('Database Response Time', function() {
    try {
        require_once 'config/database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        $startTime = microtime(true);
        
        // Run a simple query
        $stmt = $conn->prepare("SELECT 1");
        $stmt->execute();
        
        $endTime = microtime(true);
        $responseTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
        
        if ($responseTime < 100) {
            return [
                'status' => 'success',
                'message' => 'Database response time excellent',
                'details' => round($responseTime, 2) . 'ms'
            ];
        } elseif ($responseTime < 500) {
            return [
                'status' => 'success',
                'message' => 'Database response time good',
                'details' => round($responseTime, 2) . 'ms'
            ];
        } else {
            return [
                'status' => 'warning',
                'message' => 'Database response time slow',
                'details' => round($responseTime, 2) . 'ms'
            ];
        }
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Performance test failed: ' . $e->getMessage()];
    }
}, 'Performance');

// 11. Configuration Tests
runTest('PHP Version', function() {
    $version = PHP_VERSION;
    $requiredVersion = '7.4.0';
    
    if (version_compare($version, $requiredVersion, '>=')) {
        return [
            'status' => 'success',
            'message' => 'PHP version compatible',
            'details' => 'Running PHP ' . $version . ' (requires ' . $requiredVersion . '+)'
        ];
    } else {
        return [
            'status' => 'error',
            'message' => 'PHP version too old',
            'details' => 'Running PHP ' . $version . ' (requires ' . $requiredVersion . '+)'
        ];
    }
}, 'Configuration');

runTest('Required PHP Extensions', function() {
    $requiredExtensions = ['pdo', 'pdo_mysql', 'json', 'mbstring', 'session'];
    $missingExtensions = [];
    
    foreach ($requiredExtensions as $ext) {
        if (!extension_loaded($ext)) {
            $missingExtensions[] = $ext;
        }
    }
    
    if (empty($missingExtensions)) {
        return [
            'status' => 'success',
            'message' => 'All required extensions loaded',
            'details' => 'Extensions: ' . implode(', ', $requiredExtensions)
        ];
    } else {
        return [
            'status' => 'error',
            'message' => 'Missing PHP extensions',
            'details' => 'Missing: ' . implode(', ', $missingExtensions)
        ];
    }
}, 'Configuration');

// 12. File Permissions Tests
runTest('Config Directory Writable', function() {
    $configDir = 'config';
    $testFile = $configDir . '/test_write_' . time() . '.tmp';
    
    if (is_dir($configDir) && is_writable($configDir)) {
        if (file_put_contents($testFile, 'test')) {
            unlink($testFile);
            return [
                'status' => 'success',
                'message' => 'Config directory writable',
                'details' => 'File permissions are correct'
            ];
        }
    }
    
    return [
        'status' => 'error',
        'message' => 'Config directory not writable',
        'details' => 'Check file permissions'
    ];
}, 'Configuration');

// 13. Integration Tests
runTest('Model-Database Integration', function() {
    try {
        require_once 'models/Product.php';
        $product = new Product();
        
        // Test if model can connect to database
        $stats = $product->getStats();
        
        return [
            'status' => 'success',
            'message' => 'Model-Database integration working',
            'details' => 'Product model successfully connected to database'
        ];
    } catch (Exception $e) {
        return ['status' => 'error', 'message' => 'Integration test failed: ' . $e->getMessage()];
    }
}, 'Integration');

// 14. UI Components Tests
runTest('Main Layout File', function() {
    $layoutFile = 'views/layouts/main.php';
    
    if (file_exists($layoutFile)) {
        $content = file_get_contents($layoutFile);
        
        // Check for key components
        $checks = [
            'Clock function' => strpos($content, 'updateClock') !== false,
            'Sidebar toggle' => strpos($content, 'toggleSidebar') !== false,
            'Numerical inputs' => strpos($content, 'initializeNumericalInputs') !== false,
            'Theme system' => strpos($content, 'ThemeEngine') !== false
        ];
        
        $passed = array_filter($checks);
        
        if (count($passed) === count($checks)) {
            return [
                'status' => 'success',
                'message' => 'Main layout complete',
                'details' => 'All UI components present'
            ];
        } else {
            return [
                'status' => 'warning',
                'message' => 'Some UI components missing',
                'details' => count($passed) . '/' . count($checks) . ' components found'
            ];
        }
    }
    
    return ['status' => 'error', 'message' => 'Main layout file not found'];
}, 'UI Components');

// 15. Final System Check
runTest('System Readiness', function() {
    $checks = [
        'Database connected' => false,
        'Core files exist' => false,
        'Models loaded' => false,
        'Controllers loaded' => false,
        'Security enabled' => false
    ];
    
    // Check database
    try {
        require_once 'config/database.php';
        $db = new Database();
        if ($db->getConnection()) {
            $checks['Database connected'] = true;
        }
    } catch (Exception $e) {}
    
    // Check core files
    $coreFiles = ['index.php', 'dashboard.php', 'billing.php'];
    $checks['Core files exist'] = count(array_filter($coreFiles, 'file_exists')) === count($coreFiles);
    
    // Check models
    $modelFiles = ['models/Product.php', 'models/Customer.php', 'models/Invoice.php'];
    $checks['Models loaded'] = count(array_filter($modelFiles, 'file_exists')) === count($modelFiles);
    
    // Check controllers
    $checks['Controllers loaded'] = file_exists('controllers/BillingController.php');
    
    // Check security
    $checks['Security enabled'] = function_exists('password_hash') && function_exists('sanitizeInput');
    
    $passed = array_filter($checks);
    $total = count($checks);
    
    if (count($passed) === $total) {
        return [
            'status' => 'success',
            'message' => 'System fully ready',
            'details' => 'All critical components operational'
        ];
    } elseif (count($passed) >= $total * 0.8) {
        return [
            'status' => 'warning',
            'message' => 'System mostly ready',
            'details' => count($passed) . '/' . $total . ' components ready'
        ];
    } else {
        return [
            'status' => 'error',
            'message' => 'System not ready',
            'details' => 'Only ' . count($passed) . '/' . $total . ' components ready'
        ];
    }
}, 'System Check');

// Display results
echo "<div class='summary'>
    <h2>🎯 Test Summary</h2>
    <div class='summary-stats'>
        <div class='summary-stat'>
            <div class='number'>{$totalTests}</div>
            <div class='label'>Total Tests</div>
        </div>
        <div class='summary-stat'>
            <div class='number'>{$passedTests}</div>
            <div class='label'>Passed</div>
        </div>
        <div class='summary-stat'>
            <div class='number'>{$failedTests}</div>
            <div class='label'>Failed</div>
        </div>
        <div class='summary-stat'>
            <div class='number'>{$warningTests}</div>
            <div class='label'>Warnings</div>
        </div>
        <div class='summary-stat'>
            <div class='number'>" . round(($passedTests / $totalTests) * 100, 1) . "%</div>
            <div class='label'>Success Rate</div>
        </div>
    </div>
</div>";

// Group tests by category
$categories = [];
foreach ($tests as $test) {
    $categories[$test['category']][] = $test;
}

foreach ($categories as $category => $categoryTests) {
    echo "<div class='test-section'>
        <h2>📋 {$category}</h2>";
    
    foreach ($categoryTests as $test) {
        echo "<div class='test-result {$test['status']}'>
            <strong>{$test['name']}</strong>: {$test['message']}";
        
        if (!empty($test['details'])) {
            echo "<br><small>{$test['details']}</small>";
        }
        
        echo "</div>";
    }
    
    echo "</div>";
}

echo "<script>document.getElementById('progressBar').style.width = '100%';</script>";

// Final recommendations
echo "<div class='test-section'>
    <h2>🔧 Recommendations</h2>";

if ($failedTests > 0) {
    echo "<div class='test-result error'>
        <strong>⚠️ Critical Issues Found</strong><br>
        {$failedTests} test(s) failed. Please address these issues before deploying the system.
    </div>";
}

if ($warningTests > 0) {
    echo "<div class='test-result warning'>
        <strong>⚠️ Warnings</strong><br>
        {$warningTests} test(s) have warnings. Review these for optimal performance.
    </div>";
}

if ($passedTests === $totalTests) {
    echo "<div class='test-result success'>
        <strong>✅ System Ready!</strong><br>
        All tests passed. The Manzar POS System is ready for production use.
    </div>";
}

echo "<div class='test-result info'>
    <strong>📝 Next Steps</strong><br>
    1. If all tests pass, you can start using the system<br>
    2. Login with: admin@manzarpos.com / admin123<br>
    3. Add products, customers, and start billing<br>
    4. Regular backups are recommended
</div>";

echo "</div>
</body>
</html>";

?>
