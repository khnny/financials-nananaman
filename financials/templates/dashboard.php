<?php
// Dashboard Module - PHP Version
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Get dashboard data from database
try {
    // Financial Summary
    $totalCollections = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM collections");
    $totalDisbursements = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM disbursements");
    $totalReceivable = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM collections WHERE status != 'collected'");
    $totalPayable = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM disbursements WHERE status != 'paid'");
    
    // Budget Status
    $budgetStatus = $db->fetchAll("
        SELECT 
            budget_name,
            allocated_amount,
            COALESCE(SUM(d.amount), 0) as spent_amount,
            (allocated_amount - COALESCE(SUM(d.amount), 0)) as remaining_amount
        FROM budgets b
        LEFT JOIN disbursements d ON b.id = d.budget_id
        WHERE b.status = 'active'
        GROUP BY b.id, budget_name, allocated_amount
    ");
    
    // Recent Transactions
    $recentCollections = $db->fetchAll("
        SELECT 'collection' as type, invoice_number as reference, amount, created_at, 'collected' as status
        FROM collections 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    
    $recentDisbursements = $db->fetchAll("
        SELECT 'disbursement' as type, reference_number as reference, amount, created_at, status
        FROM disbursements 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    
    // Combine and sort recent transactions
    $recentTransactions = array_merge($recentCollections, $recentDisbursements);
    usort($recentTransactions, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    $recentTransactions = array_slice($recentTransactions, 0, 10);
    
    // Monthly Trends (last 6 months)
    $monthlyTrends = $db->fetchAll("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            SUM(CASE WHEN type = 'collection' THEN amount ELSE 0 END) as collections,
            SUM(CASE WHEN type = 'disbursement' THEN amount ELSE 0 END) as disbursements
        FROM (
            SELECT created_at, amount, 'collection' as type FROM collections
            UNION ALL
            SELECT created_at, amount, 'disbursement' as type FROM disbursements
        ) as transactions
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month DESC
    ");
    
} catch (Exception $e) {
    // Fallback to default values if database error
    $totalCollections = ['total' => 0];
    $totalDisbursements = ['total' => 0];
    $totalReceivable = ['total' => 0];
    $totalPayable = ['total' => 0];
    $budgetStatus = [];
    $recentTransactions = [];
    $monthlyTrends = [];
}

// Calculate derived values
$netProfit = $totalCollections['total'] - $totalDisbursements['total'];
$profitMargin = $totalCollections['total'] > 0 ? ($netProfit / $totalCollections['total']) * 100 : 0;
$workingCapital = $totalReceivable['total'] - $totalPayable['total'];
?>

<!-- Dashboard Module Template -->
<div class="module-content">
    <!-- Dashboard Header -->
    <div class="module-header">
        <h2>Financial Dashboard</h2>
        <div class="header-actions">
            <button class="btn btn-secondary" onclick="dashboardModule.customizeDashboard()">
                <i class="fas fa-cog"></i> Customize
            </button>
            <button class="btn btn-primary" onclick="dashboardModule.refreshData()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <button class="btn btn-secondary" onclick="dashboardModule.exportDashboard()">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>

    <!-- KPI Section -->
    <div class="kpi-section">
        <h3>Key Performance Indicators</h3>
        <div class="kpi-grid">
            <div class="kpi-card primary">
                <div class="kpi-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-value" id="total-revenue">₱<?php echo number_format($totalCollections['total'], 2); ?></div>
                    <div class="kpi-label">Total Revenue</div>
                    <div class="kpi-change positive">+12.5% vs last month</div>
                </div>
            </div>
            <div class="kpi-card success">
                <div class="kpi-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-value" id="net-profit">₱<?php echo number_format($netProfit, 2); ?></div>
                    <div class="kpi-label">Net Profit</div>
                    <div class="kpi-change positive">+8.3% vs last month</div>
                </div>
            </div>
            <div class="kpi-card warning">
                <div class="kpi-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-value" id="total-expenses">₱<?php echo number_format($totalDisbursements['total'], 2); ?></div>
                    <div class="kpi-label">Total Expenses</div>
                    <div class="kpi-change negative">+5.2% vs last month</div>
                </div>
            </div>
            <div class="kpi-card info">
                <div class="kpi-icon">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-value" id="profit-margin"><?php echo number_format($profitMargin, 1); ?>%</div>
                    <div class="kpi-label">Profit Margin</div>
                    <div class="kpi-change positive">+2.1% vs last month</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Section -->
    <div class="summary-section">
        <h3>Financial Summary</h3>
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-header">
                    <h4>Cash Flow</h4>
                    <i class="fas fa-coins"></i>
                </div>
                <div class="summary-content">
                    <div class="summary-item">
                        <span class="summary-label">Cash In:</span>
                        <span class="summary-value positive" id="cash-in">₱<?php echo number_format($totalCollections['total'], 2); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Cash Out:</span>
                        <span class="summary-value negative" id="cash-out">₱<?php echo number_format($totalDisbursements['total'], 2); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Net Cash Flow:</span>
                        <span class="summary-value <?php echo $netProfit >= 0 ? 'positive' : 'negative'; ?>" id="net-cash-flow">₱<?php echo number_format($netProfit, 2); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="summary-card">
                <div class="summary-header">
                    <h4>Accounts</h4>
                    <i class="fas fa-file-invoice"></i>
                </div>
                <div class="summary-content">
                    <div class="summary-item">
                        <span class="summary-label">Receivables:</span>
                        <span class="summary-value" id="total-receivables-summary">₱<?php echo number_format($totalReceivable['total'], 2); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Payables:</span>
                        <span class="summary-value" id="total-payables-summary">₱<?php echo number_format($totalPayable['total'], 2); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Working Capital:</span>
                        <span class="summary-value <?php echo $workingCapital >= 0 ? 'positive' : 'negative'; ?>" id="working-capital">₱<?php echo number_format($workingCapital, 2); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="summary-card">
                <div class="summary-header">
                    <h4>Budget Status</h4>
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="summary-content">
                    <?php 
                    $totalAllocated = array_sum(array_column($budgetStatus, 'allocated_amount'));
                    $totalSpent = array_sum(array_column($budgetStatus, 'spent_amount'));
                    $budgetVariance = $totalAllocated - $totalSpent;
                    $budgetUtilization = $totalAllocated > 0 ? ($totalSpent / $totalAllocated) * 100 : 0;
                    ?>
                    <div class="summary-item">
                        <span class="summary-label">Budget Variance:</span>
                        <span class="summary-value <?php echo $budgetVariance >= 0 ? 'positive' : 'negative'; ?>" id="budget-variance">₱<?php echo number_format($budgetVariance, 2); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Utilization:</span>
                        <span class="summary-value" id="budget-utilization"><?php echo number_format($budgetUtilization, 1); ?>%</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Status:</span>
                        <span class="summary-value <?php echo $budgetUtilization > 90 ? 'negative' : 'positive'; ?>" id="budget-status"><?php echo $budgetUtilization > 90 ? 'Over Budget' : 'On Track'; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions-section">
        <h3>Quick Actions</h3>
        <div class="quick-actions-grid">
            <button class="quick-action-btn" onclick="dashboardModule.quickAddExpense()">
                <i class="fas fa-plus-circle"></i>
                <span>Add Expense</span>
            </button>
            <button class="quick-action-btn" onclick="dashboardModule.quickAddRevenue()">
                <i class="fas fa-hand-holding-usd"></i>
                <span>Add Revenue</span>
            </button>
            <button class="quick-action-btn" onclick="dashboardModule.quickGenerateReport()">
                <i class="fas fa-file-alt"></i>
                <span>Generate Report</span>
            </button>
            <button class="quick-action-btn" onclick="dashboardModule.quickBudgetReview()">
                <i class="fas fa-chart-pie"></i>
                <span>Budget Review</span>
            </button>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="recent-transactions-section">
        <h3>Recent Transactions</h3>
        <div class="transactions-list">
            <?php if (empty($recentTransactions)): ?>
                <div class="no-data">
                    <i class="fas fa-inbox"></i>
                    <p>No recent transactions found</p>
                </div>
            <?php else: ?>
                <?php foreach ($recentTransactions as $transaction): ?>
                    <div class="transaction-item">
                        <div class="transaction-icon">
                            <i class="fas fa-<?php echo $transaction['type'] === 'collection' ? 'arrow-down' : 'arrow-up'; ?>"></i>
                        </div>
                        <div class="transaction-details">
                            <div class="transaction-reference"><?php echo htmlspecialchars($transaction['reference']); ?></div>
                            <div class="transaction-date"><?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?></div>
                        </div>
                        <div class="transaction-amount <?php echo $transaction['type'] === 'collection' ? 'positive' : 'negative'; ?>">
                            ₱<?php echo number_format($transaction['amount'], 2); ?>
                        </div>
                        <div class="transaction-status">
                            <span class="status-badge status-<?php echo $transaction['status']; ?>"><?php echo ucfirst($transaction['status']); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Budget Overview -->
    <div class="budget-overview-section">
        <h3>Budget Overview</h3>
        <div class="budget-cards">
            <?php if (empty($budgetStatus)): ?>
                <div class="no-data">
                    <i class="fas fa-wallet"></i>
                    <p>No active budgets found</p>
                </div>
            <?php else: ?>
                <?php foreach ($budgetStatus as $budget): ?>
                    <?php 
                    $utilization = $budget['allocated_amount'] > 0 ? ($budget['spent_amount'] / $budget['allocated_amount']) * 100 : 0;
                    $statusClass = $utilization > 90 ? 'over-budget' : ($utilization > 75 ? 'warning' : 'on-track');
                    ?>
                    <div class="budget-card <?php echo $statusClass; ?>">
                        <div class="budget-header">
                            <h4><?php echo htmlspecialchars($budget['budget_name']); ?></h4>
                            <span class="budget-status"><?php echo $statusClass === 'over-budget' ? 'Over Budget' : ($statusClass === 'warning' ? 'Warning' : 'On Track'); ?></span>
                        </div>
                        <div class="budget-progress">
                            <div class="progress-bar" style="width: <?php echo min($utilization, 100); ?>%"></div>
                        </div>
                        <div class="budget-details">
                            <div class="budget-item">
                                <span class="budget-label">Allocated:</span>
                                <span class="budget-value">₱<?php echo number_format($budget['allocated_amount'], 2); ?></span>
                            </div>
                            <div class="budget-item">
                                <span class="budget-label">Spent:</span>
                                <span class="budget-value">₱<?php echo number_format($budget['spent_amount'], 2); ?></span>
                            </div>
                            <div class="budget-item">
                                <span class="budget-label">Remaining:</span>
                                <span class="budget-value">₱<?php echo number_format($budget['remaining_amount'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Monthly Trends Chart -->
    <div class="trends-section">
        <h3>Monthly Trends</h3>
        <div class="trends-chart">
            <canvas id="monthlyTrendsChart" width="400" height="200"></canvas>
        </div>
    </div>
</div>

<script>
// Initialize dashboard module when this template loads
document.addEventListener('DOMContentLoaded', function() {
    if (typeof dashboardModule === 'undefined') {
        window.dashboardModule = new DashboardModule();
    }
    
    // Initialize monthly trends chart
    const ctx = document.getElementById('monthlyTrendsChart');
    if (ctx) {
        const monthlyData = <?php echo json_encode($monthlyTrends); ?>;
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: monthlyData.map(item => item.month),
                datasets: [{
                    label: 'Collections',
                    data: monthlyData.map(item => item.collections),
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1
                }, {
                    label: 'Disbursements',
                    data: monthlyData.map(item => item.disbursements),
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
