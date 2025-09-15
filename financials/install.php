<?php
// Installation script for Financial Management System
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - Financial Management System</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .header h1 {
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .step {
            background: #f8f9fa;
            padding: 1.5rem;
            margin: 1rem 0;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        
        .step h3 {
            color: #333;
            margin-top: 0;
        }
        
        .step code {
            background: #e9ecef;
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        
        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 0.5rem 0.5rem 0.5rem 0;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
        }
        
        .success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
        }
        
        .checklist {
            list-style: none;
            padding: 0;
        }
        
        .checklist li {
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }
        
        .checklist li:before {
            content: "✓ ";
            color: #28a745;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-chart-line"></i> Financial Management System</h1>
            <p>Installation Guide</p>
        </div>
        
        <div class="warning">
            <strong>⚠️ Important:</strong> Make sure XAMPP is running before proceeding with the installation.
        </div>
        
        <div class="step">
            <h3>Step 1: Verify XAMPP Installation</h3>
            <p>Ensure XAMPP is installed and running:</p>
            <ul class="checklist">
                <li>Apache service is running</li>
                <li>MySQL service is running</li>
                <li>PHP is working (check <code>http://localhost/dashboard/</code>)</li>
            </ul>
        </div>
        
        <div class="step">
            <h3>Step 2: Database Setup</h3>
            <p>Click the button below to create the database and tables:</p>
            <a href="setup.php" class="btn">Setup Database</a>
            <p><small>This will create the <code>financial_management</code> database and all required tables.</small></p>
        </div>
        
        <div class="step">
            <h3>Step 3: Access the System</h3>
            <p>Once the database is set up, you can access the system:</p>
            <a href="login.php" class="btn">Go to Login</a>
            <p><small>Default credentials: <strong>admin</strong> / <strong>password</strong></p>
        </div>
        
        <div class="step">
            <h3>System Requirements</h3>
            <ul>
                <li>XAMPP (Apache + MySQL + PHP)</li>
                <li>PHP 7.4 or higher</li>
                <li>MySQL 5.7 or higher</li>
                <li>Modern web browser</li>
            </ul>
        </div>
        
        <div class="step">
            <h3>Project Structure</h3>
            <p>The system is organized as follows:</p>
            <ul>
                <li><code>index.php</code> - Main application</li>
                <li><code>login.php</code> - Login page</li>
                <li><code>api/</code> - PHP API endpoints</li>
                <li><code>assets/</code> - CSS and JavaScript files</li>
                <li><code>templates/</code> - HTML templates</li>
                <li><code>config/</code> - Database configuration</li>
                <li><code>database/</code> - Database schema</li>
            </ul>
        </div>
        
        <div class="success">
            <strong>🎉 Installation Complete!</strong><br>
            Your Financial Management System is ready to use. Remember to change the default admin password after first login.
        </div>
    </div>
</body>
</html>
