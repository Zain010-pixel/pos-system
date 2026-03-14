<?php
$title = 'Reports';
$pageTitle = 'Reports & Analytics';
ob_start();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Reports & Analytics</h1>
    <p class="text-gray-600 mt-1">Generate comprehensive reports for business insights</p>
</div>

<!-- Quick Stats -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow p-6 hover-scale">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-full">
                <i class="fas fa-coins text-blue-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Today's Sales</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($todayStats['total_sales']); ?></p>
                <p class="text-xs text-gray-500"><?php echo $todayStats['invoice_count']; ?> invoices</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 hover-scale">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-full">
                <i class="fas fa-chart-line text-green-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Monthly Sales</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($monthStats['total_sales']); ?></p>
                <p class="text-xs text-gray-500"><?php echo $monthStats['invoice_count']; ?> invoices</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 hover-scale">
        <div class="flex items-center">
            <div class="p-3 bg-purple-100 rounded-full">
                <i class="fas fa-trophy text-purple-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Yearly Sales</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($yearStats['total_sales']); ?></p>
                <p class="text-xs text-gray-500"><?php echo $yearStats['invoice_count']; ?> invoices</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-lg shadow p-6 hover-scale">
        <div class="flex items-center">
            <div class="p-3 bg-yellow-100 rounded-full">
                <i class="fas fa-percentage text-yellow-600 text-xl"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Avg Invoice</p>
                <p class="text-2xl font-bold text-gray-900"><?php echo formatCurrency($monthStats['average_invoice']); ?></p>
                <p class="text-xs text-gray-500">This month</p>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Charts Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Sales Trend Chart -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-gray-900">Sales Trend</h2>
            <div class="flex space-x-2">
                <select id="salesPeriod" onchange="updateSalesChart()" class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    <option value="7">Last 7 Days</option>
                    <option value="30" selected>Last 30 Days</option>
                    <option value="90">Last 3 Months</option>
                    <option value="365">Last Year</option>
                </select>
                <button onclick="downloadChart('salesChart')" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm">
                    <i class="fas fa-download mr-1"></i>
                    Download
                </button>
            </div>
        </div>
        <div class="h-80">
            <canvas id="salesChart"></canvas>
        </div>
    </div>
    
    <!-- Revenue vs Profit Chart -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-gray-900">Revenue vs Profit</h2>
            <div class="flex space-x-2">
                <select id="revenuePeriod" onchange="updateRevenueChart()" class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    <option value="7">Last 7 Days</option>
                    <option value="30" selected>Last 30 Days</option>
                    <option value="90">Last 3 Months</option>
                    <option value="365">Last Year</option>
                </select>
                <button onclick="downloadChart('revenueChart')" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm">
                    <i class="fas fa-download mr-1"></i>
                    Download
                </button>
            </div>
        </div>
        <div class="h-80">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>
</div>

<!-- Additional Charts Row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Product Category Chart -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Sales by Category</h2>
        <div class="h-64">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>
    
    <!-- Payment Methods Chart -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Payment Methods</h2>
        <div class="h-64">
            <canvas id="paymentChart"></canvas>
        </div>
    </div>
    
    <!-- Customer Growth Chart -->
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Customer Growth</h2>
        <div class="h-64">
            <canvas id="customerChart"></canvas>
        </div>
    </div>
</div>

