<?php
// update_db_checkout.php
require_once 'config/db_connect.php';

echo "<h1>Updating Database for Enhanced Checkout...</h1>";

try {
    // 1. Update Orders Table
    $columns = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN);

    $alters = [];
    if (!in_array('status', $columns)) $alters[] = "ADD COLUMN status ENUM('pending', 'completed', 'parked') DEFAULT 'completed' AFTER total_amount";
    if (!in_array('discount_amount', $columns)) $alters[] = "ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0.00 AFTER tax_amount";
    if (!in_array('customer_email', $columns)) $alters[] = "ADD COLUMN customer_email VARCHAR(100) AFTER user_id";

    if (!empty($alters)) {
        $pdo->exec("ALTER TABLE orders " . implode(", ", $alters));
        echo "✅ Orders table updated.<br>";
    } else {
        echo "✅ Orders table already up to date.<br>";
    }

    // 2. Create Order Payments Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT,
        payment_method VARCHAR(50),
        amount DECIMAL(10, 2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    )");
    echo "✅ Order Payments table created.<br>";

    echo "<h3>Success! Database ready for Enhanced Checkout.</h3>";
    echo "<a href='pos.php'>Back to POS</a>";

} catch (PDOException $e) {
    echo "<h2>Error: " . $e->getMessage() . "</h2>";
}
?>
