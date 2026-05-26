<?php
// ============================================================
// includes/db.php
// Database connection using MySQLi with error handling
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Change to your MySQL username
define('DB_PASS', '');           // Change to your MySQL password
define('DB_NAME', 'splitwise_clone');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("
    <div style='font-family:sans-serif;padding:40px;color:#e53e3e;'>
        <h2>⚠️ Database Connection Failed</h2>
        <p>" . $conn->connect_error . "</p>
        <p>Please check your XAMPP MySQL service and credentials in <code>includes/db.php</code></p>
    </div>
    ");
}

// Set charset for proper UTF-8 support
$conn->set_charset("utf8mb4");
?>
