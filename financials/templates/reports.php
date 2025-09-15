<?php
// Reports Module - PHP Version
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Get reports data from database
try {
    // Financial summary for reports
    $financialSummary = $db->fetchOne("
        SELECT 
            COALESCE(SUM(c.amount), 0) as total_revenue,
            COALESCE(SUM(d.amount), 0) as total_expenses,
            COALESCE(SUM(c.amount), 0) - COALESCE(SUM(d.amount), 0) as net_profit
        FROM collections c, disbursements d
    ");
    
    // Monthly revenue trend
    $monthlyRevenue = $db->fetchAll("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            SUM(amount) as revenue
        FROM collections 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month DESC
    ");
    
    // Monthly expenses trend
    $monthlyExpenses = $db->fetchAll("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            SUM(amount) as expenses
        FROM disbursements 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month DESC
    ");
    
    // Top customers
    $topCustomers = $db->fetchAll("
        SELECT 
            cu.name,
            COUNT(c.id) as collection_count,
            SUM(c.amount) as total_amount
        FROM customers cu
        LEFT JOIN collections c ON cu.id = c.customer_id
        GROUP BY cu.id, cu.name
        ORDER BY total_amount DESC
        LIMIT 10
    ");
    
    // Top vendors
    $topVendors = $db->fetchAll("
        SELECT 
            vendor_name,
            COUNT(*) as payment_count,
            SUM(amount) as total_amount
        FROM disbursements 
        WHERE vendor_name IS NOT NULL AND vendor_name != ''
        GROUP BY vendor_name
        ORDER BY total_amount DESC
        LIMIT 10
    ");
    
} catch (Exception $e) {
    // Fallback to default values if database error
    $financialSummary = ['total_revenue' => 0, 'total_expenses' => 0, 'net_profit' => 0];
    $monthlyRevenue = [];
    $monthlyExpenses = [];
    $topCustomers = [];
    $topVendors = [];
}
?>

<!-- Reports Module Template -->
<div class="module-content" id="reports-module">
    <div class="module-header">
        <h2>Financial Reports</h2>
        <div class="header-actions">
            <button class="btn btn-secondary" onclick="reportsModule.generateReport()">
                <i class="fas fa-file-alt"></i> Generate Report
            </button>
            <button class="btn btn-secondary" onclick="reportsModule.scheduleReport()">
                <i class="fas fa-clock"></i> Schedule Report
            </button>
            <button class="btn btn-secondary" onclick="reportsModule.manageTemplates()">
                <i class="fas fa-cog"></i> Manage Templates
            </button>
        </div>
    </div>

    <!-- Report Categories -->
    <div class="report-categories">
        <div class="category-card" onclick="reportsModule.generateIncomeStatement()">
            <div class="category-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="category-content">
                <h3>Income Statement</h3>
                <p>Revenue, expenses, and profit analysis</p>
            </div>
        </div>
        
        <div class="category-card" onclick="reportsModule.generateBalanceSheet()">
            <div class="category-icon">
                <i class="fas fa-balance-scale"></i>
            </div>
            <div class="category-content">
                <h3>Balance Sheet</h3>
                <p>Assets, liabilities, and equity overview</p>
            </div>
        </div>
        
        <div class="category-card" onclick="reportsModule.generateCashFlow()">
            <div class="category-icon">
                <i class="fas fa-coins"></i>
            </div>
            <div class="category-content">
                <h3>Cash Flow Statement</h3>
                <p>Operating, investing, and financing activities</p>
            </div>
        </div>
        
        <div class="category-card" onclick="reportsModule.generateAgingReport()">
            <div class="category-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="category-content">
                <h3>Aging Report</h3>
                <p>Accounts receivable aging analysis</p>
            </div>
        </div>
        
        <div class="category-card" onclick="reportsModule.generateBudgetVariance()">
            <div class="category-icon">
                <i class="fas fa-chart-pie"></i>
            </div>
            <div class="category-content">
                <h3>Budget Variance</h3>
                <p>Budget vs actual spending analysis</p>
            </div>
        </div>
        
        <div class="category-card" onclick="reportsModule.generateTrialBalance()">
            <div class="category-icon">
                <i class="fas fa-book"></i>
            </div>
            <div class="category-content">
                <h3>Trial Balance</h3>
                <p>Account balances and adjustments</p>
            </div>
        </div>
    </div>

    <!-- Financial Summary -->
    <div class="financial-summary-section">
        <h3>Financial Summary</h3>
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-header">
                    <h4>Total Revenue</h4>
                    <i class="fas fa-arrow-up"></i>
                </div>
                <div class="summary-value">₱<?php echo number_format($financialSummary['total_revenue'], 2); ?></div>
                <div class="summary-trend positive">+12.5% from last month</div>
            </div>
            
            <div class="summary-card">
                <div class="summary-header">
                    <h4>Total Expenses</h4>
                    <i class="fas fa-arrow-down"></i>
                </div>
                <div class="summary-value">₱<?php echo number_format($financialSummary['total_expenses'], 2); ?></div>
                <div class="summary-trend negative">+5.2% from last month</div>
            </div>
            
            <div class="summary-card">
                <div class="summary-header">
                    <h4>Net Profit</h4>
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="summary-value">₱<?php echo number_format($financialSummary['net_profit'], 2); ?></div>
                <div class="summary-trend positive">+8.3% from last month</div>
            </div>
        </div>
    </div>

    <!-- Monthly Trends Chart -->
    <div class="trends-section">
        <h3>Monthly Trends</h3>
        <div class="trends-chart">
            <canvas id="monthlyTrendsChart" width="400" height="200"></canvas>
        </div>
    </div>

    <!-- Top Customers and Vendors -->
    <div class="top-lists-section">
        <div class="top-customers">
            <h3>Top Customers</h3>
            <div class="top-list">
                <?php foreach ($topCustomers as $customer): ?>
                    <div class="list-item">
                        <span class="item-name"><?php echo htmlspecialchars($customer['name']); ?></span>
                        <span class="item-value">₱<?php echo number_format($customer['total_amount'], 2); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="top-vendors">
            <h3>Top Vendors</h3>
            <div class="top-list">
                <?php foreach ($topVendors as $vendor): ?>
                    <div class="list-item">
                        <span class="item-name"><?php echo htmlspecialchars($vendor['vendor_name']); ?></span>
                        <span class="item-value">₱<?php echo number_format($vendor['total_amount'], 2); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Recent Reports -->
    <div class="recent-reports-section">
        <h3>Recent Reports</h3>
        <div class="reports-table">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Report Name</th>
                        <th>Type</th>
                        <th>Generated</th>
                        <th>Status</th>
                        <th>Format</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Monthly Financial Summary</td>
                        <td>Income Statement</td>
                        <td>Dec 15, 2024</td>
                        <td><span class="status-badge status-completed">Completed</span></td>
                        <td>PDF</td>
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="reportsModule.viewReport(1)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-secondary" onclick="reportsModule.downloadReport(1)">
                                <i class="fas fa-download"></i>
                            </button>
                        </td>
                    </tr>
                    <tr>
                        <td>Budget Variance Analysis</td>
                        <td>Budget Report</td>
                        <td>Dec 14, 2024</td>
                        <td><span class="status-badge status-completed">Completed</span></td>
                        <td>Excel</td>
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="reportsModule.viewReport(2)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-secondary" onclick="reportsModule.downloadReport(2)">
                                <i class="fas fa-download"></i>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Initialize reports module when this template loads
document.addEventListener('DOMContentLoaded', function() {
    if (typeof reportsModule === 'undefined') {
        window.reportsModule = new ReportsModule();
    }
    
    // Initialize monthly trends chart
    const ctx = document.getElementById('monthlyTrendsChart');
    if (ctx) {
        const revenueData = <?php echo json_encode($monthlyRevenue); ?>;
        const expensesData = <?php echo json_encode($monthlyExpenses); ?>;
        
        // Merge data by month
        const monthlyData = {};
        revenueData.forEach(item => {
            monthlyData[item.month] = { ...monthlyData[item.month], revenue: item.revenue };
        });
        expensesData.forEach(item => {
            monthlyData[item.month] = { ...monthlyData[item.month], expenses: item.expenses };
        });
        
        const months = Object.keys(monthlyData).sort();
        const revenues = months.map(month => monthlyData[month].revenue || 0);
        const expenses = months.map(month => monthlyData[month].expenses || 0);
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: 'Revenue',
                    data: revenues,
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1
                }, {
                    label: 'Expenses',
                    data: expenses,
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₱' + value.toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ₱' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