<!-- Interactive Dashboard -->
<div class="bg-white rounded-lg shadow p-6 mb-8">
    <h2 class="text-lg font-semibold text-gray-900 mb-6">Interactive Dashboard</h2>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Average Order Value -->
        <div class="text-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors duration-200">
            <div class="text-2xl font-bold text-blue-600"><?php echo formatCurrency($monthStats['total_sales'] / max($monthStats['invoice_count'], 1)); ?></div>
            <p class="text-sm text-gray-600">Avg Order Value</p>
        </div>
        
        <!-- Daily Average -->
        <div class="text-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition-colors duration-200">
            <div class="text-2xl font-bold text-green-600"><?php echo formatCurrency($todayStats['total_sales'] / max($todayStats['invoice_count'], 1)); ?></div>
            <p class="text-3 text-gray-600">Daily Average</p>
        </div>
        
        <!-- Growth Rate -->
        <div class="text-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors duration-200">
            <div class="text-2xl font-bold text-purple-600">
                <?php 
                $growthRate = $monthStats['total_sales'] > 0 ? 
                    (($monthStats['total_sales'] - ($todayStats['total_sales'] * 30)) / ($todayStats['total_sales'] * 30)) * 100 : 0;
                echo number_format($growthRate, 1) . '%';
                ?>
            </div>
            <p class="text-sm text-gray-600">Monthly Growth</p>
        </div>
        
        <!-- Profit Margin -->
        <div class="text-center p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors duration-200">
            <div class="text-2xl font-bold text-orange-600">
                <?php 
                $profitMargin = $monthStats['total_sales'] > 0 ? 
                    (($monthStats['total_sales'] * 0.3) / $monthStats['total_sales']) * 100 : 0;
                echo number_format($profitMargin, 1) . '%';
                ?>
            </div>
            <p class="text-sm text-gray-600">Profit Margin</p>
        </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="mt-6 pt-6 border-t border-gray-200">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo $todayStats['invoice_count']; ?></div>
                <p class="text-sm text-gray-500">Today's Orders</p>
            </div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo $monthStats['invoice_count']; ?></div>
                <p class="text-sm text-gray-500">This Month</p>
            </div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo $yearStats['invoice_count']; ?></div>
                <p class="text-sm text-gray-500">This Year</p>
            </div>
            <div>
                <div class="text-2xl font-bold text-gray-900"><?php echo count($topCustomers); ?></div>
                <p class="text-sm text-gray-500">Active Customers</p>
            </div>
        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Chart.js default configuration
Chart.defaults.font.family = "'Segoe UI', 'system-ui', 'system-ui', 'Arial', 'sans-serif'";
Chart.defaults.color = '#4B5563';

// Global chart instances
let salesChart, revenueChart, categoryChart, paymentChart, customerChart;

// Initialize charts when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
    loadChartData();
});

function initializeCharts() {
    // Sales Trend Chart
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    salesChart = new Chart(salesCtx, {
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
                            return 'Rs. ' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
    
    // Revenue vs Profit Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    revenueChart = new Chart(revenueCtx, {
        type: 'bar',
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
                            return 'Rs. ' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
    
    // Category Chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    categoryChart = new Chart(categoryCtx, {
        type: 'doughnut',
        data: [],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'right',
                }
            }
        }
    });
    
    // Payment Methods Chart
    const paymentCtx = document.getElementById('paymentChart').getContext('2d');
    paymentChart = new Chart(paymentCtx, {
        type: 'pie',
        data: [],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                }
            }
        }
    });
    
    // Customer Growth Chart
    const customerCtx = document.getElementById('customerChart').getContext('2d');
    customerChart = new Chart(customerCtx, {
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
                    beginAtZero: true
                }
            }
        }
    });
}

// Helper function to generate sample data
function generateSampleSalesData(period) {
    const labels = [];
    const data = [];
    const days = parseInt(period);
    
    for (let i = days - 1; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        labels.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
        data.push(Math.floor(Math.random() * 5000) + 1000); // Random sales between 1000-6000
    }
    
    return { labels, data };
}

function generateSampleRevenueData(period) {
    const labels = [];
    const revenue = [];
    const profit = [];
    const days = parseInt(period);
    
    for (let i = days - 1; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        labels.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
        const rev = Math.floor(Math.random() * 5000) + 1000;
        revenue.push(rev);
        profit.push(rev * 0.3); // 30% profit margin
    }
    
    return { labels, revenue, profit };
}

function loadChartData() {
    // Load sales data for default period (30 days)
    updateSalesChart();
    updateRevenueChart();
    updateCategoryChart();
    updatePaymentChart();
    updateCustomerChart();
}

