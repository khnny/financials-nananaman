<?php
// General Ledger Module - PHP Version
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Get ledger data from database
try {
    // Chart of Accounts
    $chartOfAccounts = $db->fetchAll("
        SELECT * FROM chart_of_accounts 
        ORDER BY account_code, account_name
    ");
    
    // Recent Journal Entries
    $recentEntries = $db->fetchAll("
        SELECT je.*, COUNT(jel.id) as line_count
        FROM journal_entries je
        LEFT JOIN journal_entry_lines jel ON je.id = jel.journal_entry_id
        GROUP BY je.id
        ORDER BY je.entry_date DESC, je.created_at DESC
        LIMIT 20
    ");
    
    // Account Balances
    $accountBalances = $db->fetchAll("
        SELECT 
            coa.account_code,
            coa.account_name,
            coa.account_type,
            COALESCE(SUM(CASE WHEN jel.debit_amount > 0 THEN jel.debit_amount ELSE 0 END), 0) as total_debits,
            COALESCE(SUM(CASE WHEN jel.credit_amount > 0 THEN jel.credit_amount ELSE 0 END), 0) as total_credits,
            (COALESCE(SUM(CASE WHEN jel.debit_amount > 0 THEN jel.debit_amount ELSE 0 END), 0) - 
             COALESCE(SUM(CASE WHEN jel.credit_amount > 0 THEN jel.credit_amount ELSE 0 END), 0)) as balance
        FROM chart_of_accounts coa
        LEFT JOIN journal_entry_lines jel ON coa.id = jel.account_id
        GROUP BY coa.id, coa.account_code, coa.account_name, coa.account_type
        ORDER BY coa.account_code
    ");
    
    // Trial Balance
    $trialBalance = $db->fetchAll("
        SELECT 
            coa.account_code,
            coa.account_name,
            coa.account_type,
            COALESCE(SUM(CASE WHEN jel.debit_amount > 0 THEN jel.debit_amount ELSE 0 END), 0) as total_debits,
            COALESCE(SUM(CASE WHEN jel.credit_amount > 0 THEN jel.credit_amount ELSE 0 END), 0) as total_credits
        FROM chart_of_accounts coa
        LEFT JOIN journal_entry_lines jel ON coa.id = jel.account_id
        GROUP BY coa.id, coa.account_code, coa.account_name, coa.account_type
        HAVING total_debits > 0 OR total_credits > 0
        ORDER BY coa.account_code
    ");
    
    // Calculate totals
    $totalDebits = array_sum(array_column($trialBalance, 'total_debits'));
    $totalCredits = array_sum(array_column($trialBalance, 'total_credits'));
    
} catch (Exception $e) {
    // Fallback to default values if database error
    $chartOfAccounts = [];
    $recentEntries = [];
    $accountBalances = [];
    $trialBalance = [];
    $totalDebits = 0;
    $totalCredits = 0;
}
?>

<!-- General Ledger Module Template -->
<div class="module-content" id="ledger-module">
    <div class="module-header">
        <h2>General Ledger</h2>
        <div class="header-actions">
            <button class="btn btn-secondary" onclick="ledgerModule.exportTrialBalance()">
                <i class="fas fa-download"></i> Export Trial Balance
            </button>
            <button class="btn btn-secondary" onclick="ledgerModule.generateLedgerReport()">
                <i class="fas fa-file-alt"></i> Generate Report
            </button>
            <button class="btn btn-primary" onclick="ledgerModule.openCreateModal()">
                <i class="fas fa-plus"></i> New Entry
            </button>
        </div>
    </div>

    <!-- Module Tabs -->
    <div class="module-tabs">
        <button class="tab-btn active" data-tab="entries">Journal Entries</button>
        <button class="tab-btn" data-tab="accounts">Chart of Accounts</button>
        <button class="tab-btn" data-tab="balances">Account Balances</button>
        <button class="tab-btn" data-tab="trial-balance">Trial Balance</button>
    </div>

    <!-- Journal Entries Tab -->
    <div class="tab-content active" id="entries-content">
        <div class="tab-header">
            <h3>Journal Entries</h3>
            <div class="tab-stats">
                <div class="stat-item">
                    <span class="stat-label">Total Entries:</span>
                    <span class="stat-value"><?php echo count($recentEntries); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">This Month:</span>
                    <span class="stat-value"><?php echo count(array_filter($recentEntries, function($entry) { return date('Y-m', strtotime($entry['entry_date'])) === date('Y-m'); })); ?></span>
                </div>
            </div>
        </div>

        <div class="entries-table">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Entry #</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Reference</th>
                        <th>Lines</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentEntries as $entry): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($entry['entry_number']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($entry['entry_date'])); ?></td>
                            <td><?php echo htmlspecialchars($entry['description']); ?></td>
                            <td><?php echo htmlspecialchars($entry['reference']); ?></td>
                            <td><?php echo $entry['line_count']; ?></td>
                            <td><span class="status-badge status-<?php echo $entry['status']; ?>"><?php echo ucfirst($entry['status']); ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="ledgerModule.viewEntry(<?php echo $entry['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-secondary" onclick="ledgerModule.editEntry(<?php echo $entry['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="ledgerModule.deleteEntry(<?php echo $entry['id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Chart of Accounts Tab -->
    <div class="tab-content" id="accounts-content">
        <div class="tab-header">
            <h3>Chart of Accounts</h3>
            <div class="tab-stats">
                <div class="stat-item">
                    <span class="stat-label">Total Accounts:</span>
                    <span class="stat-value"><?php echo count($chartOfAccounts); ?></span>
                </div>
            </div>
        </div>

        <div class="accounts-table">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Account Code</th>
                        <th>Account Name</th>
                        <th>Type</th>
                        <th>Normal Balance</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chartOfAccounts as $account): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($account['account_code']); ?></td>
                            <td><?php echo htmlspecialchars($account['account_name']); ?></td>
                            <td><?php echo htmlspecialchars($account['account_type']); ?></td>
                            <td><?php echo htmlspecialchars($account['normal_balance']); ?></td>
                            <td><span class="status-badge status-<?php echo $account['status']; ?>"><?php echo ucfirst($account['status']); ?></span></td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="ledgerModule.viewAccount(<?php echo $account['id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-secondary" onclick="ledgerModule.editAccount(<?php echo $account['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Account Balances Tab -->
    <div class="tab-content" id="balances-content">
        <div class="tab-header">
            <h3>Account Balances</h3>
            <div class="tab-stats">
                <div class="stat-item">
                    <span class="stat-label">Total Debits:</span>
                    <span class="stat-value">₱<?php echo number_format($totalDebits, 2); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Total Credits:</span>
                    <span class="stat-value">₱<?php echo number_format($totalCredits, 2); ?></span>
                </div>
            </div>
        </div>

        <div class="balances-table">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Account Code</th>
                        <th>Account Name</th>
                        <th>Type</th>
                        <th>Total Debits</th>
                        <th>Total Credits</th>
                        <th>Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($accountBalances as $balance): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($balance['account_code']); ?></td>
                            <td><?php echo htmlspecialchars($balance['account_name']); ?></td>
                            <td><?php echo htmlspecialchars($balance['account_type']); ?></td>
                            <td>₱<?php echo number_format($balance['total_debits'], 2); ?></td>
                            <td>₱<?php echo number_format($balance['total_credits'], 2); ?></td>
                            <td class="<?php echo $balance['balance'] >= 0 ? 'positive' : 'negative'; ?>">
                                ₱<?php echo number_format($balance['balance'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Trial Balance Tab -->
    <div class="tab-content" id="trial-balance-content">
        <div class="tab-header">
            <h3>Trial Balance</h3>
            <div class="tab-stats">
                <div class="stat-item">
                    <span class="stat-label">Total Debits:</span>
                    <span class="stat-value">₱<?php echo number_format($totalDebits, 2); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Total Credits:</span>
                    <span class="stat-value">₱<?php echo number_format($totalCredits, 2); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Difference:</span>
                    <span class="stat-value <?php echo $totalDebits == $totalCredits ? 'balanced' : 'unbalanced'; ?>">
                        ₱<?php echo number_format($totalDebits - $totalCredits, 2); ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="trial-balance-table">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Account Code</th>
                        <th>Account Name</th>
                        <th>Debit</th>
                        <th>Credit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trialBalance as $balance): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($balance['account_code']); ?></td>
                            <td><?php echo htmlspecialchars($balance['account_name']); ?></td>
                            <td><?php echo $balance['total_debits'] > 0 ? '₱' . number_format($balance['total_debits'], 2) : ''; ?></td>
                            <td><?php echo $balance['total_credits'] > 0 ? '₱' . number_format($balance['total_credits'], 2) : ''; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="2"><strong>Total</strong></td>
                        <td><strong>₱<?php echo number_format($totalDebits, 2); ?></strong></td>
                        <td><strong>₱<?php echo number_format($totalCredits, 2); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
// Initialize ledger module when this template loads
document.addEventListener('DOMContentLoaded', function() {
    if (typeof ledgerModule === 'undefined') {
        window.ledgerModule = new LedgerModule();
    }
});
</script>
