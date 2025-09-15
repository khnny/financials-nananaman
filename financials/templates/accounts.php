<?php
// Accounts Payable/Receivable Module - PHP Version
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Get accounts data from database
try {
    // Accounts Receivable
    $totalReceivable = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM collections WHERE status != 'collected'");
    $receivableCount = $db->fetchOne("SELECT COUNT(*) as count FROM collections WHERE status != 'collected'");
    
    // Accounts Payable
    $totalPayable = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM disbursements WHERE status != 'paid'");
    $payableCount = $db->fetchOne("SELECT COUNT(*) as count FROM disbursements WHERE status != 'paid'");
    
    // Aging Analysis - Receivables
    $receivableAging = $db->fetchAll("
        SELECT 
            CASE 
                WHEN DATEDIFF(NOW(), due_date) <= 0 THEN 'Current'
                WHEN DATEDIFF(NOW(), due_date) <= 30 THEN '1-30 days'
                WHEN DATEDIFF(NOW(), due_date) <= 60 THEN '31-60 days'
                WHEN DATEDIFF(NOW(), due_date) <= 90 THEN '61-90 days'
                ELSE 'Over 90 days'
            END as aging_bucket,
            COUNT(*) as count,
            SUM(amount) as total_amount
        FROM collections 
        WHERE status != 'collected'
        GROUP BY aging_bucket
        ORDER BY 
            CASE aging_bucket
                WHEN 'Current' THEN 1
                WHEN '1-30 days' THEN 2
                WHEN '31-60 days' THEN 3
                WHEN '61-90 days' THEN 4
                WHEN 'Over 90 days' THEN 5
            END
    ");
    
    // Aging Analysis - Payables
    $payableAging = $db->fetchAll("
        SELECT 
            CASE 
                WHEN DATEDIFF(NOW(), due_date) <= 0 THEN 'Current'
                WHEN DATEDIFF(NOW(), due_date) <= 30 THEN '1-30 days'
                WHEN DATEDIFF(NOW(), due_date) <= 60 THEN '31-60 days'
                WHEN DATEDIFF(NOW(), due_date) <= 90 THEN '61-90 days'
                ELSE 'Over 90 days'
            END as aging_bucket,
            COUNT(*) as count,
            SUM(amount) as total_amount
        FROM disbursements 
        WHERE status != 'paid'
        GROUP BY aging_bucket
        ORDER BY 
            CASE aging_bucket
                WHEN 'Current' THEN 1
                WHEN '1-30 days' THEN 2
                WHEN '31-60 days' THEN 3
                WHEN '61-90 days' THEN 4
                WHEN 'Over 90 days' THEN 5
            END
    ");
    
    // Recent receivables
    $recentReceivables = $db->fetchAll("
        SELECT c.*, cu.name as customer_name 
        FROM collections c 
        LEFT JOIN customers cu ON c.customer_id = cu.id 
        WHERE c.status != 'collected'
        ORDER BY c.due_date ASC 
        LIMIT 10
    ");
    
    // Recent payables
    $recentPayables = $db->fetchAll("
        SELECT d.*, b.budget_name 
        FROM disbursements d 
        LEFT JOIN budgets b ON d.budget_id = b.id 
        WHERE d.status != 'paid'
        ORDER BY d.due_date ASC 
        LIMIT 10
    ");
    
} catch (Exception $e) {
    // Fallback to default values if database error
    $totalReceivable = ['total' => 0];
    $receivableCount = ['count' => 0];
    $totalPayable = ['total' => 0];
    $payableCount = ['count' => 0];
    $receivableAging = [];
    $payableAging = [];
    $recentReceivables = [];
    $recentPayables = [];
}
?>

<!-- Accounts Payable/Receivable Module Template -->
<div class="module-content" id="accounts-module">
    <div class="module-header">
        <h2>Accounts Payable/Receivable</h2>
        <div class="header-actions">
            <button class="btn btn-secondary" onclick="accountsModule.exportAgingReport()">
                <i class="fas fa-download"></i> Export Aging Report
            </button>
            <button class="btn btn-secondary" onclick="accountsModule.generateReminders()">
                <i class="fas fa-bell"></i> Generate Reminders
            </button>
            <button class="btn btn-primary" onclick="accountsModule.openCreateModal()">
                <i class="fas fa-plus"></i> New Entry
            </button>
        </div>
    </div>

    <!-- Module Tabs -->
    <div class="module-tabs">
        <button class="tab-btn active" data-tab="receivables">Accounts Receivable</button>
        <button class="tab-btn" data-tab="payables">Accounts Payable</button>
        <button class="tab-btn" data-tab="aging">Aging Analysis</button>
    </div>

    <!-- Accounts Receivable Tab -->
    <div class="tab-content active" id="receivables-content">
        <div class="tab-header">
            <h3>Accounts Receivable</h3>
            <div class="tab-stats">
                <div class="stat-item">
                    <span class="stat-label">Total Outstanding:</span>
                    <span class="stat-value">₱<?php echo number_format($totalReceivable['total'], 2); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Number of Accounts:</span>
                    <span class="stat-value"><?php echo $receivableCount['count']; ?></span>
                </div>
            </div>
        </div>

        <div class="accounts-table">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Due Date</th>
                        <th>Days Overdue</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentReceivables as $receivable): ?>
                        <?php
                        $daysOverdue = 0;
                        if ($receivable['due_date']) {
                            $dueDate = new DateTime($receivable['due_date']);
                            $today = new DateTime();
                            if ($today > $dueDate) {
                                $daysOverdue = $today->diff($dueDate)->days;
                            }
                        }
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($receivable['invoice_number']); ?></td>
                            <td><?php echo htmlspecialchars($receivable['customer_name'] ?? 'Unknown'); ?></td>
                            <td>₱<?php echo number_format($receivable['amount'], 2); ?></td>
                            <td><?php echo $receivable['due_date'] ? date('M d, Y', strtotime($receivable['due_date'])) : 'N/A'; ?></td>
                            <td class="<?php echo $daysOverdue > 0 ? 'overdue' : ''; ?>"><?php echo $daysOverdue; ?></td>
                            <td><span class="status-badge status-<?php echo $receivable['status']; ?>"><?php echo ucfirst($receivable['status']); ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="accountsModule.recordPayment(<?php echo $receivable['id']; ?>)">
                                    <i class="fas fa-money-bill"></i>
                                </button>
                                <button class="btn btn-sm btn-secondary" onclick="accountsModule.sendReminder(<?php echo $receivable['id']; ?>)">
                                    <i class="fas fa-bell"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Accounts Payable Tab -->
    <div class="tab-content" id="payables-content">
        <div class="tab-header">
            <h3>Accounts Payable</h3>
            <div class="tab-stats">
                <div class="stat-item">
                    <span class="stat-label">Total Outstanding:</span>
                    <span class="stat-value">₱<?php echo number_format($totalPayable['total'], 2); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Number of Accounts:</span>
                    <span class="stat-value"><?php echo $payableCount['count']; ?></span>
                </div>
            </div>
        </div>

        <div class="accounts-table">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Vendor</th>
                        <th>Amount</th>
                        <th>Due Date</th>
                        <th>Days Overdue</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentPayables as $payable): ?>
                        <?php
                        $daysOverdue = 0;
                        if ($payable['due_date']) {
                            $dueDate = new DateTime($payable['due_date']);
                            $today = new DateTime();
                            if ($today > $dueDate) {
                                $daysOverdue = $today->diff($dueDate)->days;
                            }
                        }
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($payable['reference_number']); ?></td>
                            <td><?php echo htmlspecialchars($payable['vendor_name']); ?></td>
                            <td>₱<?php echo number_format($payable['amount'], 2); ?></td>
                            <td><?php echo $payable['due_date'] ? date('M d, Y', strtotime($payable['due_date'])) : 'N/A'; ?></td>
                            <td class="<?php echo $daysOverdue > 0 ? 'overdue' : ''; ?>"><?php echo $daysOverdue; ?></td>
                            <td><span class="status-badge status-<?php echo $payable['status']; ?>"><?php echo ucfirst($payable['status']); ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="accountsModule.approvePayment(<?php echo $payable['id']; ?>)" <?php echo $payable['status'] !== 'pending' ? 'disabled' : ''; ?>>
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="btn btn-sm btn-success" onclick="accountsModule.payNow(<?php echo $payable['id']; ?>)" <?php echo $payable['status'] !== 'approved' ? 'disabled' : ''; ?>>
                                    <i class="fas fa-dollar-sign"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Aging Analysis Tab -->
    <div class="tab-content" id="aging-content">
        <div class="tab-header">
            <h3>Aging Analysis</h3>
            <div class="aging-summary">
                <div class="aging-summary-item">
                    <span class="aging-label">Total Receivables:</span>
                    <span class="aging-value">₱<?php echo number_format($totalReceivable['total'], 2); ?></span>
                </div>
                <div class="aging-summary-item">
                    <span class="aging-label">Total Payables:</span>
                    <span class="aging-value">₱<?php echo number_format($totalPayable['total'], 2); ?></span>
                </div>
            </div>
        </div>

        <div class="aging-analysis">
            <div class="aging-section">
                <h4>Accounts Receivable Aging</h4>
                <div class="aging-table">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Aging Bucket</th>
                                <th>Count</th>
                                <th>Amount</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($receivableAging as $aging): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($aging['aging_bucket']); ?></td>
                                    <td><?php echo $aging['count']; ?></td>
                                    <td>₱<?php echo number_format($aging['total_amount'], 2); ?></td>
                                    <td><?php echo $totalReceivable['total'] > 0 ? number_format(($aging['total_amount'] / $totalReceivable['total']) * 100, 1) : 0; ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="aging-section">
                <h4>Accounts Payable Aging</h4>
                <div class="aging-table">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Aging Bucket</th>
                                <th>Count</th>
                                <th>Amount</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payableAging as $aging): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($aging['aging_bucket']); ?></td>
                                    <td><?php echo $aging['count']; ?></td>
                                    <td>₱<?php echo number_format($aging['total_amount'], 2); ?></td>
                                    <td><?php echo $totalPayable['total'] > 0 ? number_format(($aging['total_amount'] / $totalPayable['total']) * 100, 1) : 0; ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize accounts module when this template loads
document.addEventListener('DOMContentLoaded', function() {
    if (typeof accountsModule === 'undefined') {
        window.accountsModule = new AccountsModule();
    }
});
</script>
