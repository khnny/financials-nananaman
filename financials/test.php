<?php
// Test script to verify system setup
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Test - Financial Management System</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            margin: 0;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .test-item {
            padding: 1rem;
            margin: 0.5rem 0;
            border-radius: 5px;
            border-left: 4px solid #ccc;
        }
        
        .test-pass {
            background: #d4edda;
            border-left-color: #28a745;
        }
        
        .test-fail {
            background: #f8d7da;
            border-left-color: #dc3545;
        }
        
        .test-warning {
            background: #fff3cd;
            border-left-color: #ffc107;
        }
        
        .status {
            font-weight: bold;
            margin-right: 1rem;
        }
        
        .pass { color: #28a745; }
        .fail { color: #dc3545; }
        .warning { color: #856404; }
    </style>
</head>
<body>
    <div class="container">
        <h1>System Test Results</h1>
        
        <?php
        $tests = [];
        
        // Test 1: PHP Version
        $phpVersion = phpversion();
        $phpOk = version_compare($phpVersion, '7.4.0', '>=');
        $tests[] = [
            'name' => 'PHP Version',
            'status' => $phpOk ? 'pass' : 'fail',
            'message' => "PHP {$phpVersion} " . ($phpOk ? '(OK)' : '(Requires 7.4+)')
        ];
        
        // Test 2: MySQL Extension
        $mysqlOk = extension_loaded('pdo_mysql');
        $tests[] = [
            'name' => 'MySQL PDO Extension',
            'status' => $mysqlOk ? 'pass' : 'fail',
            'message' => $mysqlOk ? 'Available' : 'Not available'
        ];
        
        // Test 3: Database Connection
        $dbOk = false;
        $dbMessage = '';
        try {
            $pdo = new PDO("mysql:host=localhost", 'root', '');
            $dbOk = true;
            $dbMessage = 'Connection successful';
        } catch(PDOException $e) {
            $dbMessage = 'Connection failed: ' . $e->getMessage();
        }
        $tests[] = [
            'name' => 'Database Connection',
            'status' => $dbOk ? 'pass' : 'fail',
            'message' => $dbMessage
        ];
        
        // Test 4: File Permissions
        $filesOk = is_writable('.') && is_readable('.');
        $tests[] = [
            'name' => 'File Permissions',
            'status' => $filesOk ? 'pass' : 'warning',
            'message' => $filesOk ? 'Read/Write OK' : 'Check file permissions'
        ];
        
        // Test 5: Required Files
        $requiredFiles = [
            'index.php',
            'login.php',
            'config/database.php',
            'includes/functions.php',
            'assets/css/styles.css',
            'assets/js/utils.js'
        ];
        
        $missingFiles = [];
        foreach($requiredFiles as $file) {
            if(!file_exists($file)) {
                $missingFiles[] = $file;
            }
        }
        
        $filesExist = empty($missingFiles);
        $tests[] = [
            'name' => 'Required Files',
            'status' => $filesExist ? 'pass' : 'fail',
            'message' => $filesExist ? 'All files present' : 'Missing: ' . implode(', ', $missingFiles)
        ];
        
        // Test 6: Database Tables
        $tablesOk = false;
        $tablesMessage = '';
        if($dbOk) {
            try {
                $pdo->exec("USE financial_management");
                $stmt = $pdo->query("SHOW TABLES");
                $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                $expectedTables = ['users', 'disbursements', 'budgets', 'collections', 'journal_entries'];
                $missingTables = array_diff($expectedTables, $tables);
                
                if(empty($missingTables)) {
                    $tablesOk = true;
                    $tablesMessage = 'All tables present (' . count($tables) . ' total)';
                } else {
                    $tablesMessage = 'Missing tables: ' . implode(', ', $missingTables);
                }
            } catch(PDOException $e) {
                $tablesMessage = 'Database error: ' . $e->getMessage();
            }
        } else {
            $tablesMessage = 'Cannot test - database connection failed';
        }
        
        $tests[] = [
            'name' => 'Database Tables',
            'status' => $tablesOk ? 'pass' : 'fail',
            'message' => $tablesMessage
        ];
        
        // Display test results
        foreach($tests as $test) {
            $statusClass = $test['status'];
            $statusText = strtoupper($test['status']);
            echo "<div class='test-item test-{$statusClass}'>";
            echo "<span class='status {$statusClass}'>{$statusText}</span>";
            echo "<strong>{$test['name']}:</strong> {$test['message']}";
            echo "</div>";
        }
        
        // Overall status
        $allPass = array_reduce($tests, function($carry, $test) {
            return $carry && ($test['status'] === 'pass');
        }, true);
        
        echo "<div class='test-item " . ($allPass ? 'test-pass' : 'test-fail') . "'>";
        echo "<span class='status " . ($allPass ? 'pass' : 'fail') . "'>" . ($allPass ? 'PASS' : 'FAIL') . "</span>";
        echo "<strong>Overall Status:</strong> " . ($allPass ? 'System is ready!' : 'Please fix the issues above');
        echo "</div>";
        ?>
        
        <div style="margin-top: 2rem;">
            <a href="install.php" style="background: #007bff; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 5px; margin-right: 1rem;">← Back to Installation</a>
            <a href="login.php" style="background: #28a745; color: white; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 5px;">Go to Login →</a>
        </div>
    </div>
</body>
</html>
