<?php
// setup_inventory_db.php
// This script is designed to be run from the browser to ensure database connectivity.
require_once 'config/db_connect.php';

echo "<h1>Updating Database for Advanced Inventory...</h1>";

try {
    // 1. Create Suppliers Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        contact_name VARCHAR(100),
        email VARCHAR(100),
        phone VARCHAR(50),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "✅ Suppliers table created.<br>";

    // 2. Update Products Table
    $columns = $pdo->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN);

    $alterations = [];
    if (!in_array('sku', $columns)) $alterations[] = "ADD COLUMN sku VARCHAR(50) UNIQUE AFTER id";
    if (!in_array('barcode', $columns)) $alterations[] = "ADD COLUMN barcode VARCHAR(100) UNIQUE AFTER sku";
    if (!in_array('low_stock_threshold', $columns)) $alterations[] = "ADD COLUMN low_stock_threshold INT DEFAULT 10 AFTER stock";
    if (!in_array('supplier_id', $columns)) $alterations[] = "ADD COLUMN supplier_id INT AFTER category_id";
    if (!in_array('parent_id', $columns)) $alterations[] = "ADD COLUMN parent_id INT DEFAULT NULL AFTER id";
    if (!in_array('variant_name', $columns)) $alterations[] = "ADD COLUMN variant_name VARCHAR(100) AFTER name";

    if (!empty($alterations)) {
        $sql = "ALTER TABLE products " . implode(", ", $alterations);
        $pdo->exec($sql);
        echo "✅ Products table updated with new columns.<br>";
    } else {
        echo "✅ Products table already has required columns.<br>";
    }

    // Add Foreign Keys responsibly
    try {
        $pdo->exec("ALTER TABLE products ADD FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL");
        echo "✅ FK supplier_id added.<br>";
    } catch (Exception $e) { 
        echo "ℹ️ FK supplier_id might already exist (Skipped).<br>";
    }

    try {
        $pdo->exec("ALTER TABLE products ADD FOREIGN KEY (parent_id) REFERENCES products(id) ON DELETE CASCADE");
        echo "✅ FK parent_id added.<br>";
    } catch (Exception $e) { 
        echo "ℹ️ FK parent_id might already exist (Skipped).<br>";
    }

    echo "<h3>Success! The database is ready.</h3>";
    echo "<a href='inventory.php'>Go back to Inventory</a>";

} catch (PDOException $e) {
    echo "<h2>Error: " . $e->getMessage() . "</h2>";
}
?>
