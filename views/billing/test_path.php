<?php
echo "Current working directory: " . getcwd() . "\n";
echo "File exists check: " . (file_exists('../layouts/main.php') ? 'YES' : 'NO') . "\n";
echo "Absolute path: " . realpath('../layouts/main.php') . "\n";
?>
