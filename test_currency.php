<?php
// Test currency formatting for Pakistani Rupees
require_once 'includes/functions.php';
require_once 'includes/functions_new.php';

echo "<h2>Currency Formatting Test - Pakistani Rupees</h2>";

$testAmounts = [0, 1.5, 100, 999.99, 1000, 50000.50];

echo "<h3>Using functions.php:</h3>";
foreach ($testAmounts as $amount) {
    echo "<p>$amount = " . formatCurrency($amount) . "</p>";
}

echo "<h3>Using functions_new.php:</h3>";
foreach ($testAmounts as $amount) {
    echo "<p>$amount = " . \formatCurrency($amount) . "</p>";
}

// Test JavaScript formatting
?>
<!DOCTYPE html>
<html>
<head>
    <title>Currency Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="p-8">
    <h2 class="text-2xl font-bold mb-4">JavaScript Currency Formatting Test</h2>
    <div id="js-test" class="space-y-2"></div>
    
    <script>
        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-PK', {
                style: 'currency',
                currency: 'PKR',
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(amount);
        }
        
        const testAmounts = [0, 1.5, 100, 999.99, 1000, 50000.50];
        const jsTest = document.getElementById('js-test');
        
        testAmounts.forEach(amount => {
            const p = document.createElement('p');
            p.textContent = `${amount} = ${formatCurrency(amount)}`;
            jsTest.appendChild(p);
        });
    </script>
</body>
</html>
