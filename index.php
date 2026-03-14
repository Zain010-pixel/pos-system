<?php
// Check if installation is needed
if (!file_exists('config/database.php') || !file_exists('includes/auth.php')) {
    header('Location: install.php');
    exit();
}

// Check if system is installed
try {
    require_once 'config/database.php';
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if users table exists and has records
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] == 0) {
        header('Location: install.php');
        exit();
    }
} catch (Exception $e) {
    header('Location: install.php');
    exit();
}

// Redirect to login if not logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Redirect to dashboard
header('Location: dashboard.php');
exit();
?>
