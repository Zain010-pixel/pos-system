<?php
echo "<h2>Checking Recent PHP Error Logs</h2>";

// Try to find the error log file
$logFiles = [
    'C:\xampp\apache\logs\error.log',
    'C:\xampp\php\logs\php_error_log',
    ini_get('error_log'),
];

foreach ($logFiles as $logFile) {
    if (file_exists($logFile)) {
        echo "<h3>Found log file: " . htmlspecialchars($logFile) . "</h3>";
        
        // Read last 50 lines
        $lines = file($logFile);
        $recentLines = array_slice($lines, -50);
        
        echo "<h4>Last 50 lines:</h4>";
        echo "<pre style='background: #f5f5f5; padding: 10px; max-height: 400px; overflow-y: scroll;'>";
        foreach ($recentLines as $line) {
            // Highlight lines with our invoice ID
            if (strpos($line, 'getById') !== false || strpos($line, '150') !== false) {
                echo "<span style='background: yellow; font-weight: bold;'>" . htmlspecialchars($line) . "</span>";
            } else {
                echo htmlspecialchars($line);
            }
        }
        echo "</pre>";
        break;
    }
}

// Also show any recent errors in the web server error log
if (function_exists('apache_request_headers')) {
    echo "<h3>Apache Error Log (if accessible)</h3>";
    echo "<p>Apache error log location: " . htmlspecialchars(getenv('APACHE_LOG_DIR') . '/error.log') . "</p>";
}

echo "<h3>Test getById method again with error reporting</h3>";

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once 'config/database.php';
    require_once 'models/Invoice.php';
    
    $invoiceModel = new Invoice();
    echo "<p>Testing getById with ID 150...</p>";
    
    $result = $invoiceModel->getById(150);
    
    if ($result) {
        echo "<p style='color: green;'>✓ getById SUCCESS</p>";
        echo "<pre>" . print_r($result, true) . "</pre>";
    } else {
        echo "<p style='color: red;'>✗ getById FAILED</p>";
        echo "<p>Check the error logs above for details</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Exception: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>
