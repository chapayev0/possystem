<?php
// update_db_users.php
require_once 'config/db_connect.php';

echo "<h1>Updating Database for User Roles...</h1>";

try {
    // 1. Update Users Table Role Enum
    // Note: altering ENUM can be tricky in some SQL versions, but this usually works for MySQL/MariaDB
    $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'cashier', 'stock_manager') DEFAULT 'cashier'");
    echo "✅ User roles updated (admin, cashier, stock_manager).<br>";

    // 2. ensure password length is sufficient for hashes (BCRYPT needs 60 chars)
    $pdo->exec("ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NOT NULL");
    echo "✅ Password column size verified.<br>";
    
    // 3. Create Default Admin if not exists (Securely)
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
    if ($stmt->fetchColumn() == 0) {
        $pass = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (username, password, role) VALUES ('admin', ?, 'admin')")->execute([$pass]);
        echo "✅ Default admin account created (user: admin, pass: admin123).<br>";
    }

    echo "<h3>Success! User System Updated.</h3>";
    echo "<a href='users.php'>Go to User Management</a>";

} catch (PDOException $e) {
    echo "<h2>Error: " . $e->getMessage() . "</h2>";
}
?>
