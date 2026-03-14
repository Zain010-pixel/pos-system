<?php
// Test API endpoints
require_once 'config/database.php';

echo "<h2>Testing API Endpoints</h2>";

// Test getCategoryData
echo "<h3>1. Category Data:</h3>";
$url = "http://localhost/manzar-pos/reports.php?action=category_data&format=json";
$response = file_get_contents($url);
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Test getPaymentData  
echo "<h3>2. Payment Data:</h3>";
$url = "http://localhost/manzar-pos/reports.php?action=payment_data&format=json";
$response = file_get_contents($url);
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Test getCustomerData
echo "<h3>3. Customer Data:</h3>";
$url = "http://localhost/manzar-pos/reports.php?action=customer_data&format=json";
$response = file_get_contents($url);
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Test getSalesData
echo "<h3>4. Sales Data:</h3>";
$url = "http://localhost/manzar-pos/reports.php?action=sales_data&period=7&format=json";
$response = file_get_contents($url);
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Test getRevenueData
echo "<h3>5. Revenue Data:</h3>";
$url = "http://localhost/manzar-pos/reports.php?action=revenue_data&period=7&format=json";
$response = file_get_contents($url);
echo "<pre>" . htmlspecialchars($response) . "</pre>";
?>
