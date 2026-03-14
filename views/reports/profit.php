<?php
$title = 'Profit Report';
$pageTitle = 'Profit Report';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Profit Report</h1>
        <p class="text-gray-600 mt-1">Profit analysis and margin calculations</p>
    </div>
    <div class="mt-4 sm:mt-0 flex space-x-3">
        <a href="reports.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition flex items-center">
            <i class="fas fa-arrow-left mr-2"></i>
            Back to Reports
        </a>
        <a href="?export=csv" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition flex items-center">
            <i class="fas fa-download mr-2"></i>
            Export CSV
        </a>
        <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center">
            <i class="fas fa-print mr-2"></i>
            Print
        </button>
    </div>
</div>

<!-- Report Period Selector -->
<div class="bg-white rounded-lg shadow p-6 mb-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Report Period</h2>
            <p class="text-sm text-gray-600 mt-1">Select time range for profit analysis</p>
        </div>
        <div class="mt-4 sm:mt-0 flex space-x-3">
            <a href="?period=today" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                Today
            </a>
            <a href="?period=week" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                This Week
            </a>
            <a href="?period=month" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                This Month
            </a>
            <a href="?period=year" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                This Year
            </a>
        </div>
    </div>
</div>

<!-- Profit Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-chart-line text-green-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Revenue</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($totalRevenue); ?></p>
                <p class="text-xs text-gray-500">Gross sales</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-coins text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Profit</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($totalProfit); ?></p>
                <p class="text-xs text-gray-500">Net earnings</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-percentage text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Profit Margin</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo number_format($profitMargin, 1); ?>%</p>
                <p class="text-xs text-gray-500">Average margin</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-orange-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-orange-100 rounded-full">
                <i class="fas fa-trending-up text-orange-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Growth Rate</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo number_format($growthRate, 1); ?>%</p>
                <p class="text-xs text-gray-500">vs previous period</p>
            </div>
        </div>
    </div>
</div>

<!-- Profit Trend Chart -->
<div class="bg-white rounded-lg shadow p-6 mb-8">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-semibold text-gray-900">Profit Trend Analysis</h2>
        <div class="flex space-x-2">
            <select id="chartType" onchange="updateChart()" class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                <option value="revenue">Revenue vs Profit</option>
                <option value="margin">Profit Margin</option>
                <option value="growth">Growth Rate</option>
            </select>
            <button onclick="downloadChart()" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm">
                <i class="fas fa-download mr-1"></i>
                Download
            </button>
        </div>
    </div>
    <div class="h-80">
        <canvas id="profitChart"></canvas>
    </div>
</div>

<!-- Profit by Category -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
    <!-- Category Profit Chart -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Profit by Category</h2>
        <div class="h-64">
            <canvas id="categoryProfitChart"></canvas>
        </div>
    </div>
    
    <!-- Top Profitable Products -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Top Profitable Products</h2>
        <div class="space-y-3">
            <?php if (!empty($topProfitableProducts)): ?>
                <?php foreach (array_slice($topProfitableProducts, 0, 5) as $index => $product): ?>
                    <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg hover:bg-green-100 transition-colors duration-150">
                        <div class="flex items-center">
                            <span class="w-8 h-8 bg-green-100 text-green-600 rounded-full flex items-center justify-center text-sm font-bold">
                                <?php echo $index + 1; ?>
                            </span>
                            <div class="ml-3">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                <div class="text-xs text-gray-500"><?php echo $product['total_sold']; ?> sold</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold text-green-600"><?php echo formatCurrency($product['total_profit']); ?></div>
                            <div class="text-xs text-gray-500">Profit</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-chart-line text-4xl mb-3"></i>
                    <p>No profit data available</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Profit Metrics -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    <!-- Cost Breakdown -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Cost Breakdown</h2>
        <div class="space-y-4">
            <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-red-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Cost of Goods</span>
                </div>
                <span class="text-sm font-bold text-red-600"><?php echo formatCurrency($totalCost); ?></span>
            </div>
            <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-blue-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Operating Expenses</span>
                </div>
                <span class="text-sm font-bold text-blue-600"><?php echo formatCurrency($operatingExpenses); ?></span>
            </div>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-gray-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Other Expenses</span>
                </div>
                <span class="text-sm font-bold text-gray-600"><?php echo formatCurrency($otherExpenses); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Profit Distribution -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Profit Distribution</h2>
        <div class="h-64">
            <canvas id="profitDistributionChart"></canvas>
        </div>
    </div>
    
    <!-- Monthly Comparison -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Monthly Comparison</h2>
        <div class="h-64">
            <canvas id="monthlyComparisonChart"></canvas>
        </div>
    </div>
