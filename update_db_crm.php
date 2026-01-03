<?php
// update_db_crm.php
require_once 'config/db_connect.php';

echo "<h1>Updating Database for CRM...</h1>";

try {
    // 1. Create Customers Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(50),
        points INT DEFAULT 0,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "✅ Customers table created.<br>";

    // 2. Update Orders Table
    $columns = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN);
    
    // Add customer_id if not exists
    if (!in_array('customer_id', $columns)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN customer_id INT AFTER user_id");
        echo "✅ Column 'customer_id' added to orders.<br>";
        
        // Add FK safely
        try {
            $pdo->exec("ALTER TABLE orders ADD FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL");
            echo "✅ FK customer_id added.<br>";
        } catch (Exception $e) { /* Ignore */ }
    } else {
        echo "✅ Orders table already has customer_id.<br>";
    }

    echo "<h3>Success! CRM Database Ready.</h3>";
    echo "<a href='pos.php'>Back to POS</a>";

} catch (PDOException $e) {
    echo "<h2>Error: " . $e->getMessage() . "</h2>";
}
?>
