<?php
$title = 'Reports & Analytics';
$pageTitle = 'Reports & Analytics';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Reports & Analytics</h1>
        <p class="text-gray-600 mt-1">Comprehensive business insights and reports</p>
    </div>
    <div class="mt-4 sm:mt-0 flex space-x-3">
        <button onclick="showDateRangeModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
            <i class="fas fa-calendar-alt mr-2"></i>
            Date Range
        </button>
        <button onclick="showExportModal()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center">
            <i class="fas fa-download mr-2"></i>
            Export
        </button>
    </div>
</div>

<!-- Enhanced Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-coins text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Today's Sales</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($todayStats['total_sales']); ?></p>
                <p class="text-xs text-gray-500"><?php echo $todayStats['invoice_count']; ?> invoices</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-chart-line text-green-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Monthly Sales</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($monthStats['total_sales']); ?></p>
                <p class="text-xs text-gray-500"><?php echo $monthStats['invoice_count']; ?> invoices</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-trophy text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Yearly Sales</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($yearStats['total_sales']); ?></p>
                <p class="text-xs text-gray-500"><?php echo $yearStats['invoice_count']; ?> invoices</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-orange-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-orange-100 rounded-full">
                <i class="fas fa-users text-orange-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Customers</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo count($topCustomers); ?></p>
                <p class="text-xs text-gray-500">Active customers</p>
            </div>
        </div>
    </div>
</div>

<!-- Quick Report Navigation -->
<div class="bg-white rounded-lg shadow p-6 mb-8">
    <h2 class="text-lg font-semibold text-gray-900 mb-6">Quick Reports</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="reports.php?action=sales" class="block p-4 border border-gray-200 rounded-lg hover:border-blue-500 hover:shadow-md transition-all duration-200">
            <div class="flex items-center">
                <div class="p-2 bg-blue-100 rounded-lg mr-3">
                    <i class="fas fa-chart-bar text-blue-600"></i>
                </div>
                <div>
                    <h3 class="font-medium text-gray-900">Sales Report</h3>
                    <p class="text-sm text-gray-500">Revenue and sales analysis</p>
                </div>
            </div>
        </a>
        
        <a href="reports.php?action=inventory" class="block p-4 border border-gray-200 rounded-lg hover:border-green-500 hover:shadow-md transition-all duration-200">
            <div class="flex items-center">
                <div class="p-2 bg-green-100 rounded-lg mr-3">
                    <i class="fas fa-box text-green-600"></i>
                </div>
                <div>
                    <h3 class="font-medium text-gray-900">Inventory Report</h3>
                    <p class="text-sm text-gray-500">Stock and product analysis</p>
                </div>
            </div>
        </a>
        
        <a href="reports.php?action=customer" class="block p-4 border border-gray-200 rounded-lg hover:border-purple-500 hover:shadow-md transition-all duration-200">
            <div class="flex items-center">
                <div class="p-2 bg-purple-100 rounded-lg mr-3">
                    <i class="fas fa-users text-purple-600"></i>
                </div>
                <div>
                    <h3 class="font-medium text-gray-900">Customer Report</h3>
                    <p class="text-sm text-gray-500">Customer insights and trends</p>
                </div>
            </div>
        </a>
        
        <a href="reports.php?action=financial" class="block p-4 border border-gray-200 rounded-lg hover:border-orange-500 hover:shadow-md transition-all duration-200">
            <div class="flex items-center">
                <div class="p-2 bg-orange-100 rounded-lg mr-3">
                    <i class="fas fa-coins text-orange-600"></i>
                </div>
                <div>
                    <h3 class="font-medium text-gray-900">Financial Report</h3>
                    <p class="text-sm text-gray-500">Profit and financial metrics</p>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Charts Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
    <!-- Sales Trend Chart -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Sales Trend</h2>
        <div class="h-64 flex items-center justify-center bg-gray-50 rounded-lg">
            <canvas id="salesChart"></canvas>
        </div>
    </div>
    
    <!-- Top Products Chart -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Top Selling Products</h2>
        <div class="space-y-3">
            <?php if (!empty($topProducts)): ?>
                <?php foreach (array_slice($topProducts, 0, 5) as $index => $product): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex items-center">
                            <span class="w-8 h-8 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-sm font-bold">
                                <?php echo $index + 1; ?>
                            </span>
                            <span class="ml-3 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></span>
                        </div>
                        <span class="text-sm font-bold text-gray-900"><?php echo $product['total_sold']; ?> sold</span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-box text-4xl mb-3"></i>
                    <p>No sales data available</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Activity Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-lg font-semibold text-gray-900">Recent Sales Activity</h2>
        <p class="text-sm text-gray-600 mt-1">Latest transactions and customer activity</p>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php
                $recentInvoices = (new Invoice())->getAll(1, 5)['invoices'];
                ?>
                <?php if (!empty($recentInvoices)): ?>
                    <?php foreach ($recentInvoices as $invoice): ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                #<?php echo str_pad($invoice['id'], 6, '0', STR_PAD_LEFT); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo htmlspecialchars($invoice['customer_name']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDate($invoice['created_at'], 'M j, Y'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                <?php echo formatCurrency($invoice['total']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $invoice['status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                    <?php echo ucfirst($invoice['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="viewInvoice(<?php echo $invoice['id']; ?>)" class="text-blue-600 hover:text-blue-900 mr-2">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="printInvoice(<?php echo $invoice['id']; ?>)" class="text-gray-600 hover:text-gray-900">
                                    <i class="fas fa-print"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-receipt text-4xl mb-3"></i>
                            <p class="text-lg">No recent activity</p>
                            <p class="text-sm">Start making sales to see activity here</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Date Range Modal -->
