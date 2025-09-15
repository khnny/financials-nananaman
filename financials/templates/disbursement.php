<?php
// Disbursement Module - PHP Version
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Get disbursement data from database
try {
    // Disbursement statistics
    $totalDisbursements = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM disbursements");
    $pendingDisbursements = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM disbursements WHERE status = 'pending'");
    $approvedDisbursements = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM disbursements WHERE status = 'approved'");
    // Align with schema: use 'completed' instead of 'paid'
    $paidDisbursements = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM disbursements WHERE status = 'completed'");
    
    // Recent disbursements
    $recentDisbursements = $db->fetchAll("
        SELECT d.*, b.budget_name 
        FROM disbursements d 
        LEFT JOIN budgets b ON d.budget_id = b.id 
        ORDER BY d.created_at DESC 
        LIMIT 20
    ");
    
    // Vendors/Suppliers
    $vendors = $db->fetchAll("
        SELECT DISTINCT vendor_name, COUNT(*) as payment_count, SUM(amount) as total_amount
        FROM disbursements 
        WHERE vendor_name IS NOT NULL AND vendor_name != ''
        GROUP BY vendor_name
        ORDER BY total_amount DESC
        LIMIT 10
    ");
    
} catch (Exception $e) {
    // Fallback to default values if database error
    $totalDisbursements = ['total' => 0];
    $pendingDisbursements = ['total' => 0];
    $approvedDisbursements = ['total' => 0];
    $paidDisbursements = ['total' => 0];
    $recentDisbursements = [];
    $vendors = [];
}
?>

<!-- Disbursement Module Template -->
<div class="module-content" id="disbursement-module">
    <div class="module-header">
        <h2>Disbursement Management</h2>
        <div class="header-actions">
            <button class="btn btn-secondary" onclick="disbursementModule.exportToCSV()">
                <i class="fas fa-download"></i> Export CSV
            </button>
            <button class="btn btn-secondary" onclick="disbursementModule.exportToJSON()">
                <i class="fas fa-file-code"></i> Export JSON
            </button>
            <button class="btn btn-primary" onclick="disbursementModule.openCreateModal()">
                <i class="fas fa-plus"></i> New Payment
            </button>
        </div>
    </div>

    <!-- Module Statistics -->
    <div class="module-stats" id="disbursement-stats">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="pending-amount">₱<?php echo number_format($pendingDisbursements['total'], 2); ?></span>
                <span class="stat-label">Pending</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="approved-amount">₱<?php echo number_format($approvedDisbursements['total'], 2); ?></span>
                <span class="stat-label">Approved</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="paid-amount">₱<?php echo number_format($paidDisbursements['total'], 2); ?></span>
                <span class="stat-label">Paid</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="total-amount">₱<?php echo number_format($totalDisbursements['total'], 2); ?></span>
                <span class="stat-label">Total</span>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="module-filters">
        <div class="filter-row">
            <div class="filter-group">
                <label for="disbursement-status-filter">Status</label>
                <select id="disbursement-status-filter" class="form-control">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="paid">Paid</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="disbursement-vendor-filter">Vendor</label>
                <select id="disbursement-vendor-filter" class="form-control">
                    <option value="">All Vendors</option>
                    <?php foreach ($vendors as $vendor): ?>
                        <option value="<?php echo htmlspecialchars($vendor['vendor_name']); ?>"><?php echo htmlspecialchars($vendor['vendor_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label for="disbursement-search">Search</label>
                <input type="text" id="disbursement-search" class="form-control" placeholder="Search by reference or vendor...">
            </div>
            <div class="filter-group">
                <label for="disbursement-date-from">From Date</label>
                <input type="date" id="disbursement-date-from" class="form-control">
            </div>
            <div class="filter-group">
                <label for="disbursement-date-to">To Date</label>
                <input type="date" id="disbursement-date-to" class="form-control">
            </div>
        </div>
    </div>

    <!-- Disbursements Table -->
    <div class="module-table">
        <table class="data-table" id="disbursements-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Vendor</th>
                    <th>Amount</th>
                    <th>Category</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Budget</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="disbursements-table-body">
                <?php foreach ($recentDisbursements as $disbursement): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($disbursement['reference_number']); ?></td>
                        <td><?php echo htmlspecialchars($disbursement['vendor_name']); ?></td>
                        <td>₱<?php echo number_format($disbursement['amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars($disbursement['category']); ?></td>
                        <td><?php echo $disbursement['due_date'] ? date('M d, Y', strtotime($disbursement['due_date'])) : 'N/A'; ?></td>
                        <td><span class="status-badge status-<?php echo $disbursement['status']; ?>"><?php echo ucfirst($disbursement['status']); ?></span></td>
                        <td><?php echo htmlspecialchars($disbursement['budget_name'] ?? 'N/A'); ?></td>
                        <td>
                            <div class="quick-actions">
                                <button class="action-btn approve" onclick="disbursementModule.approvePayment(<?php echo $disbursement['id']; ?>)" <?php echo $disbursement['status'] !== 'pending' ? 'disabled' : ''; ?>>
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="action-btn paid" onclick="disbursementModule.markAsPaid(<?php echo $disbursement['id']; ?>)" <?php echo $disbursement['status'] !== 'approved' ? 'disabled' : ''; ?>>
                                    <i class="fas fa-dollar-sign"></i>
                                </button>
                                <button class="action-btn cancel" onclick="disbursementModule.cancelPayment(<?php echo $disbursement['id']; ?>)" <?php echo $disbursement['status'] === 'paid' || $disbursement['status'] === 'cancelled' ? 'disabled' : ''; ?>>
                                    <i class="fas fa-times"></i>
                                </button>
                                <button class="action-btn duplicate" onclick="disbursementModule.duplicatePayment(<?php echo $disbursement['id']; ?>)">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination" id="disbursement-pagination">
        <!-- Pagination will be handled by JavaScript -->
    </div>
</div>

<script>
// Initialize disbursement module when this template loads
document.addEventListener('DOMContentLoaded', function() {
    if (typeof disbursementModule === 'undefined') {
        window.disbursementModule = new DisbursementModule();
    }
});
</script>
