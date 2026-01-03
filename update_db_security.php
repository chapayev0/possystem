<?php
// update_db_security.php
require_once 'config/db_connect.php';

echo "<h1>Updating Database for Security...</h1>";

try {
    // 1. Create Activity Logs Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action VARCHAR(255) NOT NULL,
        details TEXT,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    echo "✅ Activity Logs table created.<br>";

    echo "<h3>Success! Security Database Ready.</h3>";
    echo "<a href='logs.php'>Go to Activity Logs</a>";

} catch (PDOException $e) {
    echo "<h2>Error: " . $e->getMessage() . "</h2>";
}
?>