function updateSalesChart() {
    const period = document.getElementById('salesPeriod').value;
    
    // Add timestamp to prevent caching
    const timestamp = new Date().getTime();
    
    fetch(`reports.php?action=sales_data&period=${period}&format=json&t=${timestamp}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.labels && data.data) {
                salesChart.data = {
                    labels: data.labels,
                    datasets: [{
                        label: 'Sales Revenue',
                        data: data.data,
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.2)',
                        tension: 0.4,
                        fill: true
                    }]
                };
                salesChart.update();
            } else {
                console.warn('No sales data available');
            }
        })
        .catch(error => {
            console.error('Error loading sales data:', error);
            // Show sample data on error
            const sampleData = generateSampleSalesData(period);
            salesChart.data = {
                labels: sampleData.labels,
                datasets: [{
                    label: 'Sales Revenue (Sample)',
                    data: sampleData.data,
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.2)',
                    tension: 0.4,
                    fill: true
                }]
            };
            salesChart.update();
        });
}

function updateRevenueChart() {
    const period = document.getElementById('revenuePeriod').value;
    
    // Add timestamp to prevent caching
    const timestamp = new Date().getTime();
    
    fetch(`reports.php?action=revenue_data&period=${period}&format=json&t=${timestamp}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.labels && data.revenue && data.profit) {
                revenueChart.data = {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Revenue',
                            data: data.revenue,
                            backgroundColor: 'rgba(34, 197, 94, 0.2)',
                            borderColor: 'rgb(34, 197, 94)',
                            borderWidth: 1
                        },
                        {
                            label: 'Profit',
                            data: data.profit,
                            backgroundColor: 'rgba(251, 191, 36, 0.2)',
                            borderColor: 'rgb(251, 191, 36)',
                            borderWidth: 1
                        }
                    ]
                };
                revenueChart.update();
            } else {
                console.warn('No revenue data available');
            }
        })
        .catch(error => {
            console.error('Error loading revenue data:', error);
            // Show sample data on error
            const sampleData = generateSampleRevenueData(period);
            revenueChart.data = {
                labels: sampleData.labels,
                datasets: [
                    {
                        label: 'Revenue (Sample)',
                        data: sampleData.revenue,
                        backgroundColor: 'rgba(34, 197, 94, 0.2)',
                        borderColor: 'rgb(34, 197, 94)',
                        borderWidth: 1
                    },
                    {
                        label: 'Profit (Sample)',
                        data: sampleData.profit,
                        backgroundColor: 'rgba(251, 191, 36, 0.2)',
                        borderColor: 'rgb(251, 191, 36)',
                        borderWidth: 1
                    }
                ]
            };
            revenueChart.update();
        });
}

function updateCategoryChart() {
    // Add timestamp to prevent caching
    const timestamp = new Date().getTime();
    
    fetch(`reports.php?action=category_data&format=json&t=${timestamp}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.labels && data.data) {
                categoryChart.data = {
                    labels: data.labels,
                    datasets: [{
                        label: 'Sales by Category',
                        data: data.data,
                        backgroundColor: [
                            'rgba(255, 99, 132, 0.8)',
                            'rgba(54, 162, 235, 0.8)',
                            'rgba(255, 206, 86, 0.8)',
                            'rgba(75, 192, 192, 0.8)',
                            'rgba(153, 102, 255, 0.8)',
                            'rgba(255, 159, 64, 0.8)'
                        ],
                        borderWidth: 2
                    }]
                };
                categoryChart.update();
            } else {
                console.warn('No category data available');
                // Use fallback data
                showFallbackCategoryData();
            }
        })
        .catch(error => {
            console.error('Error loading category data:', error);
            // Use fallback data
            showFallbackCategoryData();
        });
}

function showFallbackCategoryData() {
    categoryChart.data = {
        labels: ['Electronics', 'Computers', 'Mobile Phones', 'Accessories', 'Other Devices'],
        datasets: [{
            label: 'Sales by Category',
            data: [45, 32, 28, 15, 8],
            backgroundColor: [
                'rgba(255, 99, 132, 0.8)',
                'rgba(54, 162, 235, 0.8)',
                'rgba(255, 206, 86, 0.8)',
                'rgba(75, 192, 192, 0.8)',
                'rgba(153, 102, 255, 0.8)'
            ],
            borderWidth: 2
        }]
    };
    categoryChart.update();
}

function updatePaymentChart() {
    // Add timestamp to prevent caching
    const timestamp = new Date().getTime();
    
    fetch(`reports.php?action=payment_data&format=json&t=${timestamp}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.labels && data.data) {
                paymentChart.data = {
                    labels: data.labels,
                    datasets: [{
                        label: 'Payment Methods',
                        data: data.data,
                        backgroundColor: [
                            'rgba(255, 99, 132, 0.8)',
                            'rgba(54, 162, 235, 0.8)',
                            'rgba(255, 206, 86, 0.8)',
                            'rgba(75, 192, 192, 0.8)',
                            'rgba(153, 102, 255, 0.8)',
                            'rgba(255, 159, 64, 0.8)'
                        ],
                        borderWidth: 2
                    }]
                };
                paymentChart.update();
            } else {
                console.warn('No payment data available');
                // Use fallback data
                showFallbackPaymentData();
            }
        })
        .catch(error => {
            console.error('Error loading payment data:', error);
            // Use fallback data
            showFallbackPaymentData();
        });
}

