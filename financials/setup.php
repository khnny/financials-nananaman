<?php
// Database setup script
// Run this once to create the database and tables

$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connect to MySQL server (without database)
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read and execute the schema file
    $schema = file_get_contents('database/schema.sql');
    $statements = explode(';', $schema);
    
    foreach($statements as $statement) {
        $statement = trim($statement);
        if(!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    
    echo "Database setup completed successfully!<br>";
    echo "You can now <a href='login.php'>login to the system</a>.<br>";
    echo "Default admin credentials: admin / password<br>";
    
} catch(PDOException $e) {
    echo "Error setting up database: " . $e->getMessage() . "<br>";
    echo "Please make sure XAMPP is running and MySQL is accessible.<br>";
}
?>
