<?php
require_once 'config/database.php';

class Product {
    private $conn;
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    public function getAll($page = 1, $limit = 10, $search = '') {
        $offset = ($page - 1) * $limit;
        $whereClause = '';
        $params = [];
        
        if (!empty($search)) {
            $whereClause = "WHERE p.name LIKE ? OR p.product_code LIKE ? OR p.category LIKE ?";
            $params = ["%$search%", "%$search%", "%$search%"];
        }
        
        $query = "
            SELECT p.*, s.company_name as supplier_name 
            FROM products p 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            $whereClause 
            ORDER BY p.created_at DESC 
            LIMIT $limit OFFSET $offset
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $countQuery = "
            SELECT COUNT(*) as total 
            FROM products p 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            $whereClause
        ";
        
        $countParams = $params;
        $countStmt = $this->conn->prepare($countQuery);
        $countStmt->execute($countParams);
        $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        return [
            'products' => $products,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ];
    }
    
    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT p.*, s.company_name as supplier_name 
            FROM products p 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getByCode($code) {
        $stmt = $this->conn->prepare("
            SELECT p.*, s.company_name as supplier_name 
            FROM products p 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            WHERE p.product_code = ?
        ");
        $stmt->execute([$code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function create($data) {
        try {
            $this->conn->beginTransaction();
            
            $db = new Database();
            $productCode = $db->generateProductCode();
            
            $stmt = $this->conn->prepare("
                INSERT INTO products (
                    product_code, name, category, cost_price, sale_price, 
                    stock, low_stock_threshold, supplier_id, image
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $productCode,
                $data['name'],
                $data['category'] ?? 'General',
                $data['cost_price'],
                $data['sale_price'],
                $data['stock'] ?? 0,
                $data['low_stock_threshold'] ?? 5,
                $data['supplier_id'] ?? null,
                $data['image'] ?? null
            ]);
            
            if ($result) {
                $productId = $this->conn->lastInsertId();
                
                // Log initial stock
                if (!empty($data['stock'])) {
                    $this->logStockChange($productId, 'restock', $data['stock']);
                }
                
                $this->conn->commit();
                return ['success' => true, 'id' => $productId];
            }
            
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Failed to create product'];
            
        } catch(PDOException $e) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function update($id, $data) {
        try {
            $this->conn->beginTransaction();
            
            $stmt = $this->conn->prepare("
                UPDATE products SET 
                    name = ?, category = ?, cost_price = ?, sale_price = ?, 
                    low_stock_threshold = ?, supplier_id = ?, image = ?
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $data['name'],
                $data['category'] ?? 'General',
                $data['cost_price'],
                $data['sale_price'],
                $data['low_stock_threshold'] ?? 5,
                $data['supplier_id'] ?? null,
                $data['image'] ?? null,
                $id
            ]);
            
            if ($result) {
                $this->conn->commit();
                return ['success' => true];
            }
            
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Failed to update product'];
            
        } catch(PDOException $e) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM products WHERE id = ?");
            return $stmt->execute([$id]);
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function search($query) {
        $stmt = $this->conn->prepare("
            SELECT p.*, s.company_name as supplier_name 
            FROM products p 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            WHERE (p.name LIKE ? OR p.product_code LIKE ?) AND p.stock > 0
            ORDER BY p.name
            LIMIT 20
        ");
        $stmt->execute(["%$query%", "%$query%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCategories() {
        $stmt = $this->conn->prepare("
            SELECT DISTINCT category FROM products ORDER BY category
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    public function getStats() {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) as total_products,
                SUM(stock) as total_stock,
                COUNT(CASE WHEN stock <= low_stock_threshold THEN 1 END) as low_stock_count,
                SUM(stock * cost_price) as total_cost_value,
                SUM(stock * sale_price) as total_sale_value
            FROM products
        ");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getLowStockProducts($threshold = null) {
        if ($threshold === null) {
            $stmt = $this->conn->prepare("
                SELECT p.*, s.company_name as supplier_name 
                FROM products p 
                LEFT JOIN suppliers s ON p.supplier_id = s.id 
                WHERE p.stock <= p.low_stock_threshold
                ORDER BY p.stock ASC
            ");
            $stmt->execute();
        } else {
            $stmt = $this->conn->prepare("
                SELECT p.*, s.company_name as supplier_name 
                FROM products p 
                LEFT JOIN suppliers s ON p.supplier_id = s.id 
                WHERE p.stock <= ?
                ORDER BY p.stock ASC
            ");
            $stmt->execute([$threshold]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function updateStock($productId, $quantity, $type) {
        try {
            $this->conn->beginTransaction();
            
            if ($type === 'sale') {
                $stmt = $this->conn->prepare("
                    UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?
                ");
                $result = $stmt->execute([$quantity, $productId, $quantity]);
            } else {
                $stmt = $this->conn->prepare("
                    UPDATE products SET stock = stock + ? WHERE id = ?
                ");
                $result = $stmt->execute([$quantity, $productId]);
            }
            
            if ($result) {
                $this->logStockChange($productId, $type, $quantity);
                $this->conn->commit();
                return true;
            }
            
            $this->conn->rollBack();
            return false;
            
        } catch(PDOException $e) {
            $this->conn->rollBack();
            return false;
        }
    }
    
    public function getStockLogs($productId) {
        $stmt = $this->conn->prepare("
            SELECT sl.*, p.name as product_name 
            FROM stock_logs sl 
            JOIN products p ON sl.product_id = p.id 
            WHERE sl.product_id = ? 
            ORDER BY sl.created_at DESC
        ");
        $stmt->execute([$productId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function logStockChange($productId, $type, $quantity) {
        $stmt = $this->conn->prepare("
            INSERT INTO stock_logs (product_id, type, quantity) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$productId, $type, $quantity]);
    }
}
?>
