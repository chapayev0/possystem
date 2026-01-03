<?php
// update_db_inventory.php
require_once 'config/db_connect.php';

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
    echo "Suppliers table created.<br>";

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
        echo "Products table updated with new columns.<br>";
    }

    // Add Foreign Keys separately to avoid errors if they exist or if table creation failed
    // (Simple check: try/catch for FKs is often easier in casual scripts, or check constraint_name)
    // We'll trust the execution order for now, or just suppress errors for FKs if they exist.
    
    // Attempting FKs
    try {
        $pdo->exec("ALTER TABLE products ADD FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL");
        echo "FK supplier_id added.<br>";
    } catch (Exception $e) { /* Ignore if exists */ }

    try {
        $pdo->exec("ALTER TABLE products ADD FOREIGN KEY (parent_id) REFERENCES products(id) ON DELETE CASCADE");
        echo "FK parent_id added.<br>";
    } catch (Exception $e) { /* Ignore if exists */ }


    echo "Database schema update for Advanced Inventory completed.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
