<?php
require_once 'config/database.php';

class Customer {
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
            $whereClause = "WHERE name LIKE ? OR phone LIKE ? OR email LIKE ?";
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
                $orderClause = "ORDER BY name ASC";
                break;
            case 'name_desc':
                $orderClause = "ORDER BY name DESC";
                break;
            case 'spent_desc':
                $orderClause = "ORDER BY (SELECT COALESCE(SUM(total), 0) FROM invoices WHERE customer_id = customers.id) DESC";
                break;
            case 'spent_asc':
                $orderClause = "ORDER BY (SELECT COALESCE(SUM(total), 0) FROM invoices WHERE customer_id = customers.id) ASC";
                break;
            default:
                $orderClause = "ORDER BY created_at DESC";
        }
        
        $query = "
            SELECT * FROM customers 
            $whereClause 
            $orderClause 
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
            // Automatically append 'C' to customer name
            $name = trim($data['name']);
            if (!str_ends_with($name, 'C')) {
                $name .= 'C';
            }
            
            $stmt = $this->conn->prepare("
                INSERT INTO customers (name, phone, email, address) 
                VALUES (?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $name,
                $data['phone'] ?? null,
                $data['email'] ?? null,
                $data['address'] ?? null
            ]);
            
            if ($result) {
                $customerId = $this->conn->lastInsertId();
                return ['success' => true, 'id' => $customerId, 'formatted_name' => $name];
            }
            
            return ['success' => false, 'message' => 'Failed to create customer'];
            
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function update($id, $data) {
        try {
            // Automatically append 'C' to customer name
            $name = trim($data['name']);
            if (!str_ends_with($name, 'C')) {
                $name .= 'C';
            }
            
            $stmt = $this->conn->prepare("
                UPDATE customers SET 
                    name = ?, phone = ?, email = ?, address = ? 
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $name,
                $data['phone'] ?? null,
                $data['email'] ?? null,
                $data['address'] ?? null,
                $id
            ]);
            
            return ['success' => $result, 'message' => $result ? 'Customer updated successfully' : 'Failed to update customer', 'formatted_name' => $name];
            
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Format phone number for WhatsApp (Pakistani format)
     * Removes leading 0 and adds 92 prefix
     */
    public function formatPhoneForWhatsApp($phone) {
        if (empty($phone)) {
            return '';
        }
        
        // Remove all non-digit characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // If it starts with 0, remove it and add 92
        if (strlen($phone) === 11 && str_starts_with($phone, '0')) {
            return '92' . substr($phone, 1);
        }
        
        // If it's already 10 digits (without 0), add 92
        if (strlen($phone) === 10) {
            return '92' . $phone;
        }
        
        // If it already starts with 92, return as is
        if (str_starts_with($phone, '92')) {
            return $phone;
        }
        
        // Default case: return as is
        return $phone;
    }
    
    /**
     * Generate vCard for customer
     */
    public function generateVCard($customerData) {
        $name = $customerData['name'] ?? '';
        $phone = $customerData['phone'] ?? '';
        $email = $customerData['email'] ?? '';
        $address = $customerData['address'] ?? '';
        
        // Split name into first and last name (better approach for 'C' suffix)
        $firstName = $name;
        $lastName = '';
        
        // Handle names with 'C' suffix - separate the 'C' as last name
        if (str_ends_with($name, 'C') && strlen($name) > 1) {
            $firstName = substr($name, 0, -1);
            $lastName = 'C';
        } elseif (strpos($name, ' ') !== false) {
            // For names with spaces, split normally
            $nameParts = explode(' ', $name, 2);
            $firstName = $nameParts[0] ?? '';
            $lastName = $nameParts[1] ?? '';
        }
        
        // Generate unique identifier for this contact
        $uid = uniqid('customer_', true) . '@manzarpos.com';
        
        $vcard = "BEGIN:VCARD\r\n";
        $vcard .= "VERSION:3.0\r\n";
        $vcard .= "FN:" . $this->escapeVCard($name) . "\r\n";
        $vcard .= "N:" . $this->escapeVCard($lastName) . ";" . $this->escapeVCard($firstName) . ";;;\r\n";
        $vcard .= "UID:" . $uid . "\r\n";
        
        if (!empty($phone)) {
            // Add multiple phone types for better compatibility
            $vcard .= "TEL;TYPE=CELL,MAIN:" . $this->escapeVCard($phone) . "\r\n";
            $vcard .= "TEL;TYPE=VOICE:" . $this->escapeVCard($phone) . "\r\n";
        }
        
        if (!empty($email)) {
            $vcard .= "EMAIL;TYPE=INTERNET,HOME:" . $this->escapeVCard($email) . "\r\n";
        }
        
        if (!empty($address)) {
            // Better address formatting
            $vcard .= "ADR;TYPE=HOME:;;" . $this->escapeVCard($address) . ";;;;\r\n";
        }
        
        // Add organization and title for better recognition
        $vcard .= "ORG:MANZAR COMPUTER\r\n";
        $vcard .= "TITLE:Customer\r\n";
        
        // Add URL for business reference
        $vcard .= "URL:https://manzarpos.com\r\n";
        
        // Add note with timestamp for better tracking
        $vcard .= "NOTE:Customer from MANZAR COMPUTER POS System - Added on " . date('Y-m-d H:i:s') . "\r\n";
        
        // Add creation and modification timestamps
        $vcard .= "REV:" . date('YmdHis') . "Z\r\n";
        
        $vcard .= "END:VCARD\r\n";
        
        return $vcard;
    }
    
    /**
     * Escape special characters for vCard format
     */
    private function escapeVCard($value) {
        $value = str_replace('\\', '\\\\', $value);
        $value = str_replace(',', '\\,', $value);
        $value = str_replace(';', '\\;', $value);
        $value = str_replace(':', '\\:', $value);
        $value = str_replace("\n", '\\n', $value);
        $value = str_replace("\r", '', $value);
        return $value;
    }
    
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM invoices WHERE customer_id = ?");
            $stmt->execute([$id]);
            $invoiceCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            if ($invoiceCount > 0) {
                return ['success' => false, 'message' => 'Cannot delete customer with existing invoices'];
            }
            
            $stmt = $this->conn->prepare("DELETE FROM customers WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            return ['success' => $result, 'message' => $result ? 'Customer deleted successfully' : 'Failed to delete customer'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function search($query) {
        $stmt = $this->conn->prepare("
            SELECT * FROM customers 
            WHERE name LIKE ? OR phone LIKE ? OR email LIKE ? 
            ORDER BY name ASC 
            LIMIT 20
        ");
        $stmt->execute(["%$query%", "%$query%", "%$query%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getStats() {
        $stats = [];
        
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM customers");
        $stmt->execute();
        $stats['total_customers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as total FROM customers 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $stmt->execute();
        $stats['new_customers_30_days'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $this->conn->prepare("
            SELECT c.*, COUNT(i.id) as invoice_count, SUM(i.total) as total_spent 
            FROM customers c 
            LEFT JOIN invoices i ON c.id = i.customer_id 
            GROUP BY c.id 
            ORDER BY total_spent DESC 
            LIMIT 5
        ");
        $stmt->execute();
        $stats['top_customers'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
    }
    
    public function getCustomerPurchases($customerId) {
        $stmt = $this->conn->prepare("
            SELECT i.*, COUNT(ii.id) as item_count 
            FROM invoices i 
            LEFT JOIN invoice_items ii ON i.id = ii.invoice_id 
            WHERE i.customer_id = ? 
            GROUP BY i.id 
            ORDER BY i.created_at DESC
        ");
        $stmt->execute([$customerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getTotalSpent($customerId) {
        $stmt = $this->conn->prepare("
            SELECT COALESCE(SUM(total), 0) as total_spent 
            FROM invoices 
            WHERE customer_id = ?
        ");
        $stmt->execute([$customerId]);
        return $stmt->fetch(PDO::FETCH_ASSOC)['total_spent'];
    }
    
    public function updateBalance($customerId, $amount, $type, $description = '', $invoiceId = null) {
        try {
            $this->conn->beginTransaction();
            
            // Get current balance
            $stmt = $this->conn->prepare("SELECT balance FROM customers WHERE id = ?");
            $stmt->execute([$customerId]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$customer) {
                throw new Exception('Customer not found');
            }
            
            $balanceBefore = $customer['balance'];
            $balanceAfter = $balanceBefore;
            
            if ($type === 'sale') {
                $balanceAfter += $amount; // Add to debt
            } elseif ($type === 'payment') {
                $balanceAfter -= $amount; // Reduce debt
            } elseif ($type === 'adjustment') {
                $balanceAfter = $amount; // Set new balance
            }
            
            // Update customer balance
            $stmt = $this->conn->prepare("UPDATE customers SET balance = ? WHERE id = ?");
            $stmt->execute([$balanceAfter, $customerId]);
            
            // Log balance transaction
            $stmt = $this->conn->prepare("
                INSERT INTO customer_balance_transactions 
                (customer_id, invoice_id, type, amount, balance_before, balance_after, description) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$customerId, $invoiceId, $type, $amount, $balanceBefore, $balanceAfter, $description]);
            
            $this->conn->commit();
            
            return [
                'success' => true,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'transaction_amount' => $amount
            ];
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    public function getBalanceHistory($customerId, $limit = 50) {
        $stmt = $this->conn->prepare("
            SELECT * FROM customer_balance_transactions 
            WHERE customer_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$customerId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCustomersWithBalance($search = '', $onlyDebtors = false) {
        $whereClause = "WHERE 1=1";
        $params = [];
        
        if (!empty($search)) {
            $whereClause .= " AND (c.name LIKE ? OR c.phone LIKE ?)";
            $params = array_merge($params, ["%$search%", "%$search%"]);
        }
        
        if ($onlyDebtors) {
            $whereClause .= " AND c.balance > 0";
        }
        
        $query = "
            SELECT c.*, 
                   (SELECT COUNT(*) FROM invoices WHERE customer_id = c.id) as total_orders,
                   (SELECT COALESCE(SUM(total), 0) FROM invoices WHERE customer_id = c.id) as total_spent
            FROM customers c 
            $whereClause 
            ORDER BY c.balance DESC, c.name ASC
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
