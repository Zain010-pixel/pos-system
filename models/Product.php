<?php
require_once 'config/database.php';

class Product {
    private $conn;
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    public function getAll($page = 1, $limit = 10, $search = '', $sort = 'latest', $category = '', $stock_status = '', $price_range = '') {
        $offset = ($page - 1) * $limit;
        
        $whereClause = '';
        $params = [];
        
        // Build WHERE conditions
        $conditions = [];
        
        if (!empty($search)) {
            $conditions[] = "(p.name LIKE ? OR p.product_code LIKE ? OR p.category LIKE ? OR s.company_name LIKE ?)";
            $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%"]);
        }
        
        if (!empty($category)) {
            $conditions[] = "p.category = ?";
            $params[] = $category;
        }
        
        if (!empty($stock_status)) {
            switch ($stock_status) {
                case 'in_stock':
                    $conditions[] = "p.stock > p.low_stock_threshold";
                    break;
                case 'low_stock':
                    $conditions[] = "p.stock <= p.low_stock_threshold AND p.stock > 0";
                    break;
                case 'out_of_stock':
                    $conditions[] = "p.stock = 0";
                    break;
            }
        }
        
        if (!empty($price_range)) {
            switch ($price_range) {
                case '0_50':
                    $conditions[] = "p.sale_price BETWEEN 0 AND 50";
                    break;
                case '50_100':
                    $conditions[] = "p.sale_price BETWEEN 50 AND 100";
                    break;
                case '100_500':
                    $conditions[] = "p.sale_price BETWEEN 100 AND 500";
                    break;
                case '500_plus':
                    $conditions[] = "p.sale_price > 500";
                    break;
            }
        }
        
        if (!empty($conditions)) {
            $whereClause = "WHERE " . implode(" AND ", $conditions);
        }
        
        // Determine sort order
        switch ($sort) {
            case 'oldest':
                $sortOrder = 'ORDER BY p.created_at ASC';
                break;
            case 'name_asc':
                $sortOrder = 'ORDER BY p.name ASC';
                break;
            case 'name_desc':
                $sortOrder = 'ORDER BY p.name DESC';
                break;
            case 'price_low':
                $sortOrder = 'ORDER BY p.sale_price ASC';
                break;
            case 'price_high':
                $sortOrder = 'ORDER BY p.sale_price DESC';
                break;
            case 'stock_high':
                $sortOrder = 'ORDER BY p.stock DESC';
                break;
            case 'stock_low':
                $sortOrder = 'ORDER BY p.stock ASC';
                break;
            case 'latest':
            default:
                $sortOrder = 'ORDER BY p.created_at DESC';
                break;
        }
        
        $query = "
            SELECT p.*, s.company_name as supplier_name 
            FROM products p 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            $whereClause 
            $sortOrder 
            LIMIT $limit OFFSET $offset
        ";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Count query
        $countQuery = "
            SELECT COUNT(*) as total 
            FROM products p 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            $whereClause
        ";
        
        $countStmt = $this->conn->prepare($countQuery);
        $countStmt->execute($params);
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
        try {
            $stmt = $this->conn->prepare("
                SELECT p.*, s.company_name as supplier_name 
                FROM products p 
                LEFT JOIN suppliers s ON p.supplier_id = s.id 
                WHERE p.id = ?
            ");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result : false;
        } catch (PDOException $e) {
            error_log("Error in getById: " . $e->getMessage());
            return false;
        }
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
    
    public function getByBarcode($barcode) {
        $stmt = $this->conn->prepare("
            SELECT p.*, s.company_name as supplier_name 
            FROM products p 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            WHERE p.product_code = ? OR p.barcode = ?
        ");
        $stmt->execute([$barcode, $barcode]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function create($data) {
        try {
            $db = new Database();
            $maxRetries = 3;
            $retry = 0;
            
            while ($retry < $maxRetries) {
                // Start transaction
                $this->conn->beginTransaction();
                
                try {
                    // If barcode is provided, use it as product_code; otherwise generate product_code
                    if (!empty($data['barcode'])) {
                        $productCode = $data['barcode']; // Use entered barcode as product_code
                    } else {
                        $productCode = $db->generateProductCode(); // Generate only if no barcode
                    }
                    
                    $stmt = $this->conn->prepare("
                        INSERT INTO products (
                            product_code, barcode, name, category, cost_price, sale_price, 
                            stock, low_stock_threshold, supplier_id, image
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $result = $stmt->execute([
                        $productCode,
                        $data['barcode'] ?? $productCode, // If barcode provided, use it; otherwise use product_code
                        $data['name'],
                        $data['category'],
                        $data['cost_price'],
                        $data['sale_price'],
                        $data['stock'] ?? 0,
                        $data['low_stock_threshold'] ?? 5,
                        $data['supplier_id'] ?? null,
                        $data['image'] ?? null
                    ]);
                    
                    if ($result) {
                        $productId = $this->conn->lastInsertId();
                        
                        if (isset($data['stock']) && $data['stock'] > 0) {
                            $this->addStockLog($productId, 'restock', $data['stock']);
                        }
                        
                        // Commit transaction
                        $this->conn->commit();
                        return ['success' => true, 'id' => $productId, 'product_code' => $productCode, 'barcode' => $data['barcode'] ?? $productCode];
                    }
                    
                    // Rollback and retry
                    $this->conn->rollBack();
                    $retry++;
                    
                } catch (PDOException $e) {
                    // Rollback on error
                    $this->conn->rollBack();
                    
                    // Check for duplicate product_code error and retry
                    if ($e->getCode() == 23000 && strpos($e->getMessage(), 'product_code') !== false) {
                        // If we were using a barcode as product_code, don't retry - show error
                        if (!empty($data['barcode'])) {
                            return ['success' => false, 'message' => 'Barcode already exists. Please use a different barcode.'];
                        } else {
                            $retry++;
                            continue; // Retry with new auto-generated code
                        }
                    }
                    
                    // Check for duplicate barcode error
                    if ($e->getCode() == 23000 && strpos($e->getMessage(), 'barcode') !== false) {
                        return ['success' => false, 'message' => 'Barcode already exists. Please use a different barcode.'];
                    }
                    
                    // Other errors - don't retry
                    return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
                }
            }
            
            return ['success' => false, 'message' => 'Failed to generate unique product code after multiple attempts'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'System error: ' . $e->getMessage()];
        }
    }
    
    public function update($id, $data) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE products SET 
                    barcode = ?, name = ?, category = ?, cost_price = ?, sale_price = ?, 
                    stock = ?, low_stock_threshold = ?, supplier_id = ?, image = ?
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $data['barcode'] ?? null,
                $data['name'],
                $data['category'],
                $data['cost_price'],
                $data['sale_price'],
                $data['stock'],
                $data['low_stock_threshold'],
                $data['supplier_id'] ?? null,
                $data['image'] ?? null,
                $id
            ]);
            
            return ['success' => $result, 'message' => $result ? 'Product updated successfully' : 'Failed to update product'];
            
        } catch (PDOException $e) {
            // Check for duplicate barcode error
            if ($e->getCode() == 23000 && strpos($e->getMessage(), 'barcode') !== false) {
                return ['success' => false, 'message' => 'Barcode already exists. Please use a different barcode.'];
            }
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM products WHERE id = ?");
            $result = $stmt->execute([$id]);
            
            return ['success' => $result, 'message' => $result ? 'Product deleted successfully' : 'Failed to delete product'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    public function updateStock($id, $quantity, $type) {
        try {
            $this->conn->beginTransaction();
            
            $product = $this->getById($id);
            if (!$product) {
                throw new Exception('Product not found');
            }
            
            if ($type === 'sale') {
                $newStock = $product['stock'] - $quantity;
                if ($newStock < 0) {
                    throw new Exception('Insufficient stock');
                }
            } else {
                $newStock = $product['stock'] + $quantity;
            }
            
            $stmt = $this->conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $stmt->execute([$newStock, $id]);
            
            $this->addStockLog($id, $type, $quantity);
            
            $this->conn->commit();
            
            return ['success' => true, 'new_stock' => $newStock];
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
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
    
    public function search($query) {
        $stmt = $this->conn->prepare("
            SELECT p.*, s.company_name as supplier_name 
            FROM products p 
            LEFT JOIN suppliers s ON p.supplier_id = s.id 
            WHERE (p.name LIKE ? OR p.product_code LIKE ?) AND p.stock > 0 
            ORDER BY p.name ASC 
            LIMIT 20
        ");
        $stmt->execute(["%$query%", "%$query%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getCategories() {
        $stmt = $this->conn->prepare("SELECT DISTINCT category FROM products WHERE category IS NOT NULL ORDER BY category");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    public function getStats() {
        $stats = [];
        
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM products");
        $stmt->execute();
        $stats['total_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM products WHERE stock <= low_stock_threshold");
        $stmt->execute();
        $stats['low_stock_count'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $this->conn->prepare("SELECT SUM(stock) as total FROM products");
        $stmt->execute();
        $stats['total_stock'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        $stmt = $this->conn->prepare("SELECT SUM(stock * sale_price) as total_value FROM products");
        $stmt->execute();
        $stats['total_stock_value'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_value'] ?? 0;
        
        $stmt = $this->conn->prepare("SELECT SUM(cost_price * stock) as total_cost FROM products");
        $stmt->execute();
        $stats['total_stock_cost'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_cost'] ?? 0;
        
        $stats['potential_profit'] = $stats['total_stock_value'] - $stats['total_stock_cost'];
        
        return $stats;
    }
    
    private function addStockLog($productId, $type, $quantity) {
        $stmt = $this->conn->prepare("
            INSERT INTO stock_logs (product_id, type, quantity) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$productId, $type, $quantity]);
    }
    
    public function getStockLogs($productId, $limit = 50) {
        $query = "
            SELECT sl.*, p.name as product_name, p.product_code 
            FROM stock_logs sl 
            JOIN products p ON sl.product_id = p.id 
            WHERE sl.product_id = ? 
            ORDER BY sl.created_at DESC
        ";
        
        if ($limit > 0) {
            $query .= " LIMIT " . intval($limit);
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$productId]);
        } else {
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$productId]);
        }
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function addCategory($name) {
        $query = "INSERT INTO categories (name) VALUES (?)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$name]);
    }
    
    public function updateCategory($id, $name) {
        $query = "UPDATE categories SET name = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$name, $id]);
    }
    
    public function deleteCategory($id) {
        $query = "DELETE FROM categories WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$id]);
    }
    
    private function exportToCSV($products, $filename) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // CSV headers
        fputcsv($output, ['Name', 'Code', 'Category', 'Cost Price', 'Sale Price', 'Stock', 'Supplier', 'Description']);
        
        // CSV data
        foreach ($products as $product) {
            fputcsv($output, [
                $product['name'] ?? '',
                $product['product_code'] ?? '',
                $product['category'] ?? '',
                $product['cost_price'] ?? 0,
                $product['sale_price'] ?? 0,
                $product['stock'] ?? 0,
                $product['supplier_name'] ?? '',
                $product['description'] ?? ''
            ]);
        }
        
        fclose($output);
        exit;
    }
}
?>
