<?php
class Database {
    private $host = 'localhost';
    private $username = 'root';
    private $password = '';
    private $database = 'manzar_pos';
    private $conn;
    
    public function __construct() {
        $this->connect();
        $this->createDatabase();
        $this->selectDatabase();
        $this->createTables();
    }
    
    private function connect() {
        try {
            $this->conn = new PDO("mysql:host=$this->host", $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    private function createDatabase() {
        try {
            $this->conn->exec("CREATE DATABASE IF NOT EXISTS `$this->database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch(PDOException $e) {
            die("Database creation failed: " . $e->getMessage());
        }
    }
    
    private function selectDatabase() {
        try {
            $this->conn->exec("USE `$this->database`");
        } catch(PDOException $e) {
            die("Database selection failed: " . $e->getMessage());
        }
    }
    
    private function createTables() {
        try {
            // Users table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `users` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `name` VARCHAR(100) NOT NULL,
                    `email` VARCHAR(100) UNIQUE NOT NULL,
                    `password` VARCHAR(255) NOT NULL,
                    `role` ENUM('admin', 'staff') DEFAULT 'staff',
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Suppliers table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `suppliers` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `company_name` VARCHAR(100) NOT NULL,
                    `contact_person` VARCHAR(100),
                    `phone` VARCHAR(20),
                    `address` TEXT,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Products table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `products` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `product_code` VARCHAR(50) UNIQUE NOT NULL,
                    `barcode` VARCHAR(50),
                    `name` VARCHAR(100) NOT NULL,
                    `category` VARCHAR(50),
                    `cost_price` DECIMAL(10,2) NOT NULL,
                    `sale_price` DECIMAL(10,2) NOT NULL,
                    `stock` INT DEFAULT 0,
                    `low_stock_threshold` INT DEFAULT 5,
                    `supplier_id` INT,
                    `image` VARCHAR(255),
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`supplier_id`) REFERENCES `suppliers`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Add barcode column if it doesn't exist
            $this->conn->exec("
                ALTER TABLE `products` 
                ADD COLUMN IF NOT EXISTS `barcode` VARCHAR(50) AFTER `product_code`
            ");
            
            // Customers table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `customers` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `name` VARCHAR(100) NOT NULL,
                    `phone` VARCHAR(20),
                    `email` VARCHAR(100),
                    `address` TEXT,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Invoices table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `invoices` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `invoice_number` VARCHAR(50) UNIQUE NOT NULL,
                    `customer_id` INT,
                    `subtotal` DECIMAL(10,2) NOT NULL,
                    `discount` DECIMAL(10,2) DEFAULT 0,
                    `loyalty_discount` DECIMAL(10,2) DEFAULT 0,
                    `tax` DECIMAL(10,2) DEFAULT 0,
                    `total` DECIMAL(10,2) NOT NULL,
                    `profit` DECIMAL(10,2) DEFAULT 0,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Add loyalty_discount column if it doesn't exist
            $this->conn->exec("
                ALTER TABLE `invoices` 
                ADD COLUMN IF NOT EXISTS `loyalty_discount` DECIMAL(10,2) DEFAULT 0 AFTER `discount`
            ");
            
            // Invoice items table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `invoice_items` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `invoice_id` INT NOT NULL,
                    `product_id` INT NOT NULL,
                    `quantity` INT NOT NULL,
                    `price` DECIMAL(10,2) NOT NULL,
                    `cost_price` DECIMAL(10,2) NOT NULL,
                    `total` DECIMAL(10,2) NOT NULL,
                    FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Stock logs table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `stock_logs` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `product_id` INT NOT NULL,
                    `type` ENUM('sale', 'restock') NOT NULL,
                    `quantity` INT NOT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Customer loyalty table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `customer_loyalty` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `customer_id` INT NOT NULL,
                    `points_earned` INT DEFAULT 0,
                    `points_redeemed` INT DEFAULT 0,
                    `total_points` INT DEFAULT 0,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Loyalty transactions table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `loyalty_transactions` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `customer_id` INT NOT NULL,
                    `invoice_id` INT,
                    `type` ENUM('earned', 'redeemed') NOT NULL,
                    `points` INT NOT NULL,
                    `description` TEXT,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Expenses table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `expenses` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `category` VARCHAR(50) NOT NULL,
                    `description` TEXT,
                    `amount` DECIMAL(10,2) NOT NULL,
                    `date` DATE NOT NULL,
                    `receipt_image` VARCHAR(255),
                    `created_by` INT,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
        // Add balance column to customers table for credit tracking
            $this->conn->exec("
                ALTER TABLE `customers` 
                ADD COLUMN IF NOT EXISTS `balance` DECIMAL(10,2) DEFAULT 0 COMMENT 'Customer credit/debt balance'
            ");
            
            // Add payment tracking columns to invoices table
            $this->conn->exec("
                ALTER TABLE `invoices` 
                ADD COLUMN IF NOT EXISTS `paid_amount` DECIMAL(10,2) DEFAULT 0 COMMENT 'Amount paid by customer',
                ADD COLUMN IF NOT EXISTS `balance_amount` DECIMAL(10,2) DEFAULT 0 COMMENT 'Remaining balance amount',
                ADD COLUMN IF NOT EXISTS `payment_method` VARCHAR(20) DEFAULT 'cash' COMMENT 'Payment method used',
                ADD COLUMN IF NOT EXISTS `payment_status` ENUM('paid', 'partial', 'credit') DEFAULT 'paid' COMMENT 'Payment status'
            ");
            
            // Create customer balance transactions table for tracking credit history
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `customer_balance_transactions` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `customer_id` INT NOT NULL,
                    `invoice_id` INT,
                    `type` ENUM('sale', 'payment', 'adjustment') NOT NULL,
                    `amount` DECIMAL(10,2) NOT NULL,
                    `balance_before` DECIMAL(10,2) NOT NULL,
                    `balance_after` DECIMAL(10,2) NOT NULL,
                    `description` TEXT,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Sales table for billing system
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `sales` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `customer_id` INT,
                    `total_amount` DECIMAL(10,2) NOT NULL,
                    `paid_amount` DECIMAL(10,2) NOT NULL,
                    `payment_status` ENUM('Paid', 'Pending') DEFAULT 'Pending',
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Sale items table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `sale_items` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `sale_id` INT NOT NULL,
                    `product_id` INT NOT NULL,
                    `quantity` INT NOT NULL,
                    `unit_price` DECIMAL(10,2) NOT NULL,
                    `subtotal` DECIMAL(10,2) NOT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`sale_id`) REFERENCES `sales`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            
            // Stock logs table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `stock_logs` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `product_id` INT NOT NULL,
                    `type` ENUM('sale', 'purchase', 'adjustment', 'return') NOT NULL,
                    `quantity` INT NOT NULL,
                    `description` TEXT,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch(PDOException $e) {
            die("Table creation failed: " . $e->getMessage());
        }
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function generateProductCode() {
        $prefix = 'PRD';
        $year = date('Y');
        $maxAttempts = 10;
        $attempt = 0;
        
        while ($attempt < $maxAttempts) {
            // Generate a more unique code with timestamp and random component
            $timestamp = date('ymdHis'); // YYMMDDHHMMSS
            $random = mt_rand(100, 999); // 3-digit random number
            $code = $prefix . $timestamp . $random;
            
            // Check if this code already exists
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM products WHERE product_code = ?");
            $stmt->execute([$code]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['count'] == 0) {
                return $code; // Return the unique code
            }
            
            $attempt++;
        }
        
        // Fallback to original method if all attempts fail
        $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM products WHERE product_code LIKE ?");
        $stmt->execute(["$prefix$year%"]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $count = $result['count'] + 1;
        return $prefix . $year . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
    
    public function generateInvoiceNumber() {
        $prefix = 'INV';
        $date = date('Ymd');
        $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM invoices WHERE invoice_number LIKE ?");
        $stmt->execute(["$prefix$date%"]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $count = $result['count'] + 1;
        return $prefix . $date . str_pad($count, 3, '0', STR_PAD_LEFT);
    }
}
?>
