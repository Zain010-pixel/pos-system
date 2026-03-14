<?php
session_start();

// Quick login for testing
$_SESSION['user_id'] = 1;
$_SESSION['user_name'] = 'Admin User';
$_SESSION['user_email'] = 'admin@manzarpos.com';
$_SESSION['logged_in'] = true;
$_SESSION['is_admin'] = true;

echo "Session created! You are now logged in as Admin User.";
echo "<br>";
echo "<a href='sale_clean.php'>Go to Sale Page</a>";
echo "<br>";
echo "<a href='dashboard.php'>Go to Dashboard</a>";
echo "<br>";
echo "Session ID: " . session_id();
echo "<br>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
?>
