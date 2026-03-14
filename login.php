<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();

if ($auth->isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Email and password are required';
    } else {
        $result = $auth->login($email, $password);
        
        if ($result['success']) {
            logActivity('Login', "User logged in: " . $result['user']['email']);
            redirect('dashboard.php', 'Login successful!', 'success');
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Manzar POS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Force dark mode styles */
        body {
            background: #020617 !important;
            background-color: #020617 !important;
        }
        
        .aurora-bg {
            background: 
                radial-gradient(circle at 20% 20%, rgba(124, 58, 237, 0.4) 0%, transparent 60%),
                radial-gradient(circle at 80% 30%, rgba(6, 182, 212, 0.1) 0%, transparent 60%),
                radial-gradient(circle at 30% 80%, rgba(217, 70, 239, 0.1) 0%, transparent 60%),
                radial-gradient(circle at 70% 70%, rgba(30, 64, 175, 0.1) 0%, transparent 60%),
                linear-gradient(135deg, #020617 0%, #0f172a 50%, #1e293b 100%) !important;
        }
        
        .glass-card {
            background: rgba(15, 23, 42, 0.8) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            box-shadow: 
                0 0 15px rgba(6, 182, 212, 0.3),
                0 8px 32px rgba(0, 0, 0, 0.1) !important;
            border-radius: 12px !important;
        }
        
        .text-primary {
            color: #FFFFFF !important;
        }
        
        .text-secondary {
            color: #94A3B8 !important;
        }
        
        .neon-border {
            border: 2px solid rgba(6, 182, 212, 0.5) !important;
            box-shadow: 
                0 0 15px rgba(6, 182, 212, 0.5),
                0 8px 32px rgba(0, 0, 0, 0.1) !important;
        }
    </style>
</head>
<body class="theme-transition">
    <!-- Aurora Background -->
    <div class="aurora-bg"></div>
    
    <div class="flex min-h-screen items-center justify-center px-4">
        <div class="glass-card rounded-xl p-8 max-w-md w-full mx-4 transform hover:scale-105 transition-all duration-300">
            <!-- Header Section -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-24 h-24 bg-gradient-to-br from-blue-500 to-cyan-400 rounded-full neon-border mx-auto">
                    <i class="fas fa-cash-register text-white text-4xl"></i>
                </div>
                <h1 class="text-4xl font-bold text-primary mb-2">Manzar POS</h1>
                <p class="text-secondary">Sign in to your account</p>
            </div>
            
            <!-- Alert Messages -->
            <?php if ($error): ?>
                <div class="glass-card rounded-lg p-4 mb-6 border-red-200 bg-red-50 dark:bg-red-900">
                    <div class="flex items-center">
                        <div class="p-2 bg-red-100 dark:bg-red-800 rounded-full">
                            <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-lg font-semibold text-red-800 dark:text-red-200">Authentication Error</h3>
                            <p class="text-red-700 dark:text-red-300 mt-1"><?php echo $error; ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="glass-card rounded-lg p-4 mb-6 border-green-200 bg-green-50 dark:bg-green-900">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 dark:bg-green-800 rounded-full">
                            <i class="fas fa-check-circle text-green-600 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-lg font-semibold text-green-800 dark:text-green-200">Success!</h3>
                            <p class="text-green-700 dark:text-green-300 mt-1"><?php echo $success; ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form method="POST" class="space-y-6">
                <div>
                    <label for="email" class="block text-sm font-medium text-secondary mb-2">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-envelope text-secondary"></i>
                        </div>
                        <input type="email" id="email" name="email" required
                               class="w-full pl-10 pr-3 py-3 bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-400 text-primary placeholder-secondary"
                               placeholder="admin@manzarpos.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>
                </div>
                
                <div>
                    <label for="password" class="block text-sm font-medium text-secondary mb-2">Password</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-secondary"></i>
                        </div>
                        <input type="password" id="password" name="password" required
                               class="w-full pl-10 pr-10 py-3 bg-transparent border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-400 text-primary"
                               placeholder="Enter your password">
                        <button type="button" onclick="togglePassword()" 
                                class="absolute inset-y-0 right-0 pr-3 flex items-center">
                            <i id="passwordToggle" class="fas fa-eye text-secondary hover:text-primary transition-colors"></i>
                        </button>
                    </div>
                </div>
                
                <div class="flex items-center justify-between">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        <span class="ml-2 text-sm text-secondary">Remember me</span>
                    </label>
                    <a href="#" class="text-sm text-blue-600 hover:text-blue-500">Forgot password?</a>
                </div>
                
                <button type="submit" 
                        class="w-full bg-gradient-to-r from-blue-500 to-cyan-400 text-white py-3 px-4 rounded-lg hover:from-blue-600 hover:to-cyan-500 transition-all duration-200 font-medium flex items-center justify-center transform hover:scale-105 hover-glow">
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Sign In
                </button>
            </form>
            
            <!-- Footer -->
            <div class="mt-8 text-center">
                <div class="flex items-center justify-center space-x-4 text-sm text-secondary">
                    <span>&copy; 2024</span>
                    <span class="text-primary">•</span>
                    <span>Manzar Computer POS System</span>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('passwordToggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.border-red-200, .border-green-200');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>