<div id="dateRangeModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">Custom Date Range</h3>
        <form id="dateRangeForm" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                <input type="date" id="dateFrom" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                <input type="date" id="dateTo" required
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeDateRangeModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Generate Report
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Export Modal -->
<div id="exportModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">Export Reports</h3>
        <form id="exportForm" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Report Type</label>
                <select id="exportType" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="sales">Sales Report</option>
                    <option value="inventory">Inventory Report</option>
                    <option value="customer">Customer Report</option>
                    <option value="financial">Financial Report</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Format</label>
                <select id="exportFormat" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="csv">CSV</option>
                    <option value="pdf">PDF</option>
                    <option value="excel">Excel</option>
                </select>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeExportModal()" 
                        class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition">
                    Cancel
                </button>
                <button type="submit" 
                        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                    Export
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Modal functions
function showDateRangeModal() {
    document.getElementById('dateRangeModal').classList.remove('hidden');
}

function closeDateRangeModal() {
    document.getElementById('dateRangeModal').classList.add('hidden');
    document.getElementById('dateRangeForm').reset();
}

function showExportModal() {
    document.getElementById('exportModal').classList.remove('hidden');
}

function closeExportModal() {
    document.getElementById('exportModal').classList.add('hidden');
    document.getElementById('exportForm').reset();
}

function viewInvoice(id) {
    window.open(`invoices.php?action=view&id=${id}`, '_blank');
}

function printInvoice(id) {
    window.open(`invoices.php?action=print&id=${id}`, '_blank');
}

// Form submissions
document.getElementById('dateRangeForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const dateFrom = document.getElementById('dateFrom').value;
    const dateTo = document.getElementById('dateTo').value;
    
    window.location.href = `reports.php?action=sales&date_from=${dateFrom}&date_to=${dateTo}`;
});

document.getElementById('exportForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const type = document.getElementById('exportType').value;
    const format = document.getElementById('exportFormat').value;
    
    window.location.href = `reports.php?action=export&type=${type}&format=${format}`;
});

// Simple chart implementation (placeholder for Chart.js)
window.addEventListener('load', function() {
    const canvas = document.getElementById('salesChart');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        
        // Draw a simple bar chart
        const data = [
            { label: 'Jan', value: 12000 },
            { label: 'Feb', value: 19000 },
            { label: 'Mar', value: 15000 },
            { label: 'Apr', value: 25000 },
            { label: 'May', value: 22000 },
            { label: 'Jun', value: 30000 }
        ];
        
        const maxValue = Math.max(...data.map(d => d.value));
        const chartHeight = 200;
        const chartWidth = 400;
        const barWidth = chartWidth / data.length - 20;
        
        canvas.width = chartWidth;
        canvas.height = chartHeight;
        
        // Clear canvas
        ctx.clearRect(0, 0, chartWidth, chartHeight);
        
        // Draw bars
        data.forEach((item, index) => {
            const barHeight = (item.value / maxValue) * (chartHeight - 40);
            const x = index * (barWidth + 20) + 10;
            const y = chartHeight - barHeight - 20;
            
            // Draw bar
            ctx.fillStyle = '#3B82F6';
            ctx.fillRect(x, y, barWidth, barHeight);
            
            // Draw label
            ctx.fillStyle = '#4B5563';
            ctx.font = '12px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(item.label, x + barWidth/2, chartHeight - 5);
            
            // Draw value
            ctx.fillText('$' + (item.value / 1000) + 'k', x + barWidth/2, y - 5);
        });
    }
});
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
