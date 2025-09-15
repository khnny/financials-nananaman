<?php
// Collection Management Module - PHP Version
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Get collection statistics from database
try {
    // Total receivables
    $totalReceivables = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM collections");
    
    // Collected amount
    $collectedAmount = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM collections WHERE status = 'collected'");
    
    // Pending amount
    $pendingAmount = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM collections WHERE status = 'pending'");
    
    // Overdue amount
    $overdueAmount = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM collections WHERE status = 'overdue'");
    
    // Collection rate
    $collectionRate = $totalReceivables['total'] > 0 ? ($collectedAmount['total'] / $totalReceivables['total']) * 100 : 0;
    
    // Recent collections
    $recentCollections = $db->fetchAll("
        SELECT c.*, cu.name as customer_name 
        FROM collections c 
        LEFT JOIN customers cu ON c.customer_id = cu.id 
        ORDER BY c.created_at DESC 
        LIMIT 10
    ");
    
    // Top customers
    $topCustomers = $db->fetchAll("
        SELECT cu.name, SUM(c.amount) as total_amount, COUNT(c.id) as collection_count
        FROM customers cu
        LEFT JOIN collections c ON cu.id = c.customer_id
        GROUP BY cu.id, cu.name
        ORDER BY total_amount DESC
        LIMIT 5
    ");
    
} catch (Exception $e) {
    // Fallback to default values if database error
    $totalReceivables = ['total' => 0];
    $collectedAmount = ['total' => 0];
    $pendingAmount = ['total' => 0];
    $overdueAmount = ['total' => 0];
    $collectionRate = 0;
    $recentCollections = [];
    $topCustomers = [];
}
?>

<!-- Collection Management Module Template -->
<div class="module-content" id="collection-module">
    <div class="module-header">
        <h2>Collection Management</h2>
        <div class="header-actions">
            <button class="btn btn-secondary" onclick="collectionModule.exportCollectionReport()">
                <i class="fas fa-download"></i> Export Report
            </button>
            <button class="btn btn-secondary" onclick="collectionModule.showCollectionAnalysis()">
                <i class="fas fa-chart-bar"></i> Analysis
            </button>
            <button class="btn btn-primary" onclick="collectionModule.openCreateModal()">
                <i class="fas fa-plus"></i> New Collection
            </button>
        </div>
    </div>

    <!-- Collection Statistics -->
    <div class="module-stats" id="collection-stats">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-hand-holding-usd"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="total-receivables">₱<?php echo number_format($totalReceivables['total'], 2); ?></span>
                <span class="stat-label">Total Receivables</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="collected-amount">₱<?php echo number_format($collectedAmount['total'], 2); ?></span>
                <span class="stat-label">Collected</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="pending-amount">₱<?php echo number_format($pendingAmount['total'], 2); ?></span>
                <span class="stat-label">Pending</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="overdue-amount">₱<?php echo number_format($overdueAmount['total'], 2); ?></span>
                <span class="stat-label">Overdue</span>
            </div>
        </div>
    </div>

    <!-- Performance Metrics -->
    <div class="performance-metrics">
        <div class="metric-card">
            <h4>Collection Rate</h4>
            <div class="metric-value"><?php echo number_format($collectionRate, 1); ?>%</div>
            <div class="metric-progress">
                <div class="progress-bar" style="width: <?php echo $collectionRate; ?>%"></div>
            </div>
        </div>
        <div class="metric-card">
            <h4>Days Outstanding</h4>
            <div class="metric-value">45</div>
            <div class="metric-trend positive">↓ 5 days</div>
        </div>
        <div class="metric-card">
            <h4>Overdue Rate</h4>
            <div class="metric-value"><?php echo $totalReceivables['total'] > 0 ? number_format(($overdueAmount['total'] / $totalReceivables['total']) * 100, 1) : 0; ?>%</div>
            <div class="metric-trend negative">↑ 2%</div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="module-filters">
        <div class="filter-row">
            <div class="filter-group">
                <label for="collection-status-filter">Status</label>
                <select id="collection-status-filter" class="form-control">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="partial">Partial</option>
                    <option value="collected">Collected</option>
                    <option value="overdue">Overdue</option>
                    <option value="disputed">Disputed</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="collection-customer-filter">Customer</label>
                <select id="collection-customer-filter" class="form-control">
                    <option value="">All Customers</option>
                    <?php foreach ($topCustomers as $customer): ?>
                        <option value="<?php echo htmlspecialchars($customer['name']); ?>"><?php echo htmlspecialchars($customer['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="collection-search">Search</label>
                <input type="text" id="collection-search" class="form-control" placeholder="Search by invoice or customer...">
            </div>
            <div class="filter-group">
                <label for="min-amount">Min Amount</label>
                <input type="number" id="min-amount" class="form-control" placeholder="0">
            </div>
            <div class="filter-group">
                <label for="max-amount">Max Amount</label>
                <input type="number" id="max-amount" class="form-control" placeholder="∞">
            </div>
            <div class="filter-group">
                <label for="collection-date-filter">Due Date</label>
                <input type="date" id="collection-date-filter" class="form-control">
            </div>
            <div class="filter-group">
                <button class="btn btn-outline" onclick="collectionModule.clearFilters()">
                    <i class="fas fa-times"></i> Clear Filters
                </button>
            </div>
        </div>
    </div>

    <!-- Collections Table -->
    <div class="module-table">
        <table class="data-table" id="collections-table">
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Due Date</th>
                    <th>Days Overdue</th>
                    <th>Status</th>
                    <th>Collected</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="collection-table-body">
                <?php foreach ($recentCollections as $collection): ?>
                    <?php
                    $daysOverdue = 0;
                    if ($collection['due_date']) {
                        $dueDate = new DateTime($collection['due_date']);
                        $today = new DateTime();
                        $daysOverdue = max(0, $today->diff($dueDate)->days);
                        if ($today > $dueDate) {
                            $daysOverdue = $today->diff($dueDate)->days;
                        }
                    }
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($collection['invoice_number']); ?></td>
                        <td><?php echo htmlspecialchars($collection['customer_name'] ?? 'Unknown'); ?></td>
                        <td>₱<?php echo number_format($collection['amount'], 2); ?></td>
                        <td><?php echo $collection['due_date'] ? date('M d, Y', strtotime($collection['due_date'])) : 'N/A'; ?></td>
                        <td><?php echo $daysOverdue; ?></td>
                        <td><span class="status-badge status-<?php echo $collection['status']; ?>"><?php echo ucfirst($collection['status']); ?></span></td>
                        <td>₱<?php echo number_format($collection['collected_amount'] ?? 0, 2); ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary record-payment-btn" data-id="<?php echo $collection['id']; ?>">
                                <i class="fas fa-money-bill"></i>
                            </button>
                            <button class="btn btn-sm btn-outline edit-collection-btn" data-id="<?php echo $collection['id']; ?>">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger delete-collection-btn" data-id="<?php echo $collection['id']; ?>">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination" id="collection-pagination">
        <!-- Pagination will be handled by JavaScript -->
    </div>
</div>

<!-- Collection Analysis Modal -->
<div class="modal-overlay" id="collection-analysis-modal" style="display: none;">
    <div class="modal large-modal">
        <div class="modal-header">
            <h3>Collection Analysis</h3>
            <button class="btn-close" onclick="collectionModule.closeAnalysisModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="analysis-tabs">
                <div class="tab-buttons">
                    <button class="tab-btn active" data-tab="performance">Performance</button>
                    <button class="tab-btn" data-tab="aging">Aging Analysis</button>
                    <button class="tab-btn" data-tab="customers">Customer Analysis</button>
                    <button class="tab-btn" data-tab="forecast">Cash Flow Forecast</button>
                </div>
                
                <div class="tab-content active" id="performance-content">
                    <div class="analysis-grid">
                        <div class="analysis-card">
                            <h4>Collection Rate</h4>
                            <div class="analysis-value" id="analysis-collection-rate"><?php echo number_format($collectionRate, 1); ?>%</div>
                            <div class="analysis-trend positive">↑ 5% from last month</div>
                        </div>
                        <div class="analysis-card">
                            <h4>Days Sales Outstanding</h4>
                            <div class="analysis-value" id="analysis-dso">45 days</div>
                            <div class="analysis-trend positive">↓ 5 days improvement</div>
                        </div>
                        <div class="analysis-card">
                            <h4>Bad Debt Rate</h4>
                            <div class="analysis-value" id="analysis-bad-debt">2.5%</div>
                            <div class="analysis-trend negative">↑ 0.5% increase</div>
                        </div>
                    </div>
                </div>
                
                <div class="tab-content" id="aging-content">
                    <div class="aging-analysis">
                        <h4>Accounts Receivable Aging</h4>
                        <div class="aging-grid">
                            <div class="aging-item">
                                <span class="aging-label">Current (0-30 days)</span>
                                <span class="aging-amount" id="aging-current">₱<?php echo number_format($totalReceivables['total'] * 0.6, 2); ?></span>
                            </div>
                            <div class="aging-item">
                                <span class="aging-label">31-60 days</span>
                                <span class="aging-amount" id="aging-30">₱<?php echo number_format($totalReceivables['total'] * 0.2, 2); ?></span>
                            </div>
                            <div class="aging-item">
                                <span class="aging-label">61-90 days</span>
                                <span class="aging-amount" id="aging-60">₱<?php echo number_format($totalReceivables['total'] * 0.1, 2); ?></span>
                            </div>
                            <div class="aging-item">
                                <span class="aging-label">91+ days</span>
                                <span class="aging-amount" id="aging-90">₱<?php echo number_format($totalReceivables['total'] * 0.05, 2); ?></span>
                            </div>
                            <div class="aging-item">
                                <span class="aging-label">Over 90 days</span>
                                <span class="aging-amount" id="aging-90plus">₱<?php echo number_format($totalReceivables['total'] * 0.05, 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="tab-content" id="customers-content">
                    <div class="customer-analysis">
                        <h4>Top Customers by Collection Amount</h4>
                        <div class="customer-list" id="top-customers-list">
                            <?php foreach ($topCustomers as $customer): ?>
                                <div class="customer-item">
                                    <span class="customer-name"><?php echo htmlspecialchars($customer['name']); ?></span>
                                    <span class="customer-amount">₱<?php echo number_format($customer['total_amount'] ?? 0, 2); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="tab-content" id="forecast-content">
                    <div class="forecast-analysis">
                        <h4>Cash Flow Forecast</h4>
                        <div class="forecast-chart">
                            <p>Forecast chart would be implemented here with Chart.js or similar library</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="collectionModule.exportAnalysis()">Export Analysis</button>
            <button class="btn btn-secondary" onclick="collectionModule.closeAnalysisModal()">Close</button>
        </div>
    </div>
</div>

<!-- Payment Recording Modal -->
<div class="modal-overlay" id="payment-modal" style="display: none;">
    <div class="modal">
        <div class="modal-header">
            <h3>Record Payment</h3>
            <button class="btn-close" onclick="collectionModule.closePaymentModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="payment-form">
                <div class="form-group">
                    <label for="payment-collection">Collection *</label>
                    <select id="payment-collection" class="form-control" required>
                        <option value="">Select Collection</option>
                        <?php foreach ($recentCollections as $collection): ?>
                            <option value="<?php echo $collection['id']; ?>">
                                <?php echo htmlspecialchars($collection['invoice_number'] . ' - ' . ($collection['customer_name'] ?? 'Unknown')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="payment-amount">Amount *</label>
                    <input type="number" id="payment-amount" class="form-control" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="payment-date">Payment Date *</label>
                    <input type="date" id="payment-date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="payment-method">Payment Method *</label>
                    <select id="payment-method" class="form-control" required>
                        <option value="">Select Method</option>
                        <option value="cash">Cash</option>
                        <option value="check">Check</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="credit_card">Credit Card</option>
                        <option value="online">Online Payment</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="payment-reference">Reference Number</label>
                    <input type="text" id="payment-reference" class="form-control" placeholder="Check number, transaction ID, etc.">
                </div>
                <div class="form-group">
                    <label for="payment-notes">Notes</label>
                    <textarea id="payment-notes" class="form-control" rows="3" placeholder="Additional payment notes..."></textarea>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="collectionModule.closePaymentModal()">Cancel</button>
            <button class="btn btn-primary" onclick="collectionModule.savePayment()">
                <i class="fas fa-save"></i> Record Payment
            </button>
        </div>
    </div>
</div>

<!-- Customer Management Modal -->
<div class="modal-overlay" id="customer-modal" style="display: none;">
    <div class="modal">
        <div class="modal-header">
            <h3>Add Customer</h3>
            <button class="btn-close" onclick="collectionModule.closeCustomerModal()">&times;</button>
        </div>
        <div class="modal-body">
            <form id="customer-form">
                <div class="form-group">
                    <label for="customer-name">Customer Name *</label>
                    <input type="text" id="customer-name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="customer-email">Email</label>
                    <input type="email" id="customer-email" class="form-control">
                </div>
                <div class="form-group">
                    <label for="customer-phone">Phone</label>
                    <input type="tel" id="customer-phone" class="form-control">
                </div>
                <div class="form-group">
                    <label for="customer-address">Address</label>
                    <textarea id="customer-address" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label for="customer-credit-limit">Credit Limit</label>
                    <input type="number" id="customer-credit-limit" class="form-control" step="0.01">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="collectionModule.closeCustomerModal()">Cancel</button>
            <button class="btn btn-primary" onclick="collectionModule.saveCustomer()">
                <i class="fas fa-save"></i> Save Customer
            </button>
        </div>
    </div>
</div>

<script>
// Initialize collection module when this template loads
document.addEventListener('DOMContentLoaded', function() {
    if (typeof collectionModule === 'undefined') {
        window.collectionModule = new CollectionModule();
    }
    
    // Set today's date for payment form
    const today = new Date().toISOString().split('T')[0];
    const paymentDateInput = document.getElementById('payment-date');
    if (paymentDateInput) {
        paymentDateInput.value = today;
    }
});
</script>
