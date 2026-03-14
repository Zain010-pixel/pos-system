<?php
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$auth = new Auth();
$auth->requireLogin();

// Get database connection from auth
$db = new Database();
$conn = $db->getConnection();

require_once 'models/Product.php';
require_once 'models/Invoice.php';
require_once 'models/Customer.php';
require_once 'models/Loyalty.php';

$product = new Product();
$invoice = new Invoice();
$customer = new Customer();
$loyalty = new Loyalty();

// Handle AJAX requests
if (isset($_GET['action']) && $_GET['action'] === 'get_stats') {
    jsonResponse([
        'success' => true,
        'stats' => [
            'today' => $invoice->getStats('today'),
            'month' => $invoice->getStats('month'),
            'product_stats' => $product->getStats(),
            'customer_stats' => $customer->getStats(),
            'low_stock_products' => $product->getLowStockProducts(),
            'top_products' => $invoice->getTopSellingProducts(5),
            'daily_sales' => $invoice->getDailySales(7),
            'loyalty_stats' => $loyalty->getStats()
        ]
    ]);
    exit;
}

// Handle AJAX request for daily sales with custom days
if (isset($_GET['action']) && $_GET['action'] === 'get_daily_sales') {
    $days = intval($_GET['days'] ?? 7);
    $dailySales = $invoice->getDailySales($days);
    jsonResponse([
        'success' => true,
        'dailySales' => $dailySales
    ]);
    exit;
}

