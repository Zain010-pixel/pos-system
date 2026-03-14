<?php
// Minimal test version
echo "PHP is working in billing_minimal.php";
echo "<br>";
if (isset($_POST['action'])) {
    echo "AJAX action received: " . $_POST['action'];
} else {
    echo "No AJAX action - showing HTML";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Minimal Test</title>
</head>
<body>
    <h1>Minimal Billing Test</h1>
    <p>If you see this, PHP is working!</p>
</body>
</html>
