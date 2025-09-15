<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect to login if not authenticated
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Management System</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-chart-line"></i> Financials</h2>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <?php 
                        $module = $_GET['module'] ?? 'dashboard';
                        $isActive = function($name) use ($module) { return $module === $name ? 'active' : ''; };
                    ?>
                    <li><a href="?module=dashboard" class="nav-link <?php echo $isActive('dashboard'); ?>" data-module="dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="?module=disbursement" class="nav-link <?php echo $isActive('disbursement'); ?>" data-module="disbursement"><i class="fas fa-money-bill-wave"></i> Disbursement</a></li>
                    <li><a href="?module=budget" class="nav-link <?php echo $isActive('budget'); ?>" data-module="budget"><i class="fas fa-wallet"></i> Budget Management</a></li>
                    <li><a href="?module=collection" class="nav-link <?php echo $isActive('collection'); ?>" data-module="collection"><i class="fas fa-hand-holding-usd"></i> Collection</a></li>
                    <li><a href="?module=ledger" class="nav-link <?php echo $isActive('ledger'); ?>" data-module="ledger"><i class="fas fa-book"></i> General Ledger</a></li>
                    <li><a href="?module=accounts" class="nav-link <?php echo $isActive('accounts'); ?>" data-module="accounts"><i class="fas fa-file-invoice"></i> Accounts Payable/Receivable</a></li>
                    <li><a href="?module=reports" class="nav-link <?php echo $isActive('reports'); ?>" data-module="reports"><i class="fas fa-chart-bar"></i> Reports</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="main-header">
                <div class="header-left">
                    <?php 
                        $names = [
                            'dashboard' => 'Dashboard',
                            'disbursement' => 'Disbursement Management',
                            'budget' => 'Budget Management',
                            'collection' => 'Collection Management',
                            'ledger' => 'General Ledger',
                            'accounts' => 'Accounts Payable/Receivable',
                            'reports' => 'Financial Reports'
                        ];
                        $currentTitle = $names[$module] ?? 'Dashboard';
                    ?>
                    <h1 id="page-title"><?php echo $currentTitle; ?></h1>
                    <nav class="breadcrumb">
                        <span id="breadcrumb"><?php echo $currentTitle; ?></span>
                    </nav>
                </div>
                <div class="header-right">
                    <div class="user-info">
                        <span>Welcome, <?php echo $_SESSION['username'] ?? 'User'; ?></span>
                        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i></a>
                    </div>
                </div>
            </header>

            <div id="main-content">
                <?php
                // Server-side render when ?module= is provided
                // $module already determined above
                $allowed = ['dashboard','disbursement','budget','collection','ledger','accounts','reports'];
                if (in_array($module, $allowed, true)) {
                    $templatePath = __DIR__ . '/templates/' . $module . '.php';
                    if (file_exists($templatePath)) {
                        include $templatePath;
                    } else {
                        echo '<div class="module-content"><p>Module not found.</p></div>';
                    }
                } else {
                ?>
                <div class="loading-content">
                    <div class="loading-spinner"></div>
                    <p>Loading...</p>
                </div>
                <?php } ?>
            </div>
        </main>
    </div>

    <!-- Scripts -->
    <script src="assets/js/utils.js"></script>
    <?php if (!isset($_GET['module'])) { ?>
    <script src="assets/js/module-loader.js"></script>
    <script src="assets/js/dashboard.js"></script>
    <script src="assets/js/disbursement.js"></script>
    <script src="assets/js/budget.js"></script>
    <script src="assets/js/collection.js"></script>
    <script src="assets/js/ledger.js"></script>
    <script src="assets/js/accounts.js"></script>
    <script src="assets/js/reports.js"></script>
    <?php } ?>
</body>
</html>
