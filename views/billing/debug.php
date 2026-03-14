<?php
echo "DEBUG INFO:\n";
echo "Current script: " . __FILE__ . "\n";
echo "Current directory: " . __DIR__ . "\n";
echo "Working directory: " . getcwd() . "\n";
echo "Layout file exists: " . (file_exists('../layouts/main.php') ? 'YES' : 'NO') . "\n";
echo "Layout file absolute path: " . realpath('../layouts/main.php') . "\n";
echo "Trying alternative path: " . (file_exists('../../layouts/main.php') ? 'YES' : 'NO') . "\n";
echo "Alternative absolute: " . realpath('../../layouts/main.php') . "\n";
?>
