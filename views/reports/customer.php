<?php
$title = 'Customer Report';
$pageTitle = 'Customer Report';
ob_start();
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Customer Report</h1>
        <p class="text-gray-600 mt-1">Customer insights and purchasing patterns</p>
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
            <p class="text-sm text-gray-600 mt-1">Select time range for customer analysis</p>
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

<!-- Customer Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-blue-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-users text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Customers</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $totalCustomers; ?></p>
                <p class="text-xs text-gray-500">Registered users</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-green-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-shopping-cart text-green-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Active Customers</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo $activeCustomers; ?></p>
                <p class="text-xs text-gray-500">With purchases</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-purple-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-coins text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Spent</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($totalSpent); ?></p>
                <p class="text-xs text-gray-500">All customers</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 border-l-4 border-orange-500 hover:shadow-lg transition-shadow">
        <div class="flex items-center">
            <div class="p-3 bg-orange-100 rounded-full">
                <i class="fas fa-chart-line text-orange-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Avg Spending</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($avgSpending); ?></p>
                <p class="text-xs text-gray-500">Per customer</p>
            </div>
        </div>
    </div>
</div>

<!-- Customer Growth Chart -->
<div class="bg-white rounded-lg shadow p-6 mb-8">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Customer Growth Trend</h2>
    <div class="h-80">
        <canvas id="customerGrowthChart"></canvas>
    </div>
</div>

<!-- Top Customers and New Customers -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
    <!-- Top Customers -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Top Customers by Spending</h2>
        <div class="space-y-3">
            <?php if (!empty($topCustomers)): ?>
                <?php foreach (array_slice($topCustomers, 0, 5) as $index => $customer): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors duration-150">
                        <div class="flex items-center">
                            <span class="w-8 h-8 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-sm font-bold">
                                <?php echo $index + 1; ?>
                            </span>
                            <div class="ml-3">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($customer['name']); ?></div>
                                <div class="text-xs text-gray-500"><?php echo $customer['invoice_count']; ?> purchases</div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm font-bold text-gray-900"><?php echo formatCurrency($customer['total_spent']); ?></div>
                            <div class="text-xs text-gray-500">Total spent</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-users text-4xl mb-3"></i>
                    <p>No customer data available</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- New Customers -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Recent New Customers</h2>
        <div class="space-y-3">
            <?php if (!empty($newCustomers)): ?>
                <?php foreach (array_slice($newCustomers, 0, 5) as $customer): ?>
                    <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors duration-150">
                        <div class="flex items-center">
                            <div class="w-8 h-8 bg-green-100 text-green-600 rounded-full flex items-center justify-center">
                                <i class="fas fa-user-plus text-sm"></i>
                            </div>
                            <div class="ml-3">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($customer['name']); ?></div>
                                <div class="text-xs text-gray-500">Joined <?php echo formatDate($customer['created_at'], 'M j, Y'); ?></div>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></div>
                            <div class="text-xs text-gray-500"><?php echo htmlspecialchars($customer['email'] ?? 'N/A'); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-user-plus text-4xl mb-3"></i>
                    <p>No new customers recently</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Customer Distribution -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    <!-- Spending Categories -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Spending Categories</h2>
        <div class="space-y-4">
            <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-green-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">High Spenders (>Rs10,000)</span>
                </div>
                <span class="text-sm font-bold text-green-600"><?php echo $highSpenders; ?></span>
            </div>
            <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-blue-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Medium Spenders (Rs1,000-10,000)</span>
                </div>
                <span class="text-sm font-bold text-blue-600"><?php echo $mediumSpenders; ?></span>
            </div>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-gray-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Low Spenders (<Rs1,000)</span>
                </div>
                <span class="text-sm font-bold text-gray-600"><?php echo $lowSpenders; ?></span>
            </div>
        </div>
    </div>
    
    <!-- Purchase Frequency -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Purchase Frequency</h2>
        <div class="space-y-4">
            <div class="flex items-center justify-between p-3 bg-purple-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-purple-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Frequent (>10 purchases)</span>
                </div>
                <span class="text-sm font-bold text-purple-600"><?php echo $frequentBuyers; ?></span>
            </div>
            <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-blue-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Regular (3-10 purchases)</span>
                </div>
                <span class="text-sm font-bold text-blue-600"><?php echo $regularBuyers; ?></span>
            </div>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-gray-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Occasional (<3 purchases)</span>
                </div>
                <span class="text-sm font-bold text-gray-600"><?php echo $occasionalBuyers; ?></span>
            </div>
        </div>
    </div>
    
    <!-- Customer Status -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Customer Status</h2>
        <div class="space-y-4">
            <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-green-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Active</span>
                </div>
                <span class="text-sm font-bold text-green-600"><?php echo $activeCustomers; ?></span>
            </div>
            <div class="flex items-center justify-between p-3 bg-yellow-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-yellow-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">Inactive (30+ days)</span>
                </div>
                <span class="text-sm font-bold text-yellow-600"><?php echo $inactiveCustomers; ?></span>
            </div>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                <div class="flex items-center">
                    <div class="w-3 h-3 bg-gray-500 rounded-full mr-3"></div>
                    <span class="text-sm font-medium text-gray-900">New (7 days)</span>
                </div>
                <span class="text-sm font-bold text-gray-600"><?php echo $newCustomersCount; ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Customers Table -->
