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
            
            // Products table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `products` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `product_code` VARCHAR(50) UNIQUE NOT NULL,
                    `name` VARCHAR(200) NOT NULL,
                    `category` VARCHAR(100) DEFAULT 'General',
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
            
            // Suppliers table
            $this->conn->exec("
                CREATE TABLE IF NOT EXISTS `suppliers` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `company_name` VARCHAR(200) NOT NULL,
                    `contact_person` VARCHAR(100),
                    `phone` VARCHAR(20),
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
                    `tax` DECIMAL(10,2) DEFAULT 0,
                    `total` DECIMAL(10,2) NOT NULL,
                    `profit` DECIMAL(10,2) DEFAULT 0,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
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
            
            // Create indexes for performance
            $this->conn->exec("CREATE INDEX IF NOT EXISTS idx_products_code ON products(product_code)");
            $this->conn->exec("CREATE INDEX IF NOT EXISTS idx_products_name ON products(name)");
            $this->conn->exec("CREATE INDEX IF NOT EXISTS idx_invoices_number ON invoices(invoice_number)");
            $this->conn->exec("CREATE INDEX IF NOT EXISTS idx_invoices_date ON invoices(created_at)");
            $this->conn->exec("CREATE INDEX IF NOT EXISTS idx_customers_name ON customers(name)");
            $this->conn->exec("CREATE INDEX IF NOT EXISTS idx_suppliers_company ON suppliers(company_name)");
            
        } catch(PDOException $e) {
            die("Table creation failed: " . $e->getMessage());
        }
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function generateInvoiceNumber() {
        $prefix = 'INV-' . date('Y-m');
        $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM invoices WHERE invoice_number LIKE ?");
        $stmt->execute([$prefix . '%']);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $count = $result['count'] + 1;
        return $prefix . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
    
    public function generateProductCode() {
        $prefix = 'PRD-' . date('ym');
        $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM products WHERE product_code LIKE ?");
        $stmt->execute([$prefix . '%']);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $count = $result['count'] + 1;
        return $prefix . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
?>