</div>

<!-- Profit Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-lg font-semibold text-gray-900">Profit Details</h2>
        <p class="text-sm text-gray-600 mt-1">Complete profit analysis by transaction</p>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Revenue</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cost</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Profit</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Margin</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Orders</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($profitData)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-chart-line text-4xl mb-3"></i>
                            <p class="text-lg">No profit data found</p>
                            <p class="text-sm">Start making sales to see profit analysis</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($profitData as $data): ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDate($data['date'], 'M j, Y'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                <?php echo formatCurrency($data['revenue']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo formatCurrency($data['cost']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium <?php echo $data['profit'] >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                                <?php echo formatCurrency($data['profit']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $data['margin'] >= 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo number_format($data['margin'], 1); ?>%
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo $data['order_count']; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="bg-white px-4 py-3 border-t border-gray-200">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center space-x-2 text-sm text-gray-700">
                    <span>Showing <?php echo (($page - 1) * 10) + 1; ?> to <?php echo min($page * 10, $total); ?> of <?php echo $total; ?> records</span>
                </div>
                
                <div class="flex items-center space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&period=<?php echo urlencode($_GET['period'] ?? ''); ?>" 
                           class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition flex items-center">
                            <i class="fas fa-chevron-left mr-1"></i>
                            Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php 
                    $start_page = max(1, $page - 2);
                    $end_page = min($totalPages, $page + 2);
                    for ($i = $start_page; $i <= $end_page; $i++): 
                    ?>
                        <?php if ($i == $page): ?>
                            <button class="px-3 py-2 bg-blue-600 text-white rounded-md text-sm font-medium transition">
                                <?php echo $i; ?>
                            </button>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&period=<?php echo urlencode($_GET['period'] ?? ''); ?>" 
                               class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&period=<?php echo urlencode($_GET['period'] ?? ''); ?>" 
                           class="px-3 py-2 bg-white border border-gray-300 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-50 transition">
                            Next
                            <i class="fas fa-chevron-right ml-1"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Chart instances
let profitChart, categoryProfitChart, profitDistributionChart, monthlyComparisonChart;

// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
    loadChartData();
});

function initializeCharts() {
    // Main Profit Chart
    const profitCtx = document.getElementById('profitChart').getContext('2d');
    profitChart = new Chart(profitCtx, {
        type: 'line',
        data: [],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
    
    // Category Profit Chart
    const categoryCtx = document.getElementById('categoryProfitChart').getContext('2d');
    categoryProfitChart = new Chart(categoryCtx, {
        type: 'doughnut',
        data: [],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right'
                }
            }
        }
    });
    
    // Profit Distribution Chart
    const distributionCtx = document.getElementById('profitDistributionChart').getContext('2d');
    profitDistributionChart = new Chart(distributionCtx, {
        type: 'pie',
        data: [],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Monthly Comparison Chart
    const monthlyCtx = document.getElementById('monthlyComparisonChart').getContext('2d');
    monthlyComparisonChart = new Chart(monthlyCtx, {
        type: 'bar',
        data: [],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
}

function loadChartData() {
    // Load profit data for default period (month)
    updateProfitChart();
    updateCategoryChart();
    updateDistributionChart();
    updateMonthlyChart();
}

function updateProfitChart() {
    const chartType = document.getElementById('chartType').value;
    
    fetch(`reports.php?action=profit_data&period=<?php echo urlencode($_GET['period'] ?? 'month'); ?>&chart_type=${chartType}&format=json`)
        .then(response => response.json())
        .then(data => {
            if (chartType === 'revenue') {
                profitChart.data = {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Revenue',
                            data: data.revenue,
                            borderColor: 'rgb(59, 130, 246)',
                            backgroundColor: 'rgba(59, 130, 246, 0.2)',
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'Profit',
                            data: data.profit,
                            borderColor: 'rgb(34, 197, 94)',
                            backgroundColor: 'rgba(34, 197, 94, 0.2)',
                            tension: 0.4,
                            fill: true
                        }
                    ]
                };
            } else if (chartType === 'margin') {
                profitChart.data = {
                    labels: data.labels,
                    datasets: [{
                        label: 'Profit Margin (%)',
                        data: data.margin,
                        borderColor: 'rgb(147, 51, 234)',
                        backgroundColor: 'rgba(147, 51, 234, 0.2)',
                        tension: 0.4,
                        fill: true
                    }]
                };
            } else if (chartType === 'growth') {
                profitChart.data = {
                    labels: data.labels,
                    datasets: [{
                        label: 'Growth Rate (%)',
                        data: data.growth,
                        borderColor: 'rgb(251, 146, 60)',
                        backgroundColor: 'rgba(251, 146, 60, 0.2)',
                        tension: 0.4,
                        fill: true
                    }]
                };
            }
            profitChart.update();
        })
        .catch(error => {
            console.error('Error loading profit data:', error);
        });
}

function updateCategoryChart() {
    fetch('reports.php?action=category_profit&format=json')
        .then(response => response.json())
        .then(data => {
            categoryProfitChart.data = {
                labels: data.labels,
                datasets: [{
                    label: 'Profit by Category',
                    data: data.data,
                    backgroundColor: [
                        'rgba(34, 197, 94, 0.8)',
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(251, 146, 60, 0.8)',
                        'rgba(147, 51, 234, 0.8)',
                        'rgba(153, 102, 255, 0.8)',
                        'rgba(255, 159, 64, 0.8)'
                    ],
                    borderWidth: 2
                }]
            };
            categoryProfitChart.update();
        })
        .catch(error => {
            console.error('Error loading category data:', error);
        });
}

function updateDistributionChart() {
    fetch('reports.php?action=profit_distribution&format=json')
        .then(response => response.json())
        .then(data => {
            profitDistributionChart.data = {
                labels: data.labels,
                datasets: [{
                    label: 'Profit Distribution',
                    data: data.data,
                    backgroundColor: [
                        'rgba(34, 197, 94, 0.8)',
                        'rgba(59, 130, 246, 0.8)',
                        'rgba(251, 146, 60, 0.8)',
                        'rgba(147, 51, 234, 0.8)',
                        'rgba(153, 102, 255, 0.8)',
                        'rgba(255, 159, 64, 0.8)'
                    ],
                    borderWidth: 2
                }]
            };
            profitDistributionChart.update();
        })
        .catch(error => {
            console.error('Error loading distribution data:', error);
        });
}

function updateMonthlyChart() {
    fetch('reports.php?action=monthly_comparison&format=json')
        .then(response => response.json())
        .then(data => {
            monthlyComparisonChart.data = {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Revenue',
                        data: data.revenue,
                        backgroundColor: 'rgba(59, 130, 246, 0.8)',
                        borderColor: 'rgb(59, 130, 246)',
                        borderWidth: 1
                    },
                    {
                        label: 'Profit',
                        data: data.profit,
                        backgroundColor: 'rgba(34, 197, 94, 0.8)',
                        borderColor: 'rgb(34, 197, 94)',
                        borderWidth: 1
                    }
                ]
            };
            monthlyComparisonChart.update();
        })
        .catch(error => {
            console.error('Error loading monthly data:', error);
        });
}

function updateChart() {
    updateProfitChart();
}

function downloadChart() {
    const chartType = document.getElementById('chartType').value;
    const url = `reports.php?action=export_chart&chart=profit&chart_type=${chartType}&format=json`;
    
    fetch(url)
        .then(response => response.json())
        .then(data => {
            // Create CSV content
            let csvContent = 'data:text/csv;charset=utf-8;';
            csvContent += '\n';
            
            if (chartType === 'revenue') {
                csvContent += 'Date,Revenue,Profit\n';
                data.labels.forEach((label, index) => {
                    csvContent += `${label},${data.revenue[index]},${data.profit[index]}\n`;
                });
            } else if (chartType === 'margin') {
                csvContent += 'Date,Margin\n';
                data.labels.forEach((label, index) => {
                    csvContent += `${label},${data.margin[index]}%\n`;
                });
            }
            
            // Download the CSV file
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `profit_${chartType}_report_${date('Y-m-d')}.csv`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            
            showToast('Chart exported successfully', 'success');
        })
        .catch(error => {
            console.error('Error exporting chart:', error);
            showToast('Failed to export chart', 'error');
        });
}

function showToast(message, type) {
    // Simple toast notification
    const toast = document.createElement('div');
    toast.className = `px-4 py-2 rounded-lg text-white ${type === 'success' ? 'bg-green-600' : 'bg-red-600'} fixed top-4 right-4 z-50`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        document.body.removeChild(toast);
    }, 3000);
}
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
