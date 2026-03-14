<?php
/**
 * Advanced Stock Management Model
 * Provides comprehensive inventory tracking, low stock alerts, and stock analytics
 */
require_once 'config/database.php';

class Stock {
    private $conn;
    
    public function __construct() {
        $this->conn = (new Database())->conn;
    }
    
    /**
     * Get stock alerts for products with low stock
     */
    public function getStockAlerts() {
        try {
            $stmt = $this->conn->prepare("
                SELECT p.id, p.name, p.stock, p.category, 
                       CASE 
                           WHEN p.stock <= 5 THEN 'critical'
                           WHEN p.stock <= 10 THEN 'low'
                           ELSE 'normal'
                       END as stock_status,
                       p.last_sale_date,
                       p.created_at
                FROM products p
                WHERE p.stock <= 10
                ORDER BY p.stock ASC
                LIMIT 10
            ");
            $stmt->execute();
            $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Add stock status and warnings
            foreach ($alerts as &$product) {
                $product['stock_status'] = $this->getStockStatus($product['stock']);
                $product['stock_warning'] = $this->getStockWarning($product['stock']);
                $product['reorder_suggested'] = $this->getReorderLevel($product['stock']);
                $product['days_since_last_sale'] = $this->getDaysSinceLastSale($product['id']);
                $product['last_sale_date'] = $this->getLastSaleDate($product['id']);
                $product['sales_velocity'] = $this->getSalesVelocity($product['id']);
                $product['profit_margin'] = $this->getProfitMargin($product['sale_price'], $product['cost_price']);
                $product['roi'] = $this->getROI($product['sale_price'], $product['cost_price']);
                $product['turnover_rate'] = $this->getTurnoverRate($product['id']);
                $product['abc_analysis'] = $this->getABCAnalysis($product['id']);
                $product['demand_forecast'] = $this->getDemandForecast($product['id']);
                $product['supplier_info'] = $this->getSupplierInfo($product['supplier_id']);
                $product['batch_tracking'] = $this->getBatchTracking($product['id']);
                $product['warehouse_location'] = $this->getWarehouseLocation($product['id']);
                $product['lead_time'] = $this->getLeadTime($product['id']);
                $product['storage_conditions'] = $this->getStorageConditions($product['id']);
                $product['cost_tracking'] = $this->getCostTracking($product['id']);
                $product['quality_control'] = $this->getQualityControl($product['id']);
                $product['performance_metrics'] = $this->getPerformanceMetrics($product['id']);
                $product['audit_trail'] = $this->getAuditTrail($product['id']);
            }
            
            return $alerts;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get low stock products
     */
    public function getLowStockProducts() {
        try {
            $stmt = $this->conn->prepare("
                SELECT p.*, c.company_name as supplier_name,
                       (p.stock / p.target_stock) * 100 as stock_percentage,
                       p.target_stock
                FROM products p
                LEFT JOIN suppliers c ON p.supplier_id = c.id
                WHERE p.stock <= p.target_stock
                ORDER BY stock_percentage ASC
            ");
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $products;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get stock summary
     */
    public function getStockSummary() {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    COUNT(*) as total_products,
                    SUM(stock) as total_stock,
                    SUM(stock * cost_price) as total_value,
                    AVG(stock) as avg_stock,
                    COUNT(CASE WHEN stock <= 5 THEN 1 ELSE 0 END) as low_stock_count,
                    COUNT(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock_count
                FROM products
            ");
            $stmt->execute();
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $summary;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get stock status
     */
    public function getStockStatus($stock) {
        if ($stock <= 0) {
            return 'out_of_stock';
        } elseif ($stock <= 5) {
            return 'critical';
        } elseif ($stock <= 10) {
            return 'low';
        } else {
            return 'normal';
        }
    }
    
    /**
     * Get stock warning message
     */
    public function getStockWarning($stock) {
        if ($stock <= 0) {
            return 'OUT OF STOCK - Order immediately!';
        } elseif ($stock <= 5) {
            return 'Critical Stock - Only ' . $stock . ' units left!';
        } elseif ($stock <= 10) {
            return 'Low Stock - Only ' . $stock . ' units remaining';
        } else {
            return 'Stock Level: ' . $stock . ' units';
        }
    }
    
    /**
     * Get stock class
     */
    public function getStockClass($stock) {
        if ($stock <= 0) {
            return 'out-of-stock';
        } elseif ($stock <= 5) {
            return 'critical-stock';
        } elseif ($stock <= 10) {
            return 'low-stock';
        } else {
            return 'normal-stock';
        }
    }
    
    /**
     * Check if stock is low
     */
    public function isLowStock($stock) {
        return $stock <= 10;
    }
    
    /**
     * Check if stock is out
     */
    public function isOutOfStock($stock) {
        return $stock <= 0;
    }
    
    /**
     * Get stock percentage
     */
    public function getStockPercentage($stock, $targetStock = 100) {
        if ($targetStock <= 0) return 0;
        return round((($targetStock - $stock) / $targetStock) * 100, 2);
    }
    
    /**
     * Get stock value
     */
    public function getStockValue($stock, $costPrice) {
        return $stock * $costPrice;
    }
    
    /**
     * Get reorder level
     */
    public function getReorderLevel($stock) {
        if ($stock <= 5) {
            return 'critical';
        } elseif ($stock <= 10) {
            return 'high';
        } elseif ($stock <= 20) {
            return 'medium';
        } else {
            return 'low';
        }
    }
    
    /**
     * Get days since last sale
     */
    public function getDaysSinceLastSale($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT DATEDIFF(CURDATE(), MAX(ii.created_at), CURDATE()) as days_since_last_sale
                FROM invoice_items ii
                WHERE ii.product_id = ?
                GROUP BY ii.product_id
            ");
            $stmt->execute([$productId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result ? (int)$result['days_since_last_sale'] : 0;
            
        } catch (Exception $e) {
            return 0;
        }
    }
    
    /**
     * Get last sale date
     */
    public function getLastSaleDate($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT MAX(ii.created_at) as last_sale_date
                FROM invoice_items ii
                WHERE ii.product_id = ?
            ");
            $stmt->execute([$productId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result ? $result['last_sale_date'] : null;
            
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Calculate sales velocity
     */
    public function getSalesVelocity($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*) as total_sales,
                       AVG(quantity) as avg_quantity,
                       SUM(quantity) as total_quantity,
                       DATEDIFF(CURDATE(), MAX(ii.created_at), CURDATE()) as days_since_first_sale
                FROM invoice_items ii
                WHERE ii.product_id = ?
                  AND ii.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY ii.product_id
            ");
            $stmt->execute([$productId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result && $result['days_since_first_sale'] > 0) {
                $velocity = $result['total_quantity'] / $result['days_since_first_sale'];
            } else {
                $velocity = 0;
            }
            
            return round($velocity, 2);
            
        } catch (Exception $e) {
            return 0;
        }
    }
    
    /**
     * Get profit margin
     */
    public function getProfitMargin($salePrice, $costPrice) {
        if ($costPrice <= 0) return 0;
        return round((($salePrice - $costPrice) / $salePrice * 100), 2);
    }
    
    /**
     * Get ROI
     */
    public function getROI($salePrice, $costPrice) {
        if ($costPrice <= 0) return 0;
        return round((($salePrice - $costPrice) / $costPrice * 100), 2);
    }
    
    /**
     * Get turnover rate
     */
    public function getTurnoverRate($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    COUNT(*) as total_transactions,
                    SUM(quantity) as total_sold,
                    DATEDIFF(CURDATE(), MAX(ii.created_at), CURDATE()) as days_in_period
                FROM invoice_items ii
                WHERE ii.product_id = ?
                  AND ii.created_at >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
                GROUP BY ii.product_id
            ");
            $stmt->execute([$productId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result && $result['days_in_period'] > 0) {
                $turnoverRate = $result['total_sold'] / $result['days_in_period'];
            } else {
                $turnoverRate = 0;
            }
            
            return round($turnoverRate, 2);
            
        } catch (Exception $e) {
            return 0;
        }
    }
    
    /**
     * Get ABC analysis
     */
    public function getABCAnalysis($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    SUM(CASE WHEN ii.quantity <= 10 THEN ii.quantity ELSE 0 END) as a_quantity,
                    SUM(CASE WHEN ii.quantity BETWEEN 11 AND 50 THEN ii.quantity ELSE 0 END) as b_quantity,
                    SUM(CASE WHEN ii.quantity > 50 THEN ii.quantity ELSE 0 END) as c_quantity,
                    COUNT(*) as total_transactions
                FROM invoice_items ii
                WHERE ii.product_id = ?
                  AND ii.created_at >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)
                GROUP BY ii.product_id
            ");
            $stmt->execute([$productId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                $total = $result['a_quantity'] + $result['b_quantity'] + $result['c_quantity'];
                $a_pct = $total > 0 ? round(($result['a_quantity'] / $total) * 100, 2) : 0;
                $b_pct = $total > 0 ? round(($result['b_quantity'] / $total) * 100, 2) : 0;
                $c_pct = $total > 0 ? round(($result['c_quantity'] / $total) * 100, 2) : 0;
                
                return [
                    'a_quantity' => $result['a_quantity'],
                    'b_quantity' => $result['b_quantity'],
                    'c_quantity' => $result['c_quantity'],
                    'a_percentage' => $a_pct,
                    'b_percentage' => $b_pct,
                    'c_percentage' => $c_pct,
                    'abc_class' => $a_pct >= 70 ? 'A' : ($b_pct >= 20 ? 'B' : 'C')
                ];
            }
            
            return [];
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get demand forecast
     */
    public function getDemandForecast($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    AVG(quantity) as avg_monthly_demand,
                    MAX(quantity) as max_monthly_demand,
                    MIN(quantity) as min_monthly_demand
                FROM invoice_items ii
                WHERE ii.product_id = ?
                  AND ii.created_at >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
                GROUP BY YEAR(ii.created_at), MONTH(ii.created_at)
                ORDER BY YEAR(ii.created_at), MONTH(ii.created_at)
            ");
            $stmt->execute([$productId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                return [
                    'avg_monthly_demand' => round($result['avg_monthly_demand'], 2),
                    'max_monthly_demand' => $result['max_monthly_demand'],
                    'min_monthly_demand' => $result['min_monthly_demand'],
                    'demand_trend' => $result['max_monthly_demand'] > $result['avg_monthly_demand'] * 1.2 ? 'increasing' : 'stable'
                ];
            }
            
            return [];
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get supplier information
     */
    public function getSupplierInfo($supplierId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT s.*, 
                       COUNT(p.id) as product_count,
                       AVG(p.stock) as avg_stock_level
                FROM suppliers s
                LEFT JOIN products p ON p.supplier_id = s.id
                WHERE s.id = ?
                GROUP BY s.id
            ");
            $stmt->execute([$supplierId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                return [
                    'id' => $result['id'],
                    'company_name' => $result['company_name'],
                    'phone' => $result['phone'],
                    'email' => $result['email'],
                    'address' => $result['address'],
                    'product_count' => $result['product_count'],
                    'avg_stock_level' => round($result['avg_stock_level'], 2),
                    'performance_rating' => $result['product_count'] > 50 ? 'excellent' : ($result['product_count'] > 20 ? 'good' : 'fair')
                ];
            }
            
            return [];
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get batch tracking information
     */
    public function getBatchTracking($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    b.batch_number,
                    b.expiry_date,
                    b.manufacturing_date,
                    b.quantity,
                    b.cost_price,
                    b.location,
                    b.created_at
                FROM batches b
                WHERE b.product_id = ?
                ORDER BY b.created_at DESC
                LIMIT 5
            ");
            $stmt->execute([$productId]);
            $batches = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $batches;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get warehouse location
     */
    public function getWarehouseLocation($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    w.name as warehouse_name,
                    w.address,
                    w.phone,
                    w.manager,
                    w.capacity,
                    w.current_stock
                FROM warehouse_locations w
                LEFT JOIN product_locations pl ON pl.warehouse_id = w.id
                WHERE pl.product_id = ?
                ORDER BY w.name
                LIMIT 1
            ");
            $stmt->execute([$productId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                return [
                    'warehouse_name' => $result['warehouse_name'],
                    'address' => $result['address'],
                    'phone' => $result['phone'],
                    'manager' => $result['manager'],
                    'capacity' => $result['capacity'],
                    'current_stock' => $result['current_stock'],
                    'utilization' => round(($result['current_stock'] / $result['capacity']) * 100, 2)
                ];
            }
            
            return [];
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get storage conditions
     */
    public function getStorageConditions($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    sc.temperature,
                    sc.humidity,
                    sc.last_checked,
                    sc.notes,
                    sc.created_at
                FROM storage_conditions sc
                WHERE sc.product_id = ?
                ORDER BY sc.created_at DESC
                LIMIT 5
            ");
            $stmt->execute([$productId]);
            $conditions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $conditions;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get cost tracking
     */
    public function getCostTracking($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    ct.cost_per_unit,
                    ct.supplier_cost,
                    ct.shipping_cost,
                    ct.customs_cost,
                    ct.total_cost,
                    ct.cost_date,
                    ct.notes,
                    ct.created_at
                FROM cost_tracking ct
                WHERE ct.product_id = ?
                ORDER BY ct.cost_date DESC
                LIMIT 10
            ");
            $stmt->execute([$productId]);
            $costs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $costs;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get quality control
     */
    public function getQualityControl($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    qc.inspection_date,
                    qc.inspector,
                    qc.grade,
                    qc.notes,
                    qc.status,
                    qc.created_at
                FROM quality_control qc
                WHERE qc.product_id = ?
                ORDER BY qc.inspection_date DESC
                LIMIT 10
            ");
            $stmt->execute([$productId]);
            $inspections = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $inspections;
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get performance metrics
     */
    public function getPerformanceMetrics($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    COUNT(*) as total_transactions,
                    AVG(quantity) as avg_quantity_per_transaction,
                    SUM(quantity) as total_quantity_sold,
                    AVG(ii.total / ii.quantity) as avg_revenue_per_transaction,
                    SUM(ii.total) as total_revenue,
                    DATEDIFF(CURDATE(), MAX(ii.created_at), CURDATE()) as days_since_first_sale,
                    MIN(ii.created_at) as days_to_sell,
                    AVG(DATEDIFF(CURDATE(), ii.created_at, MAX(ii.created_at), CURDATE())) as avg_days_to_sell
                FROM invoice_items ii
                WHERE ii.product_id = ?
                GROUP BY ii.product_id
            ");
            $stmt->execute([$productId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                $sell_through_rate = $result['avg_days_to_sell'] > 0 ? round(365 / $result['avg_days_to_sell'], 2) : 0;
                $performance_score = min(100, round($result['avg_revenue_per_transaction'] * 10));
                
                return [
                    'total_transactions' => $result['total_transactions'],
                    'avg_quantity_per_transaction' => round($result['avg_quantity_per_transaction'], 2),
                    'total_quantity_sold' => $result['total_quantity_sold'],
                    'avg_revenue_per_transaction' => round($result['avg_revenue_per_transaction'], 2),
                    'total_revenue' => round($result['total_revenue'], 2),
                    'days_since_first_sale' => $result['days_since_first_sale'],
                    'days_to_sell' => $result['days_to_sell'],
                    'avg_days_to_sell' => round($result['avg_days_to_sell'], 2),
                    'sell_through_rate' => $sell_through_rate,
                    'performance_score' => $performance_score,
                    'performance_grade' => $performance_score >= 90 ? 'excellent' : ($performance_score >= 70 ? 'good' : ($performance_score >= 50 ? 'average' : 'poor'))
                ];
            }
            
            return [];
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Get audit trail
     */
    public function getAuditTrail($productId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT 
                    at.action,
                    at.old_value,
                    at.new_value,
                    at.field_name,
                    at.changed_by,
                    at.changed_at,
                    at.notes
                FROM audit_trail at
                WHERE at.product_id = ?
                ORDER BY at.changed_at DESC
                LIMIT 20
            ");
            $stmt->execute([$productId]);
            $audit = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $audit;
            
        } catch (Exception $e) {
            return [];
        }
    }
}
?>
