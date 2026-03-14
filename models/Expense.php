<?php
require_once 'config/database.php';

class Expense {
    private $conn;
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    public function create($data) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO expenses (category, description, amount, date, receipt_image, created_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $data['category'],
                $data['description'] ?? '',
                $data['amount'],
                $data['date'],
                $data['receipt_image'] ?? null,
                $data['created_by'] ?? null
            ]);
            
            if ($result) {
                $expenseId = $this->conn->lastInsertId();
                return ['success' => true, 'id' => $expenseId];
            }
            
            return ['success' => false, 'message' => 'Failed to create expense'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function getAll($page = 1, $limit = 10, $category = '', $dateFrom = '', $dateTo = '') {
        $offset = ($page - 1) * $limit;
        
        $whereClause = 'WHERE 1=1';
        $params = [];
        
        if (!empty($category)) {
            $whereClause .= " AND e.category = ?";
            $params[] = $category;
        }
        
        if (!empty($dateFrom)) {
            $whereClause .= " AND e.date >= ?";
            $params[] = $dateFrom;
        }
        
        if (!empty($dateTo)) {
            $whereClause .= " AND e.date <= ?";
            $params[] = $dateTo;
        }
        
        $query = "
            SELECT e.*, u.name as created_by_name
            FROM expenses e
            LEFT JOIN users u ON e.created_by = u.id
            $whereClause
            ORDER BY e.date DESC, e.created_at DESC
            LIMIT $limit OFFSET $offset
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get total count
        $countQuery = "
            SELECT COUNT(*) as total
            FROM expenses e
            $whereClause
        ";
        
        $countStmt = $this->conn->prepare($countQuery);
        $countStmt->execute($params);
        $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        return [
            'expenses' => $expenses,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ];
    }
    
    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT e.*, u.name as created_by_name
            FROM expenses e
            LEFT JOIN users u ON e.created_by = u.id
            WHERE e.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function update($id, $data) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE expenses SET 
                    category = ?, description = ?, amount = ?, date = ?, receipt_image = ?
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $data['category'],
                $data['description'] ?? '',
                $data['amount'],
                $data['date'],
                $data['receipt_image'] ?? null,
                $id
            ]);
            
            return ['success' => $result, 'message' => $result ? 'Expense updated successfully' : 'Failed to update expense'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM expenses WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            return ['success' => $result, 'message' => $result ? 'Expense deleted successfully' : 'Failed to delete expense'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function getCategories() {
        $stmt = $this->conn->prepare("SELECT DISTINCT category FROM expenses ORDER BY category");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    public function getStats($dateFrom = '', $dateTo = '') {
        $stats = [];
        
        $whereClause = '';
        $params = [];
        
        if (!empty($dateFrom)) {
            $whereClause .= " AND date >= ?";
            $params[] = $dateFrom;
        }
        
        if (!empty($dateTo)) {
            $whereClause .= " AND date <= ?";
            $params[] = $dateTo;
        }
        
        // Total expenses
        $stmt = $this->conn->prepare("SELECT SUM(amount) as total FROM expenses WHERE 1=1 $whereClause");
        $stmt->execute($params);
        $stats['total_expenses'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Expenses by category
        $stmt = $this->conn->prepare("
            SELECT category, SUM(amount) as total, COUNT(*) as count
            FROM expenses 
            WHERE 1=1 $whereClause
            GROUP BY category
            ORDER BY total DESC
        ");
        $stmt->execute($params);
        $stats['by_category'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // This month's expenses
        $stmt = $this->conn->prepare("
            SELECT SUM(amount) as total 
            FROM expenses 
            WHERE MONTH(date) = MONTH(CURRENT_DATE()) 
            AND YEAR(date) = YEAR(CURRENT_DATE())
        ");
        $stmt->execute();
        $stats['this_month'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Last month's expenses
        $stmt = $this->conn->prepare("
            SELECT SUM(amount) as total 
            FROM expenses 
            WHERE MONTH(date) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH) 
            AND YEAR(date) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
        ");
        $stmt->execute();
        $stats['last_month'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        return $stats;
    }
    
    public function getMonthlyExpenses($months = 12) {
        $stmt = $this->conn->prepare("
            SELECT 
                DATE_FORMAT(date, '%Y-%m') as month,
                SUM(amount) as total,
                COUNT(*) as count
            FROM expenses 
            WHERE date >= DATE_SUB(CURRENT_DATE(), INTERVAL ? MONTH)
            GROUP BY DATE_FORMAT(date, '%Y-%m')
            ORDER BY month ASC
        ");
        $stmt->execute([$months]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
