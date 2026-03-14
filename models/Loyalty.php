<?php
require_once 'config/database.php';

class Loyalty {
    private $conn;
    private $pointsPerDollar = 10; // 10 points per $1 spent
    private $redemptionRate = 100; // 100 points = $1 discount
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    public function getCustomerLoyalty($customerId) {
        $stmt = $this->conn->prepare("
            SELECT cl.*, c.name as customer_name, c.email
            FROM customer_loyalty cl
            JOIN customers c ON cl.customer_id = c.id
            WHERE cl.customer_id = ?
        ");
        $stmt->execute([$customerId]);
        $loyalty = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$loyalty) {
            // Create loyalty record for new customer
            $this->createLoyaltyAccount($customerId);
            return $this->getCustomerLoyalty($customerId);
        }
        
        return $loyalty;
    }
    
    public function createLoyaltyAccount($customerId) {
        $stmt = $this->conn->prepare("
            INSERT INTO customer_loyalty (customer_id, points_earned, points_redeemed, total_points)
            VALUES (?, 0, 0, 0)
        ");
        return $stmt->execute([$customerId]);
    }
    
    public function earnPoints($customerId, $invoiceId, $amount) {
        $points = intval($amount * $this->pointsPerDollar);
        
        if ($points <= 0) return false;
        
        try {
            $this->conn->beginTransaction();
            
            // Update loyalty account
            $stmt = $this->conn->prepare("
                INSERT INTO customer_loyalty (customer_id, points_earned, total_points)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                points_earned = points_earned + ?,
                total_points = total_points + ?
            ");
            $stmt->execute([$customerId, $points, $points, $points, $points]);
            
            // Record transaction
            $stmt = $this->conn->prepare("
                INSERT INTO loyalty_transactions (customer_id, invoice_id, type, points, description)
                VALUES (?, ?, 'earned', ?, ?)
            ");
            $description = "Earned $points points from purchase of $" . number_format($amount, 2);
            $stmt->execute([$customerId, $invoiceId, $points, $description]);
            
            $this->conn->commit();
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }
    
    public function redeemPoints($customerId, $pointsToRedeem, $invoiceId = null) {
        $loyalty = $this->getCustomerLoyalty($customerId);
        
        if ($loyalty['total_points'] < $pointsToRedeem) {
            return ['success' => false, 'message' => 'Insufficient points'];
        }
        
        try {
            $this->conn->beginTransaction();
            
            // Update loyalty account
            $stmt = $this->conn->prepare("
                UPDATE customer_loyalty 
                SET points_redeemed = points_redeemed + ?,
                    total_points = total_points - ?
                WHERE customer_id = ?
            ");
            $stmt->execute([$pointsToRedeem, $pointsToRedeem, $customerId]);
            
            // Record transaction
            $stmt = $this->conn->prepare("
                INSERT INTO loyalty_transactions (customer_id, invoice_id, type, points, description)
                VALUES (?, ?, 'redeemed', ?, ?)
            ");
            $description = "Redeemed $pointsToRedeem points for $" . number_format($pointsToRedeem / $this->redemptionRate, 2) . " discount";
            $stmt->execute([$customerId, $invoiceId, $pointsToRedeem, $description]);
            
            $this->conn->commit();
            
            return [
                'success' => true, 
                'discount_amount' => $pointsToRedeem / $this->redemptionRate,
                'message' => "Successfully redeemed $pointsToRedeem points"
            ];
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => 'Failed to redeem points'];
        }
    }
    
    public function getLoyaltyTransactions($customerId, $limit = 50) {
        $stmt = $this->conn->prepare("
            SELECT lt.*, i.invoice_number
            FROM loyalty_transactions lt
            LEFT JOIN invoices i ON lt.invoice_id = i.id
            WHERE lt.customer_id = ?
            ORDER BY lt.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$customerId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getLoyaltyStats() {
        $stats = [];
        
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM customer_loyalty");
        $stmt->execute();
        $stats['total_members'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $this->conn->prepare("SELECT SUM(total_points) as total FROM customer_loyalty");
        $stmt->execute();
        $stats['total_points_issued'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        $stmt = $this->conn->prepare("SELECT SUM(points_redeemed) as total FROM customer_loyalty");
        $stmt->execute();
        $stats['total_points_redeemed'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as total 
            FROM loyalty_transactions 
            WHERE type = 'earned' 
            AND DATE(created_at) = CURDATE()
        ");
        $stmt->execute();
        $stats['points_earned_today'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        return $stats;
    }
    
    public function getStats() {
        $stats = $this->getLoyaltyStats();
        
        return [
            'total_members' => $stats['total_members'] ?? 0,
            'total_points_issued' => $stats['total_points_issued'] ?? 0,
            'total_points_redeemed' => $stats['total_points_redeemed'] ?? 0,
            'active_points' => ($stats['total_points_issued'] ?? 0) - ($stats['total_points_redeemed'] ?? 0)
        ];
    }
    
    public function getTopCustomers($limit = 10) {
        $stmt = $this->conn->prepare("
            SELECT c.name, c.email, cl.total_points, cl.points_earned
            FROM customer_loyalty cl
            JOIN customers c ON cl.customer_id = c.id
            ORDER BY cl.total_points DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getPointsPerDollar() {
        return $this->pointsPerDollar;
    }
    
    public function getRedemptionRate() {
        return $this->redemptionRate;
    }
}
?>