<div class="bg-white rounded-lg shadow overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-lg font-semibold text-gray-900">Customer Details</h2>
        <p class="text-sm text-gray-600 mt-1">Complete customer database with analytics</p>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Join Date</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Purchases</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Spent</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Avg Order</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($allCustomers)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-users text-4xl mb-3"></i>
                            <p class="text-lg">No customers found</p>
                            <p class="text-sm">Start making sales to see customer data</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($allCustomers as $customer): ?>
                        <?php 
                        $totalSpent = $customer['total_spent'] ?? 0;
                        $invoiceCount = $customer['invoice_count'] ?? 0;
                        $avgOrder = $invoiceCount > 0 ? $totalSpent / $invoiceCount : 0;
                        $daysSinceJoin = (time() - strtotime($customer['created_at'])) / (60 * 60 * 24);
                        $status = $daysSinceJoin > 30 ? 'Inactive' : ($daysSinceJoin < 7 ? 'New' : 'Active');
                        ?>
                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($customer['name']); ?></div>
                                <div class="text-xs text-gray-500">ID: <?php echo $customer['id']; ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <div><?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></div>
                                <div class="text-xs"><?php echo htmlspecialchars($customer['email'] ?? 'N/A'); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo formatDate($customer['created_at'], 'M j, Y'); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                <?php echo $invoiceCount; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                <?php echo formatCurrency($totalSpent); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <?php echo formatCurrency($avgOrder); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status === 'Active' ? 'bg-green-100 text-green-800' : ($status === 'Inactive' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800'); ?>">
                                    <?php echo $status; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="viewCustomer(<?php echo $customer['id']; ?>)" class="text-blue-600 hover:text-blue-900 mr-2">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="emailCustomer('<?php echo htmlspecialchars($customer['email'] ?? ''); ?>')" class="text-gray-600 hover:text-gray-900">
                                    <i class="fas fa-envelope"></i>
                                </button>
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
                    <span>Showing <?php echo (($page - 1) * 10) + 1; ?> to <?php echo min($page * 10, $total); ?> of <?php echo $total; ?> customers</span>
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
// Customer Growth Chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('customerGrowthChart').getContext('2d');
    
    // Sample data - replace with actual data from your database
    const growthData = <?php echo json_encode($growthData ?? []); ?>;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: growthData.map(item => item.date),
            datasets: [{
                label: 'New Customers',
                data: growthData.map(item => item.count),
                borderColor: 'rgb(59, 130, 246)',
                backgroundColor: 'rgba(59, 130, 246, 0.2)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
});

function viewCustomer(id) {
    window.open(`customers.php?action=view&id=${id}`, '_blank');
}

function emailCustomer(email) {
    if (email && email !== 'N/A') {
        window.location.href = `mailto:${email}`;
    } else {
        alert('No email address available for this customer');
    }
}
</script>

<?php
$content = ob_get_clean();
include 'views/layouts/main.php';
?>
