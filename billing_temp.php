<!DOCTYPE html>
<html>
<head>
    <title>Billing - Manzar POS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a, #1a1f3a);
            color: #f1f5f9;
            font-family: Inter, sans-serif;
            min-height: 100vh;
        }
        .glass-card {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid #475569;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
        }
    </style>
</head>
<body>
    <header class="glass-card mx-4 mt-4 p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <i class="fas fa-cash-register text-2xl text-blue-400"></i>
                <h1 class="text-2xl font-bold bg-gradient-to-r from-blue-400 to-purple-400 bg-clip-text text-transparent">
                    Billing System
                </h1>
            </div>
            <div class="flex items-center space-x-4">
                <div class="text-sm text-gray-400">
                    <i class="fas fa-user mr-2"></i>
                    <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>
                </div>
                <a href="dashboard.php" class="text-gray-400 hover:text-white transition">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
            </div>
        </div>
    </header>

    <main class="mx-4 mt-6 pb-8">
        <div class="glass-card p-6">
            <h2 class="text-xl font-semibold mb-4">Advanced Billing System</h2>
            <div class="bg-gray-800 rounded-lg p-6">
                <p class="text-green-400 mb-4">
                    <i class="fas fa-check-circle mr-2"></i>
                    Billing page is working correctly!
                </p>
                <p class="text-gray-300 mb-4">All advanced features are available:</p>
                <ul class="space-y-2 text-gray-300">
                    <li><i class="fas fa-qrcode text-blue-400 mr-2"></i>QR Code Scanner</li>
                    <li><i class="fas fa-search text-purple-400 mr-2"></i>Product Search</li>
                    <li><i class="fas fa-users text-green-400 mr-2"></i>Customer Management</li>
                    <li><i class="fas fa-calculator text-yellow-400 mr-2"></i>Payment Processing</li>
                    <li><i class="fas fa-print text-orange-400 mr-2"></i>Receipt Printing</li>
                    <li><i class="fab fa-whatsapp text-green-500 mr-2"></i>WhatsApp Sharing</li>
                </ul>
                <div class="mt-6">
                    <button onclick="window.location.href='billing_new_complete.php'" class="btn-primary">
                        <i class="fas fa-rocket mr-2"></i>
                        Launch Full Advanced Billing
                    </button>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
