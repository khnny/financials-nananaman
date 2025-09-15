<?php
// Budget Management Module - PHP Version
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Handle create/update/delete via POST for pure-PHP flow
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['__action'] ?? 'create';
        if ($action === 'create') {
            create_budget($_POST);
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            update_budget($id, $_POST);
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            delete_budget($id);
        }
        header('Location: index.php?module=budget&success=1');
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

// Filters (GET)
$filter_name = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter_category = isset($_GET['category']) ? trim($_GET['category']) : '';
$filter_start = isset($_GET['from']) ? trim($_GET['from']) : '';
$filter_end = isset($_GET['to']) ? trim($_GET['to']) : '';

// If editing, fetch record
$editing = null;
if (!empty($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $editing = $db->fetchOne("SELECT * FROM budgets WHERE id = :id", ['id' => $editId]);
}

// Get budget data from database
try {
    // Budget statistics
    $totalBudget = $db->fetchOne("SELECT COALESCE(SUM(allocated_amount), 0) as total FROM budgets WHERE status = 'active'");
    // Align with schema: use budgets.spent_amount instead of joining disbursements
    $totalSpent = $db->fetchOne("SELECT COALESCE(SUM(spent_amount), 0) as total FROM budgets WHERE status = 'active'");
    $remainingBudget = $totalBudget['total'] - $totalSpent['total'];
    $utilizationRate = $totalBudget['total'] > 0 ? ($totalSpent['total'] / $totalBudget['total']) * 100 : 0;
    
    // Active budgets with spending
    // Build filtered query
    $where = ['b.status = :status'];
    $params = ['status' => 'active'];
    if ($filter_name !== '') { $where[] = 'b.budget_name LIKE :q'; $params['q'] = "%{$filter_name}%"; }
    if ($filter_category !== '') { $where[] = 'b.category = :cat'; $params['cat'] = $filter_category; }
    if ($filter_start !== '') { $where[] = 'b.period_start >= :from'; $params['from'] = $filter_start; }
    if ($filter_end !== '') { $where[] = 'b.period_end <= :to'; $params['to'] = $filter_end; }
    $whereSql = implode(' AND ', $where);

    $sql = "
        SELECT 
            b.*,
            b.spent_amount as spent_amount,
            (b.allocated_amount - b.spent_amount) as remaining_amount,
            CASE 
                WHEN b.allocated_amount > 0 THEN (b.spent_amount / b.allocated_amount) * 100
                ELSE 0 
            END as utilization_percentage
        FROM budgets b
        WHERE {$whereSql}
        ORDER BY b.created_at DESC
    ";
    $budgets = $db->fetchAll($sql, $params);
    
    // Budget categories
    $budgetCategories = $db->fetchAll("
        SELECT category, COUNT(*) as count, SUM(allocated_amount) as total_amount
        FROM budgets 
        WHERE status = 'active'
        GROUP BY category
        ORDER BY total_amount DESC
    ");
    
} catch (Exception $e) {
    // Fallback to default values if database error
    $totalBudget = ['total' => 0];
    $totalSpent = ['total' => 0];
    $remainingBudget = 0;
    $utilizationRate = 0;
    $budgets = [];
    $budgetCategories = [];
}
?>

<!-- Budget Management Module Template -->
<div class="module-content" id="budget-module">
    <div class="module-header">
        <h2>Budget Management</h2>
        <div class="header-actions">
            <!-- Create new budget (PHP postback) -->
            <form method="post" style="display:inline-block;" action="index.php">
                <input type="hidden" name="module" value="budget">
                <input type="hidden" name="__action" value="create">
                <div class="form-inline">
                    <input type="text" name="budget_name" placeholder="Budget name" required>
                    <select name="category" required>
                        <option value="">Category</option>
                        <option value="Operations">Operations</option>
                        <option value="Marketing">Marketing</option>
                        <option value="Administrative">Administrative</option>
                        <option value="Capital">Capital</option>
                        <option value="Emergency">Emergency</option>
                    </select>
                    <input type="number" step="0.01" name="allocated_amount" placeholder="Amount" required>
                    <input type="date" name="period_start" required>
                    <input type="date" name="period_end" required>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Budget
                    </button>
                </div>
            </form>
            <!-- Compact filter bar (GET) -->
            <form method="get" style="display:inline-block; margin-left: 12px;" action="index.php">
                <input type="hidden" name="module" value="budget">
                <div class="form-inline">
                    <input type="text" name="q" value="<?php echo htmlspecialchars($filter_name); ?>" placeholder="Budget name">
                    <select name="category">
                        <option value="">All Categories</option>
                        <option value="Operations" <?php echo $filter_category==='Operations'?'selected':''; ?>>Operations</option>
                        <option value="Marketing" <?php echo $filter_category==='Marketing'?'selected':''; ?>>Marketing</option>
                        <option value="Administrative" <?php echo $filter_category==='Administrative'?'selected':''; ?>>Administrative</option>
                        <option value="Capital" <?php echo $filter_category==='Capital'?'selected':''; ?>>Capital</option>
                        <option value="Emergency" <?php echo $filter_category==='Emergency'?'selected':''; ?>>Emergency</option>
                    </select>
                    <input type="date" name="from" value="<?php echo htmlspecialchars($filter_start); ?>">
                    <input type="date" name="to" value="<?php echo htmlspecialchars($filter_end); ?>">
                    <button type="submit" class="btn btn-secondary">
                        <i class="fas fa-filter"></i>
                    </button>
                    <a class="btn btn-outline" href="index.php?module=budget">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($error)) { ?>
    <div class="error-notification">
        <div class="error-content">
            <i class="fas fa-exclamation-triangle"></i>
            <span><?php echo htmlspecialchars($error); ?></span>
        </div>
    </div>
    <?php } elseif (!empty($_GET['success'])) { ?>
    <div class="message-notification success">
        <div class="message-content">
            <i class="fas fa-check-circle"></i>
            <span>Budget saved successfully.</span>
        </div>
    </div>
    <?php } ?>

    <!-- Budget Statistics -->
    <div class="module-stats" id="budget-stats">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-chart-pie"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="total-budget">₱<?php echo number_format($totalBudget['total'], 2); ?></span>
                <span class="stat-label">Total Budget</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="total-spent">₱<?php echo number_format($totalSpent['total'], 2); ?></span>
                <span class="stat-label">Total Spent</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-piggy-bank"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="remaining-budget">₱<?php echo number_format($remainingBudget, 2); ?></span>
                <span class="stat-label">Remaining</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-percentage"></i>
            </div>
            <div class="stat-content">
                <span class="stat-value" id="utilization-rate"><?php echo number_format($utilizationRate, 1); ?>%</span>
                <span class="stat-label">Utilization</span>
            </div>
        </div>
    </div>

    <!-- Budget Categories Overview -->
    <div class="budget-categories-section">
        <h3>Budget Categories</h3>
        <div class="categories-grid">
            <?php foreach ($budgetCategories as $category): ?>
                <div class="category-card">
                    <div class="category-header">
                        <h4><?php echo htmlspecialchars($category['category']); ?></h4>
                        <span class="category-count"><?php echo $category['count']; ?> budgets</span>
                    </div>
                    <div class="category-amount">₱<?php echo number_format($category['total_amount'], 2); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Edit form when requested -->
    <?php if ($editing) { ?>
    <div class="module-card" style="margin-bottom:16px;">
        <h3>Edit Budget</h3>
        <form method="post" action="index.php">
            <input type="hidden" name="module" value="budget">
            <input type="hidden" name="__action" value="update">
            <input type="hidden" name="id" value="<?php echo (int)$editing['id']; ?>">
            <div class="form-inline">
                <input type="text" name="budget_name" value="<?php echo htmlspecialchars($editing['budget_name']); ?>" required>
                <select name="category" required>
                    <?php $cats=['Operations','Marketing','Administrative','Capital','Emergency']; foreach($cats as $c){ ?>
                    <option value="<?php echo $c; ?>" <?php echo $editing['category']===$c?'selected':''; ?>><?php echo $c; ?></option>
                    <?php } ?>
                </select>
                <input type="number" step="0.01" name="allocated_amount" value="<?php echo htmlspecialchars($editing['allocated_amount']); ?>" required>
                <input type="date" name="period_start" value="<?php echo htmlspecialchars($editing['period_start']); ?>" required>
                <input type="date" name="period_end" value="<?php echo htmlspecialchars($editing['period_end']); ?>" required>
                <select name="status">
                    <option value="active" <?php echo $editing['status']==='active'?'selected':''; ?>>Active</option>
                    <option value="inactive" <?php echo $editing['status']==='inactive'?'selected':''; ?>>Inactive</option>
                    <option value="completed" <?php echo $editing['status']==='completed'?'selected':''; ?>>Completed</option>
                </select>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
                <a class="btn btn-secondary" href="index.php?module=budget">Cancel</a>
            </div>
        </form>
    </div>
    <?php } ?>

    <!-- Budget Overview Cards -->
    <div class="budget-overview" id="budget-overview">
        <h3>Active Budgets</h3>
        <div class="budget-cards">
            <?php if (empty($budgets)): ?>
                <div class="no-data">
                    <i class="fas fa-wallet"></i>
                    <p>No active budgets found</p>
                    <button class="btn btn-primary" onclick="budgetModule.openCreateModal()">
                        <i class="fas fa-plus"></i> Create First Budget
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($budgets as $budget): ?>
                    <?php 
                    $statusClass = $budget['utilization_percentage'] > 90 ? 'over-budget' : 
                                  ($budget['utilization_percentage'] > 75 ? 'warning' : 'on-track');
                    ?>
                    <div class="budget-card <?php echo $statusClass; ?>">
                        <div class="budget-header">
                            <h4><?php echo htmlspecialchars($budget['budget_name']); ?></h4>
                            <span class="budget-status">
                                <?php 
                                echo $statusClass === 'over-budget' ? 'Over Budget' : 
                                    ($statusClass === 'warning' ? 'Warning' : 'On Track'); 
                                ?>
                            </span>
                        </div>
                        <div class="budget-category"><?php echo htmlspecialchars($budget['category']); ?></div>
                        <div class="budget-progress">
                            <div class="progress-bar" style="width: <?php echo min($budget['utilization_percentage'], 100); ?>%"></div>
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
                            <div class="budget-item">
                                <span class="budget-label">Utilization:</span>
                                <span class="budget-value"><?php echo number_format($budget['utilization_percentage'], 1); ?>%</span>
                            </div>
                        </div>
                        <div class="budget-period">
                            <span class="period-label">Period:</span>
                            <span class="period-value">
                                <?php echo date('M d', strtotime($budget['period_start'])); ?> - 
                                <?php echo date('M d, Y', strtotime($budget['period_end'])); ?>
                            </span>
                        </div>
                        <div class="budget-actions">
                            <a class="btn btn-sm btn-outline" href="index.php?module=budget&edit=<?php echo (int)$budget['id']; ?>">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <form method="post" action="index.php" style="display:inline-block; margin-left:6px;" onsubmit="return confirm('Delete this budget?');">
                                <input type="hidden" name="module" value="budget">
                                <input type="hidden" name="__action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int)$budget['id']; ?>">
                                <button class="btn btn-sm btn-danger" type="submit">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Budget Performance Chart (optional) -->
    <?php if (!empty($_GET['chart'])) { ?>
    <div class="budget-performance-section">
        <h3>Budget Performance</h3>
        <div class="performance-chart">
            <canvas id="budgetPerformanceChart" width="400" height="200"></canvas>
        </div>
    </div>
    <?php } ?>
</div>

<script>
// Optional chart init only when element exists
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('budgetPerformanceChart');
    if (ctx && typeof Chart !== 'undefined') {
        const budgetData = <?php echo json_encode($budgets); ?>;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: budgetData.map(budget => budget.budget_name),
                datasets: [{
                    data: budgetData.map(budget => budget.spent_amount),
                    backgroundColor: ['#FF6384','#36A2EB','#FFCE56','#4BC0C0','#9966FF','#FF9F40'],
                    borderWidth: 2
                }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    }
});
</script>
