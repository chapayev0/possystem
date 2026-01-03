<?php
// update_db_reports.php
require_once 'config/db_connect.php';

echo "<h1>Updating Database for Analytics...</h1>";

try {
    // 1. Update Products Table for Cost Price (Profit Analysis)
    $columns = $pdo->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('cost_price', $columns)) {
        $pdo->exec("ALTER TABLE products ADD COLUMN cost_price DECIMAL(10, 2) DEFAULT 0.00 AFTER price");
        echo "✅ Column 'cost_price' added to products.<br>";
    } else {
        echo "✅ Products table already has cost_price.<br>";
    }

    echo "<h3>Success! Analytics Database Ready.</h3>";
    echo "<a href='reports.php'>Go to Reports</a>";

} catch (PDOException $e) {
    echo "<h2>Error: " . $e->getMessage() . "</h2>";
}
?>
