<?php
require_once 'config/database.php';

class Invoice {
    private $conn;
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    public function getAll($page = 1, $limit = 10, $search = '', $dateFrom = '', $dateTo = '') {
        $offset = ($page - 1) * $limit;
        $whereClause = 'WHERE 1=1';
        $params = [];
        
        if (!empty($search)) {
            $whereClause .= " AND (i.invoice_number LIKE ? OR c.name LIKE ? OR c.phone LIKE ?)";
            $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
        }
        
        if (!empty($dateFrom)) {
            $whereClause .= " AND DATE(i.created_at) >= ?";
            $params[] = $dateFrom;
        }
        
        if (!empty($dateTo)) {
            $whereClause .= " AND DATE(i.created_at) <= ?";
            $params[] = $dateTo;
        }
        
        $query = "
            SELECT i.*, c.name as customer_name, c.phone as customer_phone 
            FROM invoices i 
            LEFT JOIN customers c ON i.customer_id = c.id 
            $whereClause 
            ORDER BY i.created_at DESC 
            LIMIT $limit OFFSET $offset
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $countQuery = "
            SELECT COUNT(*) as total 
            FROM invoices i 
            LEFT JOIN customers c ON i.customer_id = c.id 
            $whereClause
        ";
        
        $countParams = $params;
        $countStmt = $this->conn->prepare($countQuery);
        $countStmt->execute($countParams);
        $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        return [
            'invoices' => $invoices,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit)
        ];
    }
    
    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT i.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email 
            FROM invoices i 
            LEFT JOIN customers c ON i.customer_id = c.id 
            WHERE i.id = ?
        ");
        $stmt->execute([$id]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($invoice) {
            $stmt = $this->conn->prepare("
                SELECT ii.*, p.name as product_name, p.product_code 
                FROM invoice_items ii 
                JOIN products p ON ii.product_id = p.id 
                WHERE ii.invoice_id = ?
            ");
            $stmt->execute([$id]);
            $invoice['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        return $invoice;
    }
    
    public function create($data) {
        try {
            $this->conn->beginTransaction();
            
            $db = new Database();
            $invoiceNumber = $db->generateInvoiceNumber();
            
            $subtotal = $data['subtotal'];
            $discount = $data['discount'] ?? 0;
            $tax = $data['tax'] ?? 0;
            $total = $subtotal - $discount + $tax;
            $profit = 0;
            
            // Calculate profit from invoice items
            foreach ($data['items'] as $item) {
                $product = $this->getProductById($item['product_id']);
                if ($product) {
                    $profit += ($item['price'] - $product['cost_price']) * $item['quantity'];
                }
            }
            
            $stmt = $this->conn->prepare("
                INSERT INTO invoices (
                    invoice_number, customer_id, subtotal, discount, tax, total, profit
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $invoiceNumber,
                $data['customer_id'] ?? null,
                $subtotal,
                $discount,
                $tax,
                $total,
                $profit
            ]);
            
            $invoiceId = $this->conn->lastInsertId();
            
            // Insert invoice items
            foreach ($data['items'] as $item) {
                $itemTotal = $item['price'] * $item['quantity'];
                $stmt = $this->conn->prepare("
                    INSERT INTO invoice_items (
                        invoice_id, product_id, quantity, price, cost_price, total
                    ) VALUES (?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $invoiceId,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price'],
                    $item['cost_price'],
                    $itemTotal
                ]);
                
                // Update product stock
                $this->updateProductStock($item['product_id'], $item['quantity']);
            }
            
            $this->conn->commit();
            return ['success' => true, 'id' => $invoiceId];
            
        } catch(PDOException $e) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function update($id, $data) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE invoices SET 
                    customer_id = ?, subtotal = ?, discount = ?, tax = ?, total = ?, profit = ?
                WHERE id = ?
            ");
            
            return $stmt->execute([
                $data['customer_id'] ?? null,
                $data['subtotal'],
                $data['discount'] ?? 0,
                $data['tax'] ?? 0,
                $data['total'],
                $data['profit'] ?? 0,
                $id
            ]);
        } catch(PDOException $e) {
            return false;
        }
    }
    
    public function delete($id) {
        try {
            $this->conn->beginTransaction();
            
            // Get invoice items to restore stock
            $stmt = $this->conn->prepare("
                SELECT product_id, quantity FROM invoice_items WHERE invoice_id = ?
            ");
            $stmt->execute([$id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Restore stock for each item
            foreach ($items as $item) {
                $this->restoreProductStock($item['product_id'], $item['quantity']);
            }
            
            // Delete invoice (cascade will delete items)
            $stmt = $this->conn->prepare("DELETE FROM invoices WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            if ($result) {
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
    
    public function getStats($period = 'month') {
        $dateCondition = '';
        switch ($period) {
            case 'today':
                $dateCondition = "DATE(i.created_at) = CURDATE()";
                break;
            case 'month':
                $dateCondition = "YEAR(i.created_at) = YEAR(CURDATE()) AND MONTH(i.created_at) = MONTH(CURDATE())";
                break;
            case 'year':
                $dateCondition = "YEAR(i.created_at) = YEAR(CURDATE())";
                break;
        }
        
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) as total_invoices,
                COALESCE(SUM(total), 0) as total_revenue,
                COALESCE(SUM(profit), 0) as total_profit,
                COALESCE(AVG(total), 0) as avg_invoice_value
            FROM invoices 
            WHERE $dateCondition
        ");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function getDailySales($days = 30) {
        $stmt = $this->conn->prepare("
            SELECT 
                DATE(i.created_at) as date,
                COUNT(*) as invoice_count,
                SUM(total) as total_sales,
                SUM(profit) as total_profit
            FROM invoices 
            WHERE i.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY DATE(i.created_at)
            ORDER BY date ASC
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getMonthlySales($months = 12) {
        $stmt = $this->conn->prepare("
            SELECT 
                DATE_FORMAT(i.created_at, '%Y-%m') as month,
                COUNT(*) as invoice_count,
                SUM(total) as total_sales,
                SUM(profit) as total_profit
            FROM invoices 
            WHERE i.created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
            GROUP BY DATE_FORMAT(i.created_at, '%Y-%m')
            ORDER BY month ASC
        ");
        $stmt->execute([$months]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getTopSellingProducts($limit = 10, $period = 'month') {
        $dateCondition = '';
        switch ($period) {
            case 'today':
                $dateCondition = "DATE(ii.created_at) = CURDATE()";
                break;
            case 'month':
                $dateCondition = "YEAR(ii.created_at) = YEAR(CURDATE()) AND MONTH(ii.created_at) = MONTH(CURDATE())";
                break;
            case 'year':
                $dateCondition = "YEAR(ii.created_at) = YEAR(CURDATE())";
                break;
        }
        
        $query = "
            SELECT 
                p.id, p.name, p.product_code, p.category,
                SUM(ii.quantity) as total_sold,
                SUM(ii.total) as total_revenue,
                SUM(ii.quantity * (ii.price - ii.cost_price)) as total_profit
            FROM invoice_items ii
            JOIN products p ON ii.product_id = p.id
            JOIN invoices i ON ii.invoice_id = i.id
            WHERE $dateCondition
            GROUP BY p.id, p.name, p.product_code, p.category
            ORDER BY total_sold DESC
            LIMIT $limit
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    private function getProductById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    private function updateProductStock($productId, $quantity) {
        $stmt = $this->conn->prepare("
            UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?
        ");
        $stmt->execute([$quantity, $productId, $quantity]);
        
        // Log stock change
        $logStmt = $this->conn->prepare("
            INSERT INTO stock_logs (product_id, type, quantity) 
            VALUES (?, 'sale', ?)
        ");
        $logStmt->execute([$productId, $quantity]);
    }
    
    private function restoreProductStock($productId, $quantity) {
        $stmt = $this->conn->prepare("
            UPDATE products SET stock = stock + ? WHERE id = ?
        ");
        $stmt->execute([$quantity, $productId]);
        
        // Log stock change
        $logStmt = $this->conn->prepare("
            INSERT INTO stock_logs (product_id, type, quantity) 
            VALUES (?, 'restock', ?)
        ");
        $logStmt->execute([$productId, $quantity]);
    }
}
?>