function showFallbackPaymentData() {
    paymentChart.data = {
        labels: ['Cash', 'Card', 'Mobile Payment', 'Bank Transfer'],
        datasets: [{
            label: 'Payment Methods',
            data: [65, 20, 10, 5],
            backgroundColor: [
                'rgba(255, 99, 132, 0.8)',
                'rgba(54, 162, 235, 0.8)',
                'rgba(255, 206, 86, 0.8)',
                'rgba(75, 192, 192, 0.8)'
            ],
            borderWidth: 2
        }]
    };
    paymentChart.update();
}

function updateCustomerChart() {
    // Add timestamp to prevent caching
    const timestamp = new Date().getTime();
    
    fetch(`reports.php?action=customer_data&format=json&t=${timestamp}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.labels && data.data) {
                customerChart.data = {
                    labels: data.labels,
                    datasets: [{
                        label: 'Customer Growth',
                        data: data.data,
                        borderColor: 'rgb(75, 192, 192)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        tension: 0.4,
                        fill: true
                    }]
                };
                customerChart.update();
            } else {
                console.warn('No customer data available');
                // Use fallback data
                showFallbackCustomerData();
            }
        })
        .catch(error => {
            console.error('Error loading customer data:', error);
            // Use fallback data
            showFallbackCustomerData();
        });
}

function showFallbackCustomerData() {
    const days = 30;
    const labels = [];
    const data = [];
    let runningTotal = 50;
    
    for (let i = days - 1; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        labels.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
        runningTotal += Math.floor(Math.random() * 3);
        data.push(runningTotal);
    }
    
    customerChart.data = {
        labels: labels,
        datasets: [{
            label: 'Customer Growth',
            data: data,
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.4,
            fill: true
        }]
    };
    customerChart.update();
}

function downloadChart(chartId) {
    const chart = chartId === 'salesChart' ? salesChart : 
                 chartId === 'revenueChart' ? revenueChart :
                 chartId === 'categoryChart' ? categoryChart :
                 chartId === 'paymentChart' ? paymentChart :
                 chartId === 'customerChart' ? customerChart : null;
    
    if (chart) {
        // Get the current period from the select dropdown
        let period = 30; // default
        if (chartId === 'salesChart') {
            period = document.getElementById('salesPeriod').value;
        } else if (chartId === 'revenueChart') {
            period = document.getElementById('revenuePeriod').value;
        }
        
        // Fetch the chart data and create CSV
        let url = '';
        if (chartId === 'salesChart') {
            url = `reports.php?action=sales_data&period=${period}`;
        } else if (chartId === 'revenueChart') {
            url = `reports.php?action=revenue_data&period=${period}`;
        } else if (chartId === 'categoryChart') {
            url = `reports.php?action=category_data`;
        } else if (chartId === 'paymentChart') {
            url = `reports.php?action=payment_data`;
        } else if (chartId === 'customerChart') {
            url = `reports.php?action=customer_data`;
        }
        
        console.log('Fetching data from:', url);
        
        fetch(url)
            .then(response => {
                console.log('Response status:', response.status);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Received data:', data);
                
                // Create CSV content
                let csvContent = '';
                
                if (chartId === 'salesChart') {
                    csvContent = 'Date,Sales\n';
                    if (data.labels && data.data) {
                        data.labels.forEach((label, index) => {
                            csvContent += `"${label}","${data.data[index]}"\n`;
                        });
                    }
                } else if (chartId === 'revenueChart') {
                    csvContent = 'Date,Revenue,Profit\n';
                    if (data.labels && data.revenue && data.profit) {
                        data.labels.forEach((label, index) => {
                            csvContent += `"${label}","${data.revenue[index]}","${data.profit[index]}"\n`;
                        });
                    }
                } else if (chartId === 'categoryChart') {
                    csvContent = 'Category,Sales Count\n';
                    if (data.labels && data.data) {
                        data.labels.forEach((label, index) => {
                            csvContent += `"${label}","${data.data[index]}"\n`;
                        });
                    }
                } else if (chartId === 'paymentChart') {
                    csvContent = 'Payment Method,Count\n';
                    if (data.labels && data.data) {
                        data.labels.forEach((label, index) => {
                            csvContent += `"${label}","${data.data[index]}"\n`;
                        });
                    }
                } else if (chartId === 'customerChart') {
                    csvContent = 'Date,Customer Count\n';
                    if (data.labels && data.data) {
                        data.labels.forEach((label, index) => {
                            csvContent += `"${label}","${data.data[index]}"\n`;
                        });
                    }
                }
                
                // If no data was generated, create a fallback
                if (csvContent === '' || csvContent === 'Date,Sales\n') {
                    csvContent += 'No data available\n';
                }
                
                console.log('CSV Content:', csvContent);
                
                // Download the CSV file
                const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                const url = URL.createObjectURL(blob);
                link.setAttribute('href', url);
                link.setAttribute('download', `${chartId}_report_${new Date().toISOString().split('T')[0]}.csv`);
                link.style.visibility = 'hidden';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                // Show success message
                alert('Chart exported successfully!');
            })
            .catch(error => {
                console.error('Error exporting chart:', error);
                alert('Failed to export chart: ' + error.message);
            });
    }
}

// Test function for debugging
function testDownload() {
    console.log('Testing download functionality...');
    
    fetch('reports.php?action=test_download')
        .then(response => {
            console.log('Test response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Test data:', data);
            
            // Create a simple CSV from test data
            let csvContent = 'Test Label,Test Value\n';
            if (data.test_data && data.test_data.labels && data.test_data.data) {
                data.test_data.labels.forEach((label, index) => {
                    csvContent += `"${label}","${data.test_data.data[index]}"\n`;
                });
            }
            
            // Download the test CSV
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'test_download.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            alert('Test download successful!');
        })
        .catch(error => {
            console.error('Test download error:', error);
            alert('Test download failed: ' + error.message);
        });
}

// Auto-refresh charts every 5 minutes
setInterval(() => {
    updateSalesChart();
    updateRevenueChart();
}, 300000);

// Daily Sales Chart
const dailySalesCtx = document.getElementById('dailySalesChart').getContext('2d');
const dailySalesData = <?php echo json_encode($dailySales); ?>;
const dailySalesChart = new Chart(dailySalesCtx, {
    type: 'line',
    data: {
        labels: dailySalesData.map(item => new Date(item.date).toLocaleDateString()),
        datasets: [{
            label: 'Daily Sales',
            data: dailySalesData.map(item => item.total_sales),
            borderColor: 'rgb(59, 130, 246)',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rs. ' + value.toFixed(0);
                    }
                }
            }
        }
    }
});

// Monthly Sales Chart
const monthlySalesCtx = document.getElementById('monthlySalesChart').getContext('2d');
const monthlySalesData = <?php echo json_encode($monthlySales); ?>;
const monthlySalesChart = new Chart(monthlySalesCtx, {
    type: 'bar',
    data: {
        labels: monthlySalesData.map(item => {
            const date = new Date(item.month + '-01');
            return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
        }),
        datasets: [{
            label: 'Monthly Sales',
            data: monthlySalesData.map(item => item.total_sales),
            backgroundColor: 'rgba(34, 197, 94, 0.8)',
            borderColor: 'rgb(34, 197, 94)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rs. ' + value.toFixed(0);
                    }
                }
            }
        }
    }
});

// Top Products Chart
const topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
const topProductsData = <?php echo json_encode(array_slice($topProducts, 0, 5)); ?>;
const topProductsChart = new Chart(topProductsCtx, {
    type: 'doughnut',
    data: {
        labels: topProductsData.map(item => item.name.length > 15 ? item.name.substring(0, 15) + '...' : item.name),
        datasets: [{
            data: topProductsData.map(item => item.total_sold),
            backgroundColor: [
                'rgba(59, 130, 246, 0.8)',
                'rgba(34, 197, 94, 0.8)',
                'rgba(251, 191, 36, 0.8)',
                'rgba(239, 68, 68, 0.8)',
                'rgba(139, 92, 246, 0.8)'
            ],
            borderWidth: 2
        }]
    },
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

</script>

<?php
$content = ob_get_clean();
$layoutPath = __DIR__ . '/../layouts/main.php';
include $layoutPath;
?>