// Handle AJAX request for top products with custom type
if (isset($_GET['action']) && $_GET['action'] === 'get_top_products') {
    $type = $_GET['type'] ?? 'sold';
    $limit = 5;
    
    // Get top products based on type
    $dateCondition = 's.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
    
    switch ($type) {
        case 'revenue':
            $stmt = $conn->prepare("
                SELECT 
                    p.id, p.name, p.product_code,
                    SUM(si.unit_price * si.quantity) as total_revenue,
                    SUM(si.quantity) as total_sold
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id
                JOIN products p ON si.product_id = p.id
                WHERE $dateCondition
                GROUP BY p.id, p.name, p.product_code
                ORDER BY total_revenue DESC
                LIMIT $limit
            ");
            break;
        case 'profit':
            $stmt = $conn->prepare("
                SELECT 
                    p.id, p.name, p.product_code,
                    SUM((si.unit_price - si.cost_price) * si.quantity) as total_profit,
                    SUM(si.quantity) as total_sold
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id
                JOIN products p ON si.product_id = p.id
                WHERE $dateCondition
                GROUP BY p.id, p.name, p.product_code
                ORDER BY total_profit DESC
                LIMIT $limit
            ");
            break;
        default: // 'sold'
            $stmt = $conn->prepare("
                SELECT 
                    p.id, p.name, p.product_code,
                    SUM(si.unit_price * si.quantity) as total_revenue,
                    SUM((si.unit_price - si.cost_price) * si.quantity) as total_profit,
                    SUM(si.quantity) as total_sold
                FROM sale_items si
                JOIN sales s ON si.sale_id = s.id
                JOIN products p ON si.product_id = p.id
                WHERE $dateCondition
                GROUP BY p.id, p.name, p.product_code
                ORDER BY total_sold DESC
                LIMIT $limit
            ");
    }
    
    $stmt->execute();
    $topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    jsonResponse([
        'success' => true,
        'topProducts' => $topProducts
    ]);
    exit;
}

// Get stats for initial page load
$todayStats = $invoice->getStats('today');
$monthStats = $invoice->getStats('month');
$productStats = $product->getStats();
$customerStats = $customer->getStats();
$lowStockProducts = $product->getLowStockProducts();
$topProducts = $invoice->getTopSellingProducts(5);
$dailySales = $invoice->getDailySales(7);
$loyalty_stats = $loyalty->getStats();

$title = 'Dashboard';
$pageTitle = 'Dashboard';
ob_start();
?>

<!-- Professional Dashboard Header -->
<div class="mb-8 bg-gradient-to-r from-slate-800 via-slate-700 to-slate-800 rounded-2xl p-8 text-white shadow-2xl border border-slate-600">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-4xl font-bold mb-3 flex items-center">
                <span class="bg-gradient-to-r from-blue-400 to-cyan-400 bg-clip-text text-transparent">Business Dashboard</span>
            </h1>
            <p class="text-slate-300 text-lg">Real-time insights and performance metrics</p>
        </div>
        <div class="text-right">
            <div class="text-sm text-slate-400 mb-2">System Status: <span class="text-green-400 font-semibold">● Online</span></div>
            <div class="text-sm text-slate-400">Last updated: <span id="lastUpdated" class="text-white font-medium"><?php echo date('Y-m-d H:i:s'); ?></span></div>
        </div>
    </div>
</div>

<!-- Primary Business Metrics - Top Priority -->
<div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-8">
    <!-- Today's Revenue - Most Important -->
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6 hover:shadow-2xl transition-all duration-300 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-emerald-400 to-emerald-600 opacity-5 rounded-full -mr-16 -mt-16"></div>
        <div class="flex items-start justify-between mb-4">
            <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-coins text-2xl text-white"></i>
            </div>
            <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-2 py-1 rounded-full">TODAY</span>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-2">Revenue</h3>
            <p class="text-3xl font-bold text-slate-900 mb-1"><?php echo formatCurrency($todayStats['total_sales']); ?></p>
            <div class="flex items-center text-sm">
                <i class="fas fa-arrow-trend-up text-emerald-500 mr-2"></i>
                <span class="text-slate-600">+<?php echo number_format($todayStats['sales_change_percent'] ?? 0, 1); ?>% vs yesterday</span>
            </div>
        </div>
    </div>
    
    <!-- Active Orders -->
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6 hover:shadow-2xl transition-all duration-300">
        <div class="flex items-start justify-between mb-4">
            <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-receipt text-2xl text-white"></i>
            </div>
            <span class="text-xs font-semibold text-blue-600 bg-blue-50 px-2 py-1 rounded-full">LIVE</span>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-2">Orders</h3>
            <p class="text-3xl font-bold text-slate-900 mb-1"><?php echo $todayStats['total_orders'] ?? 0; ?></p>
            <div class="flex items-center text-sm">
                <i class="fas fa-clock text-blue-500 mr-2"></i>
                <span class="text-slate-600"><?php echo $todayStats['pending_orders'] ?? 0; ?> pending</span>
            </div>
        </div>
    </div>
    
    <!-- Inventory Status -->
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6 hover:shadow-2xl transition-all duration-300">
        <div class="flex items-start justify-between mb-4">
            <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-boxes text-2xl text-white"></i>
            </div>
            <span class="text-xs font-semibold text-purple-600 bg-purple-50 px-2 py-1 rounded-full">STOCK</span>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-2">Products</h3>
            <p class="text-3xl font-bold text-slate-900 mb-1"><?php echo $productStats['total_products']; ?></p>
            <div class="flex items-center text-sm">
                <i class="fas fa-cube text-purple-500 mr-2"></i>
                <span class="text-slate-600"><?php echo $productStats['total_stock']; ?> units</span>
            </div>
        </div>
    </div>
    
    <!-- Critical Alerts -->
    <div class="bg-white rounded-2xl shadow-lg border <?php echo $productStats['low_stock_count'] > 0 ? 'border-red-200 bg-red-50' : 'border-green-200 bg-green-50'; ?> p-6 hover:shadow-2xl transition-all duration-300">
        <div class="flex items-start justify-between mb-4">
            <div class="w-14 h-14 <?php echo $productStats['low_stock_count'] > 0 ? 'bg-gradient-to-br from-red-500 to-red-600 animate-pulse' : 'bg-gradient-to-br from-green-500 to-green-600'; ?> rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-exclamation-triangle text-2xl text-white"></i>
            </div>
            <span class="text-xs font-semibold <?php echo $productStats['low_stock_count'] > 0 ? 'text-red-600 bg-red-100' : 'text-green-600 bg-green-100'; ?> px-2 py-1 rounded-full">
                <?php echo $productStats['low_stock_count'] > 0 ? 'ALERT' : 'OK'; ?>
            </span>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-2">Low Stock</h3>
            <p class="text-3xl font-bold <?php echo $productStats['low_stock_count'] > 0 ? 'text-red-600' : 'text-green-600'; ?> mb-1">
                <?php echo $productStats['low_stock_count']; ?>
            </p>
            <div class="flex items-center text-sm">
                <i class="fas fa-box-open <?php echo $productStats['low_stock_count'] > 0 ? 'text-red-500' : 'text-green-500'; ?> mr-2"></i>
                <span class="text-slate-600">items need restock</span>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Metrics Row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Customer Analytics -->
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6 hover:shadow-2xl transition-all duration-300">
        <div class="flex items-start justify-between mb-4">
            <div class="w-12 h-12 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-users text-xl text-white"></i>
            </div>
            <span class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-2 py-1 rounded-full">CRM</span>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-2">Customers</h3>
            <p class="text-2xl font-bold text-slate-900 mb-1"><?php echo $customerStats['total_customers']; ?></p>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-600">+<?php echo $customerStats['new_customers_this_month'] ?? 0; ?> this month</span>
                <span class="text-indigo-600 font-medium"><?php echo $customerStats['active_this_month'] ?? 0; ?> active</span>
            </div>
        </div>
    </div>
    
    <!-- Loyalty Program -->
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6 hover:shadow-2xl transition-all duration-300">
        <div class="flex items-start justify-between mb-4">
            <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-star text-xl text-white"></i>
            </div>
            <span class="text-xs font-semibold text-amber-600 bg-amber-50 px-2 py-1 rounded-full">REWARDS</span>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-2">Loyalty</h3>
            <p class="text-2xl font-bold text-slate-900 mb-1"><?php echo $loyalty_stats['total_members'] ?? 0; ?></p>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-600"><?php echo $loyalty_stats['active_points'] ?? 0; ?> points</span>
                <span class="text-amber-600 font-medium"><?php echo $loyalty_stats['total_points_redeemed'] ?? 0; ?> redeemed</span>
            </div>
        </div>
    </div>
    
    <!-- Monthly Performance -->
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6 hover:shadow-2xl transition-all duration-300">
        <div class="flex items-start justify-between mb-4">
            <div class="w-12 h-12 bg-gradient-to-br from-cyan-500 to-cyan-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-calendar-alt text-xl text-white"></i>
            </div>
            <span class="text-xs font-semibold text-cyan-600 bg-cyan-50 px-2 py-1 rounded-full">MONTH</span>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-slate-600 uppercase tracking-wide mb-2">Monthly Revenue</h3>
            <p class="text-2xl font-bold text-slate-900 mb-1"><?php echo formatCurrency($monthStats['total_sales']); ?></p>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-600"><?php echo $monthStats['total_orders'] ?? 0; ?> orders</span>
                <span class="text-cyan-600 font-medium">+<?php echo number_format($monthStats['sales_change_percent'] ?? 0, 1); ?>% growth</span>
            </div>
        </div>
    </div>
</div>

<!-- Analytics & Charts Section -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Sales Chart - Primary Focus -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-lg border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900 flex items-center">
                    <i class="fas fa-chart-line text-blue-600 mr-3"></i>
                    Sales Analytics
                </h2>
                <p class="text-sm text-slate-600 mt-1">Track your business performance over time</p>
            </div>
            <div class="flex flex-col items-end space-y-2">
                <div class="flex space-x-2">
                    <button onclick="changeSalesPeriod('7')" id="btn-7d" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-all duration-200 shadow-sm hover:shadow-md transform hover:scale-105">
                        <i class="fas fa-calendar-day mr-1"></i>7 Days
                    </button>
                    <button onclick="changeSalesPeriod('30')" id="btn-30d" class="px-4 py-2 bg-slate-600 text-white text-sm font-medium rounded-lg hover:bg-slate-700 transition-all duration-200 shadow-sm hover:shadow-md transform hover:scale-105">
                        <i class="fas fa-calendar-week mr-1"></i>30 Days
                    </button>
                    <button onclick="changeSalesPeriod('90')" id="btn-90d" class="px-4 py-2 bg-slate-600 text-white text-sm font-medium rounded-lg hover:bg-slate-700 transition-all duration-200 shadow-sm hover:shadow-md transform hover:scale-105">
                        <i class="fas fa-calendar-alt mr-1"></i>90 Days
                    </button>
                </div>
                <div class="text-xs text-slate-500">
                    <i class="fas fa-info-circle mr-1"></i>
                    <span id="periodDescription">Showing last 7 days of sales data</span>
                </div>
            </div>
        </div>
        
        <!-- Summary Stats for Current Period -->
        <div class="grid grid-cols-3 gap-4 mb-6 p-4 bg-slate-50 rounded-lg">
            <div class="text-center">
                <div class="text-2xl font-bold text-blue-600" id="totalSalesAmount">₹0</div>
                <div class="text-xs text-slate-600 uppercase tracking-wide">Total Sales</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-green-600" id="averageSales">₹0</div>
                <div class="text-xs text-slate-600 uppercase tracking-wide">Daily Average</div>
            </div>
            <div class="text-center">
                <div class="text-2xl font-bold text-purple-600" id="bestDay">-</div>
                <div class="text-xs text-slate-600 uppercase tracking-wide">Best Day</div>
            </div>
        </div>
        
        <div class="relative h-80">
            <canvas id="salesAnalyticsChart" width="800" height="320"></canvas>
        </div>
        
        <!-- Chart Legend -->
        <div class="mt-4 flex items-center justify-center space-x-6 text-xs text-slate-600">
            <div class="flex items-center">
                <div class="w-3 h-3 bg-cyan-500 rounded-full mr-2"></div>
                <span>Sales Amount</span>
            </div>
            <div class="flex items-center">
                <i class="fas fa-chart-line text-cyan-500 mr-2"></i>
                <span>Trend Line</span>
            </div>
            <div class="flex items-center">
                <i class="fas fa-calendar-alt text-slate-400 mr-2"></i>
                <span id="dataRange">Last 7 days</span>
            </div>
        </div>
    </div>
    
    <!-- Top Products -->
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-slate-900">Top Products</h2>
            <select id="productChartType" onchange="updateProductChart()" class="px-3 py-1 border border-slate-300 rounded-lg text-sm">
                <option value="sold">Units</option>
                <option value="revenue">Revenue</option>
                <option value="profit">Profit</option>
            </select>
        </div>
        <div class="relative h-80">
            <canvas id="productPerformanceChart" width="400" height="320"></canvas>
        </div>
    </div>
</div>

<!-- Quick Actions - Most Used Functions -->
<div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6 mb-8">
    <h2 class="text-xl font-bold text-slate-900 mb-6">Quick Actions</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <button onclick="window.open('sale_clean_new.php', '_blank')" class="p-4 bg-gradient-to-r from-emerald-500 to-emerald-600 text-white rounded-xl hover:from-emerald-600 hover:to-emerald-700 transition-all duration-300 flex flex-col items-center justify-center space-y-2">
            <i class="fas fa-cash-register text-2xl"></i>
            <span class="text-sm font-medium">New Sale</span>
        </button>
        <button onclick="window.open('products.php?action=create', '_blank')" class="p-4 bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl hover:from-blue-600 hover:to-blue-700 transition-all duration-300 flex flex-col items-center justify-center space-y-2">
            <i class="fas fa-plus-circle text-2xl"></i>
            <span class="text-sm font-medium">Add Product</span>
        </button>
        <button onclick="window.open('customers.php', '_blank')" class="p-4 bg-gradient-to-r from-purple-500 to-purple-600 text-white rounded-xl hover:from-purple-600 hover:to-purple-700 transition-all duration-300 flex flex-col items-center justify-center space-y-2">
            <i class="fas fa-user-plus text-2xl"></i>
            <span class="text-sm font-medium">Add Customer</span>
        </button>
        <button onclick="window.open('stock.php', '_blank')" class="p-4 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-xl hover:from-orange-600 hover:to-orange-700 transition-all duration-300 flex flex-col items-center justify-center space-y-2">
            <i class="fas fa-warehouse text-2xl"></i>
            <span class="text-sm font-medium">Stock</span>
        </button>
        <button onclick="window.open('reports.php', '_blank')" class="p-4 bg-gradient-to-r from-indigo-500 to-indigo-600 text-white rounded-xl hover:from-indigo-600 hover:to-indigo-700 transition-all duration-300 flex flex-col items-center justify-center space-y-2">
            <i class="fas fa-chart-line text-2xl"></i>
            <span class="text-sm font-medium">Reports</span>
        </button>
        <button onclick="window.open('invoices.php', '_blank')" class="p-4 bg-gradient-to-r from-pink-500 to-pink-600 text-white rounded-xl hover:from-pink-600 hover:to-pink-700 transition-all duration-300 flex flex-col items-center justify-center space-y-2">
            <i class="fas fa-file-invoice text-2xl"></i>
            <span class="text-sm font-medium">Invoices</span>
        </button>
    </div>
</div>

<!-- Important Tables Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Low Stock Alert - Critical Information -->
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200">
        <div class="p-6 border-b border-slate-200">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900 flex items-center">
                    <i class="fas fa-exclamation-triangle text-red-500 mr-3"></i>
                    Low Stock Alert
                </h2>
                <a href="products.php?action=low_stock" class="text-blue-600 hover:text-blue-700 font-medium text-sm">
                    View All →
                </a>
            </div>
        </div>
        <div class="p-6">
            <?php if (empty($lowStockProducts)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-check-circle text-green-500 text-4xl mb-3"></i>
                    <p class="text-slate-600 font-medium">All products are well stocked</p>
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php $displayProducts = array_slice($lowStockProducts, 0, 5); ?>
                    <?php foreach ($displayProducts as $product): ?>
                        <div class="flex items-center justify-between p-3 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 transition">
                            <div>
                                <div class="font-medium text-slate-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                <div class="text-sm text-slate-600"><?php echo htmlspecialchars($product['product_code']); ?></div>
                            </div>
                            <div class="text-right">
                                <div class="text-lg font-bold text-red-600"><?php echo $product['stock']; ?></div>
                                <div class="text-xs text-slate-600">units left</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (count($lowStockProducts) > 5): ?>
                        <div class="mt-4 text-center">
                            <a href="products.php?action=low_stock" class="text-blue-600 hover:text-blue-700 font-medium text-sm">
                                View All <?php echo count($lowStockProducts); ?> Low Stock Items
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Top Selling Products -->
    <div class="bg-white rounded-2xl shadow-lg border border-slate-200">
        <div class="p-6 border-b border-slate-200">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900 flex items-center">
                    <i class="fas fa-trophy text-amber-500 mr-3"></i>
                    Top Selling Products
                </h2>
                <a href="reports.php" class="text-blue-600 hover:text-blue-700 font-medium text-sm">
                    View Reports →
                </a>
            </div>
        </div>
        <div class="p-6">
            <?php if (empty($topProducts)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-box-open text-slate-400 text-4xl mb-3"></i>
                    <p class="text-slate-600 font-medium">No sales data available</p>
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($topProducts as $index => $product): ?>
                        <div class="flex items-center justify-between p-3 bg-amber-50 border border-amber-200 rounded-lg hover:bg-amber-100 transition">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 bg-gradient-to-br from-amber-500 to-amber-600 rounded-full flex items-center justify-center text-sm font-medium text-white">
                                    <?php echo $index + 1; ?>
                                </div>
                                <div>
                                    <div class="font-medium text-slate-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                    <div class="text-sm text-slate-600"><?php echo $product['total_sold']; ?> sold</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-bold text-slate-900"><?php echo formatCurrency($product['total_revenue']); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Enhanced Chart Configuration
let salesAnalyticsChart = null;
let productPerformanceChart = null;
let currentSalesPeriod = 7;

function initializeEnhancedCharts() {
    // Sales Analytics Chart
    const salesCtx = document.getElementById('salesAnalyticsChart').getContext('2d');
    const salesData = <?php echo json_encode($dailySales); ?>;
    
    salesAnalyticsChart = createThemeAwareChart(salesCtx, {
        type: 'line',
        data: {
            labels: salesData.map(item => new Date(item.date).toLocaleDateString('en-US', { weekday: 'short' })),
            datasets: [{
                label: 'Daily Sales',
                data: salesData.map(item => item.total_sales),
                borderColor: 'rgb(59, 130, 246)',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                fill: true,
                tension: 0.4,
                borderWidth: 3,
                pointRadius: 5,
                pointHoverRadius: 8,
                pointBackgroundColor: 'rgb(59, 130, 246)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index',
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        color: ThemeManager.getCurrent() === 'dark' ? '#f8fafc' : '#1f2937',
                        font: {
                            size: 12,
                            weight: 'bold'
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgb(59, 130, 246)',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            const item = salesData[context.dataIndex];
                            return [
                                `Date: ${new Date(item.date).toLocaleDateString()}`,
                                `Sales: $${item.total_sales}`,
                                `Revenue: $${formatCurrency(item.total_revenue)}`
                            ].join('\n');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: ThemeManager.getCurrent() === 'dark' ? '#374151' : '#e5e7eb'
                    },
                    ticks: {
                        color: ThemeManager.getCurrent() === 'dark' ? '#f8fafc' : '#1f2937',
                        callback: function(value) {
                            return '$' + value.toFixed(0);
                        }
                    }
                },
                x: {
                    grid: {
                        color: ThemeManager.getCurrent() === 'dark' ? '#374151' : '#e5e7eb'
                    },
                    ticks: {
                        color: ThemeManager.getCurrent() === 'dark' ? '#f8fafc' : '#1f2937'
                    }
                }
            }
        }
    });
    
    // Product Performance Chart
    const productCtx = document.getElementById('productPerformanceChart').getContext('2d');
    const topProductsData = <?php echo json_encode(array_slice($topProducts, 0, 5)); ?>;
    
    productPerformanceChart = createThemeAwareChart(productCtx, {
        type: 'bar',
        data: {
            labels: topProductsData.map(item => item.name.length > 15 ? item.name.substring(0, 15) + '...' : item.name),
            datasets: [{
                label: 'Units Sold',
                data: topProductsData.map(item => item.total_sold),
                backgroundColor: 'rgba(99, 102, 241, 0.8)',
                borderColor: 'rgb(99, 102, 241)',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.9)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgb(99, 102, 241)',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            const product = topProductsData[context.dataIndex];
                            return [
                                product.name,
                                'Sold: ' + product.total_sold + ' units',
                                'Revenue: $' + formatCurrency(product.total_revenue)
                            ].join('\n');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: ThemeManager.getCurrent() === 'dark' ? '#374151' : '#e5e7eb'
                    },
                    ticks: {
                        color: ThemeManager.getCurrent() === 'dark' ? '#f8fafc' : '#1f2937'
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: ThemeManager.getCurrent() === 'dark' ? '#f8fafc' : '#1f2937'
                    }
                }
            }
        }
    });
}

// Chart Management Functions
function changeSalesPeriod(period) {
    currentSalesPeriod = period;
    updateSalesChart();
}

function updateSalesChart() {
    const period = currentSalesPeriod;
    let filteredData;
    
    if (period === 7) {
        filteredData = <?php echo json_encode(array_slice($dailySales, -7)); ?>;
    } else if (period === 30) {
        filteredData = <?php echo json_encode(array_slice($dailySales, -30)); ?>;
    } else {
        filteredData = <?php echo json_encode(array_slice($dailySales, -90)); ?>;
    }
    
    salesAnalyticsChart.data.labels = filteredData.map(item => new Date(item.date).toLocaleDateString('en-US', { weekday: 'short' }));
    salesAnalyticsChart.data.datasets[0].data = filteredData.map(item => item.total_sales);
    salesAnalyticsChart.update();
}

function updateProductChart() {
    const chartType = document.getElementById('productChartType').value;
    let chartData, chartConfig;
    
    if (chartType === 'sold') {
        chartData = {
            labels: <?php echo json_encode(array_slice($topProducts, 0, 5)); ?>.map(item => item.name),
            datasets: [{
                label: 'Units Sold',
                data: <?php echo json_encode(array_slice($topProducts, 0, 5)); ?>.map(item => item.total_sold),
                backgroundColor: 'rgba(99, 102, 241, 0.8)',
                borderColor: 'rgb(99, 102, 241)',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false
            }]
        };
    } else if (chartType === 'revenue') {
        chartData = {
            labels: <?php echo json_encode(array_slice($topProducts, 0, 5)); ?>.map(item => item.name),
            datasets: [{
                label: 'Revenue',
                data: <?php echo json_encode(array_slice($topProducts, 0, 5)); ?>.map(item => item.total_revenue),
                backgroundColor: 'rgba(34, 197, 94, 0.8)',
                borderColor: 'rgb(34, 197, 94)',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false
            }]
        };
    } else if (chartType === 'profit') {
        chartData = {
            labels: <?php echo json_encode(array_slice($topProducts, 0, 5)); ?>.map(item => item.name),
            datasets: [{
                label: 'Profit',
                data: <?php echo json_encode(array_slice($topProducts, 0, 5)); ?>.map(item => item.total_revenue - (item.cost_price * item.total_sold)),
                backgroundColor: 'rgba(168, 85, 247, 0.8)',
                borderColor: 'rgb(168, 85, 247)',
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false
            }]
        };
    }
    
    productPerformanceChart.data = chartData;
    productPerformanceChart.options.scales.y.title.text = chartType.charAt(0).toUpperCase() + ' BY ' + chartType.toUpperCase();
    productPerformanceChart.update();
}

// Utility Functions
function exportProductData() {
    const dataStr = JSON.stringify(<?php echo json_encode($topProducts); ?>, null, 2);
    const blob = new Blob([dataStr], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'products_data.json';
    a.click();
    
    showToast('Product data exported successfully!', 'success');
}

function generatePDFReport() {
    showToast('Generating PDF report...', 'info');
    
    // Simple PDF generation notification
    setTimeout(() => {
        showToast('PDF report feature coming soon!', 'success');
    }, 2000);
}

function playStockAlertSound() {
    // Enhanced audio feedback
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioContext.createOscillator();
    const gainNode = audioContext.createGain();
    
    oscillator.connect(gainNode);
    gainNode.connect(audioContext.destination);
    
    oscillator.frequency.value = 800;
    oscillator.type = 'sine';
    
    gainNode.gain.setValueAtTime(0, audioContext.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.2, audioContext.currentTime + 0.1);
    
    oscillator.start(audioContext.currentTime);
    oscillator.stop(audioContext.currentTime + 0.5);
    
    // Visual feedback
    const alertWidgets = document.querySelectorAll('.border-l-4.border-red-500');
    alertWidgets.forEach(widget => {
        widget.classList.add('animate-pulse');
        setTimeout(() => {
            widget.classList.remove('animate-pulse');
        }, 2000);
    });
}

// Update last updated time
function updateLastUpdatedTime() {
    const lastUpdatedElement = document.getElementById('lastUpdated');
    if (lastUpdatedElement) {
        lastUpdatedElement.textContent = new Date().toLocaleString();
    }
}

// Stock Alert Sound Function
function playStockAlertSound() {
    // Create audio context for alert sound
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioContext.createOscillator();
    const gainNode = audioContext.createGain();
    
    oscillator.connect(gainNode);
    gainNode.connect(audioContext.destination);
    
    oscillator.frequency.value = 800; // Alert frequency
    oscillator.type = 'sine';
    
    gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
    
    oscillator.start(audioContext.currentTime);
    oscillator.stop(audioContext.currentTime + 0.5);
    
    // Visual feedback
    const alertBox = document.querySelector('.border-red-500');
    if (alertBox) {
        alertBox.classList.add('animate-pulse');
        setTimeout(() => {
            alertBox.classList.remove('animate-pulse');
        }, 2000);
    }
}

// Enhanced Chart Configuration
function initializeEnhancedCharts() {
    console.log('Initializing charts...');
    
    // Wait a moment for DOM to be fully ready
    setTimeout(() => {
        // Daily Sales Chart with Area Chart
        try {
            const dailySalesCtx = document.getElementById('salesAnalyticsChart');
            if (!dailySalesCtx) {
                console.error('Sales analytics chart canvas not found');
                return;
            }
            
            const dailySalesData = <?php echo json_encode($dailySales); ?>;
            console.log('Daily sales data:', dailySalesData);
            
            if (!dailySalesData || dailySalesData.length === 0) {
                console.log('No daily sales data available');
                // Show empty state
                const ctx = dailySalesCtx.getContext('2d');
                ctx.font = '16px Arial';
                ctx.fillStyle = '#666';
                ctx.textAlign = 'center';
                ctx.fillText('No sales data available', dailySalesCtx.width / 2, dailySalesCtx.height / 2);
                return;
            }
            
            // Create the chart using the new improved system
            createSalesChartWithData(dailySalesData, 7);
            
            console.log('Sales chart created successfully');
        } catch (error) {
            console.error('Error creating sales chart:', error);
        }
        
        // Top Products Chart
        try {
            const topProductsCtx = document.getElementById('productPerformanceChart');
            if (!topProductsCtx) {
                console.error('Product performance chart canvas not found');
                return;
            }
            
            const topProductsData = <?php echo json_encode(array_slice($topProducts, 0, 5)); ?>;
            console.log('Top products data:', topProductsData);
            
            if (!topProductsData || topProductsData.length === 0) {
                console.log('No top products data available');
                // Show empty state
                const ctx = topProductsCtx.getContext('2d');
                ctx.font = '16px Arial';
                ctx.fillStyle = '#666';
                ctx.textAlign = 'center';
                ctx.fillText('No product data available', topProductsCtx.width / 2, topProductsCtx.height / 2);
                return;
            }
            
            // Create the chart
            window.topProductsChart = new Chart(topProductsCtx, {
                type: 'bar',
                data: {
                    labels: topProductsData.map(item => item.name || 'Unknown Product'),
                    datasets: [{
                        label: 'Units Sold',
                        data: topProductsData.map(item => parseInt(item.total_sold) || 0),
                        backgroundColor: [
                            'rgba(239, 68, 68, 0.8)',
                            'rgba(59, 130, 246, 0.8)',
                            'rgba(34, 197, 94, 0.8)',
                            'rgba(168, 85, 247, 0.8)',
                            'rgba(251, 146, 60, 0.8)'
                        ],
                        borderColor: [
                            'rgb(239, 68, 68)',
                            'rgb(59, 130, 246)',
                            'rgb(34, 197, 94)',
                            'rgb(168, 85, 247)',
                            'rgb(251, 146, 60)'
                        ],
                        borderWidth: 2,
                        borderRadius: 8,
                        borderSkipped: false
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.9)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: 'rgb(6, 182, 212)',
                            borderWidth: 1,
                            callbacks: {
                                label: function(context) {
                                    const product = topProductsData[context.dataIndex];
                                    return [
                                        product.name || 'Unknown Product',
                                        'Sold: ' + (product.total_sold || 0) + ' units',
                                        'Revenue: ₹' + ((product.total_revenue || 0).toFixed(2))
                                    ].join('\n');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: '#e5e7eb'
                            },
                            ticks: {
                                color: '#1f2937'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: '#1f2937'
                            }
                        }
                    }
                }
            });
            
            console.log('Products chart created successfully');
        } catch (error) {
            console.error('Error creating products chart:', error);
        }
    }, 100); // Wait 100ms for DOM to be ready
}

// Change sales period for the chart
function changeSalesPeriod(days) {
    console.log('Changing sales period to', days, 'days');
    
    // Show loading state
    const chartContainer = document.getElementById('salesAnalyticsChart').parentElement;
    const originalContent = chartContainer.innerHTML;
    chartContainer.innerHTML = '<div class="flex items-center justify-center h-80"><div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div><span class="ml-3 text-gray-600">Loading data...</span></div>';
    
    // Update button styles
    const buttons = ['btn-7d', 'btn-30d', 'btn-90d'];
    buttons.forEach(btnId => {
        const btn = document.getElementById(btnId);
        if (btn) {
            btn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
            btn.classList.add('bg-slate-600', 'hover:bg-slate-700');
        }
    });
    
    // Highlight active button
    const activeBtn = document.getElementById(`btn-${days}d`);
    if (activeBtn) {
        activeBtn.classList.remove('bg-slate-600', 'hover:bg-slate-700');
        activeBtn.classList.add('bg-blue-600', 'hover:bg-blue-700');
    }
    
    // Fetch new data for the selected period
    fetch(`dashboard.php?action=get_daily_sales&days=${days}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.dailySales) {
            // Restore canvas and recreate chart
            chartContainer.innerHTML = '<canvas id="salesAnalyticsChart" width="800" height="320"></canvas>';
            createSalesChartWithData(data.dailySales, days);
            showSuccess('Sales data loaded successfully!');
        } else {
            console.error('Failed to fetch sales data');
            chartContainer.innerHTML = originalContent;
            showError('Failed to load sales data');
        }
    })
    .catch(error => {
        console.error('Error fetching sales data:', error);
        chartContainer.innerHTML = originalContent;
        showError('Error loading sales data');
    });
}

// Create sales chart with new data
function createSalesChartWithData(dailySalesData, period) {
    const ctx = document.getElementById('salesAnalyticsChart');
    if (!ctx) return;
    
    if (!dailySalesData || dailySalesData.length === 0) {
        // Show empty state
        const canvasCtx = ctx.getContext('2d');
        canvasCtx.font = '16px Arial';
        canvasCtx.fillStyle = '#666';
        canvasCtx.textAlign = 'center';
        canvasCtx.fillText('No sales data available for this period', ctx.width / 2, ctx.height / 2);
        updateSummaryStats([], period);
        return;
    }
    
    // Process data based on period
    let processedData = processDataForPeriod(dailySalesData, period);
    
    // Update summary statistics
    updateSummaryStats(processedData, period);
    
    // Update period descriptions
    updatePeriodDescriptions(period);
    
    // Create the chart
    window.dailySalesChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: processedData.labels,
            datasets: [{
                label: getChartLabel(period),
                data: processedData.values,
                borderColor: 'rgb(6, 182, 212)',
                backgroundColor: 'rgba(6, 182, 212, 0.2)',
                fill: true,
                tension: 0.4,
                borderWidth: 3,
                pointRadius: period > 30 ? 3 : 5,
                pointHoverRadius: period > 30 ? 6 : 8,
                pointBackgroundColor: 'rgb(6, 182, 212)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        color: '#1f2937',
                        font: {
                            size: 12,
                            weight: 'bold'
                        },
                        usePointStyle: true,
                        padding: 20
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgb(6, 182, 212)',
                    borderWidth: 1,
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        title: function(context) {
                            const dataIndex = context[0].dataIndex;
                            return processedData.tooltips[dataIndex] || context[0].label;
                        },
                        label: function(context) {
                            const value = context.parsed.y;
                            const formattedValue = '₹' + value.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                            return [
                                '💰 Sales: ' + formattedValue,
                                '📊 Period: ' + getPeriodType(period)
                            ];
                        },
                        afterLabel: function(context) {
                            const dataIndex = context[0].dataIndex;
                            const values = processedData.values;
                            const currentValue = values[dataIndex];
                            
                            if (dataIndex > 0) {
                                const previousValue = values[dataIndex - 1];
                                const change = ((currentValue - previousValue) / previousValue * 100).toFixed(1);
                                const changeIcon = change >= 0 ? '📈' : '📉';
                                return changeIcon + ' Change: ' + (change >= 0 ? '+' : '') + change + '%';
                            }
                            return '';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#e5e7eb',
                        drawBorder: false
                    },
                    ticks: {
                        color: '#1f2937',
                        font: {
                            size: 11
                        },
                        callback: function(value) {
                            return '₹' + (value >= 1000 ? (value/1000).toFixed(1) + 'k' : value);
                        }
                    },
                    title: {
                        display: true,
                        text: 'Sales Amount (₹)',
                        color: '#6b7280',
                        font: {
                            size: 12,
                            weight: 'normal'
                        }
                    }
                },
                x: {
                    grid: {
                        color: '#e5e7eb',
                        drawBorder: false
                    },
                    ticks: {
                        color: '#1f2937',
                        font: {
                            size: 11
                        },
                        maxRotation: period > 30 ? 45 : 0,
                        minRotation: period > 30 ? 45 : 0
                    },
                    title: {
                        display: true,
                        text: getPeriodLabel(period),
                        color: '#6b7280',
                        font: {
                            size: 12,
                            weight: 'normal'
                        }
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index',
                axis: 'x'
            },
            animation: {
                duration: 750,
                easing: 'easeInOutQuart'
            }
        }
    });
}

// Process data based on period to avoid overcrowding
function processDataForPeriod(data, period) {
    let processedData = {
        labels: [],
        values: [],
        tooltips: []
    };
    
    if (period <= 7) {
        // Show daily data for 7 days
        data.reverse().forEach(item => {
            const date = new Date(item.date);
            processedData.labels.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
            processedData.values.push(parseFloat(item.total_sales) || 0);
            processedData.tooltips.push(date.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }));
        });
    } else if (period <= 30) {
        // Show weekly data for 30 days
        const weeklyData = aggregateDataByWeek(data);
        weeklyData.reverse().forEach(week => {
            processedData.labels.push(week.label);
            processedData.values.push(week.total);
            processedData.tooltips.push(week.tooltip);
        });
    } else {
        // Show monthly data for 90 days
        const monthlyData = aggregateDataByMonth(data);
        monthlyData.reverse().forEach(month => {
            processedData.labels.push(month.label);
            processedData.values.push(month.total);
            processedData.tooltips.push(month.tooltip);
        });
    }
    
    return processedData;
}

// Aggregate data by week
function aggregateDataByWeek(data) {
    const weeks = [];
    const weekMap = new Map();
    
    data.forEach(item => {
        const date = new Date(item.date);
        const weekStart = new Date(date);
        weekStart.setDate(date.getDate() - date.getDay());
        const weekKey = weekStart.toISOString().split('T')[0];
        
        if (!weekMap.has(weekKey)) {
            weekMap.set(weekKey, {
                total: 0,
                count: 0,
                startDate: new Date(weekStart)
            });
        }
        
        const week = weekMap.get(weekKey);
        week.total += parseFloat(item.total_sales) || 0;
        week.count += 1;
    });
    
    weekMap.forEach((week, key) => {
        const endDate = new Date(week.startDate);
        endDate.setDate(week.startDate.getDate() + 6);
        
        weeks.push({
            label: `Week ${week.startDate.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}`,
            total: week.total,
            tooltip: `${week.startDate.toLocaleDateString('en-US', { month: 'long', day: 'numeric' })} - ${endDate.toLocaleDateString('en-US', { month: 'long', day: 'numeric' })}`
        });
    });
    
    return weeks;
}

// Aggregate data by month
function aggregateDataByMonth(data) {
    const months = [];
    const monthMap = new Map();
    
    data.forEach(item => {
        const date = new Date(item.date);
        const monthKey = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
        
        if (!monthMap.has(monthKey)) {
            monthMap.set(monthKey, {
                total: 0,
                count: 0,
                year: date.getFullYear(),
                month: date.getMonth()
            });
        }
        
        const month = monthMap.get(monthKey);
        month.total += parseFloat(item.total_sales) || 0;
        month.count += 1;
    });
    
    monthMap.forEach((month, key) => {
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        months.push({
            label: `${monthNames[month.month]} ${month.year}`,
            total: month.total,
            tooltip: `${monthNames[month.month]} ${month.year} - Total Sales: ₹${month.total.toFixed(2)}`
        });
    });
    
    return months;
}

// Get chart label based on period
function getChartLabel(period) {
    switch(period) {
        case '7':
            return 'Daily Sales (7 Days)';
        case '30':
            return 'Weekly Sales (30 Days)';
        case '90':
            return 'Monthly Sales (90 Days)';
        default:
            return 'Sales Analytics';
    }
}

// Update summary statistics
function updateSummaryStats(data, period) {
    const values = data.values || [];
    const labels = data.labels || [];
    
    if (values.length === 0) {
        document.getElementById('totalSalesAmount').textContent = '₹0';
        document.getElementById('averageSales').textContent = '₹0';
        document.getElementById('bestDay').textContent = '-';
        return;
    }
    
    // Calculate total sales
    const totalSales = values.reduce((sum, val) => sum + val, 0);
    document.getElementById('totalSalesAmount').textContent = formatCurrency(totalSales);
    
    // Calculate average
    const average = totalSales / values.length;
    document.getElementById('averageSales').textContent = formatCurrency(average);
    
    // Find best day
    const maxValue = Math.max(...values);
    const bestIndex = values.indexOf(maxValue);
    const bestLabel = labels[bestIndex];
    document.getElementById('bestDay').textContent = bestLabel || '-';
}

// Update period descriptions
function updatePeriodDescriptions(period) {
    const descriptions = {
        '7': 'Showing last 7 days of sales data',
        '30': 'Showing last 30 days of sales data (aggregated by week)',
        '90': 'Showing last 90 days of sales data (aggregated by month)'
    };
    
    const ranges = {
        '7': 'Last 7 days',
        '30': 'Last 30 days',
        '90': 'Last 90 days'
    };
    
    document.getElementById('periodDescription').textContent = descriptions[period] || descriptions['7'];
    document.getElementById('dataRange').textContent = ranges[period] || ranges['7'];
}

// Format currency
function formatCurrency(amount) {
    return '₹' + amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

// Get period type for tooltip
function getPeriodType(period) {
    if (period <= 7) return 'Daily';
    if (period <= 30) return 'Weekly';
    return 'Monthly';
}

// Get period label for axis
function getPeriodLabel(period) {
    if (period <= 7) return 'Date';
    if (period <= 30) return 'Week';
    return 'Month';
}

// Show success message
function showSuccess(message) {
    const toast = document.createElement('div');
    toast.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center';
    toast.innerHTML = `<i class="fas fa-check-circle mr-2"></i>${message}`;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 2000);
}

// Show error message
function showError(message) {
    const toast = document.createElement('div');
    toast.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center';
    toast.innerHTML = `<i class="fas fa-exclamation-triangle mr-2"></i>${message}`;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

// Update product chart based on selected type
function updateProductChart() {
    const chartType = document.getElementById('productChartType').value;
    console.log('Updating product chart to show:', chartType);
    
    // Fetch new data for the selected chart type
    fetch(`dashboard.php?action=get_top_products&type=${chartType}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.topProducts) {
            updateProductsChart(data.topProducts, chartType);
        } else {
            console.error('Failed to fetch products data');
        }
    })
    .catch(error => {
        console.error('Error fetching products data:', error);
    });
}

// Update products chart with new data
function updateProductsChart(topProductsData, chartType) {
    if (!window.topProductsChart || !topProductsData || topProductsData.length === 0) {
        console.log('No chart or data available');
        return;
    }
    
    console.log('Updating products chart with new data:', topProductsData, 'Type:', chartType);
    
    // Update chart data based on type
    let dataValues = [];
    let label = '';
    
    switch (chartType) {
        case 'sold':
            dataValues = topProductsData.map(item => parseInt(item.total_sold) || 0);
            label = 'Units Sold';
            break;
        case 'revenue':
            dataValues = topProductsData.map(item => parseFloat(item.total_revenue) || 0);
            label = 'Revenue (₹)';
            break;
        case 'profit':
            dataValues = topProductsData.map(item => parseFloat(item.total_profit) || 0);
            label = 'Profit (₹)';
            break;
        default:
            dataValues = topProductsData.map(item => parseInt(item.total_sold) || 0);
            label = 'Units Sold';
    }
    
    // Update chart data
    window.topProductsChart.data.datasets[0].data = dataValues;
    window.topProductsChart.data.datasets[0].label = label;
    
    // Update tooltip callback
    window.topProductsChart.options.plugins.tooltip.callbacks.label = function(context) {
        const product = topProductsData[context.dataIndex];
        const value = dataValues[context.dataIndex];
        
        let tooltipText = [
            product.name || 'Unknown Product'
        ];
        
        if (chartType === 'sold') {
            tooltipText.push('Sold: ' + value + ' units');
        } else if (chartType === 'revenue') {
            tooltipText.push('Revenue: ₹' + value.toFixed(2));
        } else if (chartType === 'profit') {
            tooltipText.push('Profit: ₹' + value.toFixed(2));
        }
        
        return tooltipText.join('\n');
    };
    
    // Update the chart
    window.topProductsChart.update();
    
    console.log('Products chart updated successfully');
}
// Auto-refresh dashboard every 5 minutes with smooth update
setInterval(() => {
    // Update stats without full page reload
    fetch('dashboard.php?action=get_stats', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateDashboardStats(data.stats);
        }
    })
    .catch(error => {
        console.error('Failed to update dashboard stats:', error);
    });
}, 300000);

// Update dashboard stats dynamically
function updateDashboardStats(stats) {
    // Update today's sales
    const todaySalesElement = document.querySelector('.text-2xl.font-bold.text-primary');
    if (todaySalesElement && stats.today) {
        todaySalesElement.textContent = formatCurrency(stats.today.total_sales);
    }
    
    // Update low stock alert
    const lowStockCount = stats.product_stats.low_stock_count;
    const alertWidget = document.querySelector('.border-red-500');
    if (alertWidget) {
        if (lowStockCount > 0) {
            alertWidget.classList.add('border-red-500', 'bg-red-50');
            alertWidget.classList.remove('border-green-500', 'bg-green-50');
        } else {
            alertWidget.classList.add('border-green-500', 'bg-green-50');
            alertWidget.classList.remove('border-red-500', 'bg-red-50');
        }
    }
}

// Initialize enhanced charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeEnhancedCharts();
});
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
