<?php
require_once 'includes/auth.php';

$auth = new Auth();
$result = $auth->logout();

if ($result['success']) {
    header('Location: login.php');
    exit();
} else {
    die("Logout failed");
}
?>
