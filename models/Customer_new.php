<?php
require_once 'config/database.php';

class Customer {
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
            $whereClause = "WHERE name LIKE ? OR phone LIKE ? OR email LIKE ?";
            $params = ["%$search%", "%$search%", "%$search%"];
        }
        
        $query = "
            SELECT * FROM customers 
            $whereClause 
            ORDER BY created_at DESC 
            LIMIT $limit OFFSET $offset
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $countQuery = "SELECT COUNT(*) as total FROM customers $whereClause";
        $countParams = $params;
        $countStmt = $this->conn->prepare($countQuery);
        $countStmt->execute($countParams);
        $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        return [
            'customers' => $customers,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ];
    }
    
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM customers WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function create($data) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO customers (name, phone, email, address) 
                VALUES (?, ?, ?, ?)
            ");
            
            return $stmt->execute([
                $data['name'],
                $data['phone'] ?? null,
                $data['email'] ?? null,
                $data['address'] ?? null
            ]);
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function update($id, $data) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE customers SET name = ?, phone = ?, email = ?, address = ? 
                WHERE id = ?
            ");
            
            return $stmt->execute([
                $data['name'],
                $data['phone'] ?? null,
                $data['email'] ?? null,
                $data['address'] ?? null,
                $id
            ]);
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM customers WHERE id = ?");
            return $stmt->execute([$id]);
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function search($query) {
        $stmt = $this->conn->prepare("
            SELECT * FROM customers 
            WHERE name LIKE ? OR phone LIKE ? OR email LIKE ? 
            ORDER BY name 
            LIMIT 20
        ");
        $stmt->execute(["%$query%", "%$query%", "%$query%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getTotalSpent($customerId) {
        $stmt = $this->conn->prepare("
            SELECT COALESCE(SUM(total), 0) as total_spent 
            FROM invoices 
            WHERE customer_id = ?
        ");
        $stmt->execute([$customerId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total_spent'];
    }
    
    public function getCustomerPurchases($customerId) {
        $stmt = $this->conn->prepare("
            SELECT i.*, COUNT(ii.id) as item_count 
            FROM invoices i 
            LEFT JOIN invoice_items ii ON i.id = ii.invoice_id 
            WHERE i.customer_id = ? 
            ORDER BY i.created_at DESC
        ");
        $stmt->execute([$customerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getStats() {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) as total_customers,
                COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as new_customers,
                COALESCE(AVG(total_spent), 0) as avg_spent
            FROM customers c
            LEFT JOIN (
                SELECT customer_id, SUM(total) as total_spent
                FROM invoices 
                GROUP BY customer_id
            ) totals ON c.id = totals.customer_id
        ");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get top customers
        $topStmt = $this->conn->prepare("
            SELECT c.id, c.name, SUM(i.total) as total_spent, COUNT(i.id) as purchase_count
            FROM customers c
            JOIN invoices i ON c.id = i.customer_id
            GROUP BY c.id, c.name
            ORDER BY total_spent DESC
            LIMIT 10
        ");
        $topStmt->execute();
        $result['top_customers'] = $topStmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $result;
    }
}
?>
