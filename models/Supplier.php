<?php
require_once 'config/database.php';

class Supplier {
    private $conn;
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    public function getAll($page = 1, $limit = 10, $search = '', $sort = 'latest') {
        $offset = ($page - 1) * $limit;
        
        $whereClause = '';
        $params = [];
        
        if (!empty($search)) {
            $whereClause = "WHERE company_name LIKE ? OR contact_person LIKE ? OR phone LIKE ?";
            $params = ["%$search%", "%$search%", "%$search%"];
        }
        
        // Determine sort order
        $orderClause = '';
        switch ($sort) {
            case 'latest':
                $orderClause = "ORDER BY created_at DESC";
                break;
            case 'oldest':
                $orderClause = "ORDER BY created_at ASC";
                break;
            case 'name_asc':
                $orderClause = "ORDER BY company_name ASC";
                break;
            case 'name_desc':
                $orderClause = "ORDER BY company_name DESC";
                break;
            case 'products_desc':
                $orderClause = "ORDER BY (SELECT COUNT(*) FROM products WHERE supplier_id = suppliers.id) DESC";
                break;
            case 'products_asc':
                $orderClause = "ORDER BY (SELECT COUNT(*) FROM products WHERE supplier_id = suppliers.id) ASC";
                break;
            default:
                $orderClause = "ORDER BY created_at DESC";
        }
        
        $query = "
            SELECT * FROM suppliers 
            $whereClause 
            $orderClause 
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
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function update($id, $data) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE suppliers SET 
                    company_name = ?, contact_person = ?, phone = ?, address = ? 
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $data['company_name'],
                $data['contact_person'] ?? null,
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $id
            ]);
            
            return ['success' => $result, 'message' => $result ? 'Supplier updated successfully' : 'Failed to update supplier'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM products WHERE supplier_id = ?");
            $stmt->execute([$id]);
            $productCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            if ($productCount > 0) {
                return ['success' => false, 'message' => 'Cannot delete supplier with existing products'];
            }
            
            $stmt = $this->conn->prepare("DELETE FROM suppliers WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            return ['success' => $result, 'message' => $result ? 'Supplier deleted successfully' : 'Failed to delete supplier'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function search($query) {
        $stmt = $this->conn->prepare("
            SELECT * FROM suppliers 
            WHERE company_name LIKE ? OR contact_person LIKE ? OR phone LIKE ? 
            ORDER BY company_name ASC 
            LIMIT 20
        ");
        $stmt->execute(["%$query%", "%$query%", "%$query%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getStats() {
        $stats = [];
        
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM suppliers");
        $stmt->execute();
        $stats['total_suppliers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as total FROM suppliers 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $stmt->execute();
        $stats['new_suppliers_30_days'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $this->conn->prepare("
            SELECT 
                s.*, COUNT(p.id) as product_count,
                COALESCE(SUM(p.stock * p.cost_price), 0) as total_inventory_value
            FROM suppliers s 
            LEFT JOIN products p ON s.id = p.supplier_id 
            GROUP BY s.id 
            ORDER BY product_count DESC 
            LIMIT 5
        ");
        $stmt->execute();
        $stats['top_suppliers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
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
}
?>
