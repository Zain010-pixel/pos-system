<?php
require_once 'config/database.php';

class Supplier {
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
            $whereClause = "WHERE company_name LIKE ? OR contact_person LIKE ? OR phone LIKE ?";
            $params = ["%$search%", "%$search%", "%$search%"];
        }
        
        $query = "
            SELECT * FROM suppliers 
            $whereClause 
            ORDER BY created_at DESC 
            LIMIT $limit OFFSET $offset
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $countQuery = "SELECT COUNT(*) as total FROM suppliers $whereClause";
        $countParams = $params;
        $countStmt = $this->conn->prepare($countQuery);
        $countStmt->execute($countParams);
        $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        return [
            'suppliers' => $suppliers,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ];
    }
    
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM suppliers WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function create($data) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO suppliers (company_name, contact_person, phone, address) 
                VALUES (?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $data['company_name'],
                $data['contact_person'] ?? null,
                $data['phone'] ?? null,
                $data['address'] ?? null
            ]);
            
            if ($result) {
                $supplierId = $this->conn->lastInsertId();
                return ['success' => true, 'id' => $supplierId];
            }
            
            return ['success' => false, 'message' => 'Failed to create supplier'];
        } catch(PDOException $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function update($id, $data) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE suppliers SET 
                    company_name = ?, contact_person = ?, phone = ?, address = ? 
                WHERE id = ?
            ");
            
            return $stmt->execute([
                $data['company_name'],
                $data['contact_person'] ?? null,
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $id
            ]);
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM suppliers WHERE id = ?");
            return $stmt->execute([$id]);
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function search($query) {
        $stmt = $this->conn->prepare("
            SELECT * FROM suppliers 
            WHERE company_name LIKE ? OR contact_person LIKE ? 
            ORDER BY company_name 
            LIMIT 20
        ");
        $stmt->execute(["%$query%", "%$query%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getSupplierProducts($supplierId) {
        $stmt = $this->conn->prepare("
            SELECT * FROM products 
            WHERE supplier_id = ? 
            ORDER BY name ASC
        ");
        $stmt->execute([$supplierId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getSupplierInventoryValue($supplierId) {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) as product_count,
                SUM(stock) as total_stock,
                SUM(stock * cost_price) as total_cost_value,
                SUM(stock * sale_price) as total_sale_value
            FROM products 
            WHERE supplier_id = ?
        ");
        $stmt->execute([$supplierId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getStats() {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) as total_suppliers,
                COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as new_suppliers
            FROM suppliers
        ");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get top suppliers
        $topStmt = $this->conn->prepare("
            SELECT s.id, s.company_name, COUNT(p.id) as product_count, SUM(p.stock) as total_stock
            FROM suppliers s
            LEFT JOIN products p ON s.id = p.supplier_id
            GROUP BY s.id, s.company_name
            ORDER BY product_count DESC
            LIMIT 10
        ");
        $topStmt->execute();
        $result['top_suppliers'] = $topStmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $result;
    }
}
?>
