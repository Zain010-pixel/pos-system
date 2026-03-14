<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

$installComplete = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $adminName = $_POST['admin_name'] ?? 'Admin User';
        $adminEmail = $_POST['admin_email'] ?? 'admin@manzarpos.com';
        $adminPassword = $_POST['admin_password'] ?? 'admin123';
        
        if (empty($adminName) || empty($adminEmail) || empty($adminPassword)) {
            throw new Exception("All fields are required");
        }
        
        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }
        
        if (strlen($adminPassword) < 6) {
            throw new Exception("Password must be at least 6 characters");
        }
        
        $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM users");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            throw new Exception("Admin user already exists. Installation complete.");
        }
        
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$adminName, $adminEmail, $hashedPassword]);
        
        $installComplete = true;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manzar POS - Installation</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full bg-white rounded-lg shadow-xl p-8">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-blue-600 mb-2">Manzar POS</h1>
            <p class="text-gray-600">Installation Setup</p>
        </div>
        
        <?php if ($installComplete): ?>
            <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                <div class="flex items-center">
                    <svg class="w-5 h-5 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span class="text-green-700 font-medium">Installation Complete!</span>
                </div>
                <p class="text-green-600 text-sm mt-2">Database created and admin user registered successfully.</p>
                <p class="text-gray-600 text-sm mt-3">Installation file will be deleted automatically.</p>
            </div>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <h3 class="font-semibold text-blue-900 mb-2">Login Credentials:</h3>
                <p class="text-sm text-blue-800"><strong>Email:</strong> <?php echo htmlspecialchars($_POST['admin_email']); ?></p>
                <p class="text-sm text-blue-800"><strong>Password:</strong> <?php echo htmlspecialchars($_POST['admin_password']); ?></p>
            </div>
            
            <script>
                setTimeout(() => {
                    window.location.href = 'index.php';
                }, 3000);
            </script>
            
        <?php else: ?>
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-red-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <span class="text-red-700"><?php echo $error; ?></span>
                    </div>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Admin Name</label>
                    <input type="text" name="admin_name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Admin User" value="<?php echo htmlspecialchars($_POST['admin_name'] ?? ''); ?>">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Admin Email</label>
                    <input type="email" name="admin_email" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="admin@example.com" value="<?php echo htmlspecialchars($_POST['admin_email'] ?? 'admin@manzarpos.com'); ?>">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Admin Password</label>
                    <input type="password" name="admin_password" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Minimum 6 characters" value="<?php echo htmlspecialchars($_POST['admin_password'] ?? 'admin123'); ?>">
                </div>
                
                <button type="submit" 
                        class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 transition-colors duration-200 font-medium">
                    Install Manzar POS
                </button>
            </form>
        <?php endif; ?>
        
        <div class="mt-6 text-center text-sm text-gray-500">
            <p>Manzar Computer POS System v1.0</p>
        </div>
    </div>
    
    <?php if ($installComplete): ?>
        <?php
        // Delete install.php after successful installation
        if (file_exists(__FILE__)) {
            unlink(__FILE__);
        }
        ?>
    <?php endif; ?>
</body>
</html>
