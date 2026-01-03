<?php
// repair_db.php
require_once 'config/db_connect.php';

echo "<h1>System Database Repair</h1>";
echo "<p>Checking and repairing all database tables...</p>";

try {
    // 1. Settings Table (Tax & Config)
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(50) NOT NULL UNIQUE,
        setting_value TEXT
    )");
    echo "✅ Settings table checked.<br>";
    
    // Seed Tax Rate
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE setting_key = ?");
    $stmt->execute(['tax_rate']);
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('tax_rate', '10')");
        echo "✅ Default tax_rate (10%) seeded.<br>";
    }

    // 2. Suppliers Table (Inventory)
    $pdo->exec("CREATE TABLE IF NOT EXISTS suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        contact_name VARCHAR(100),
        email VARCHAR(100),
        phone VARCHAR(50),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "✅ Suppliers table checked.<br>";

    // 3. Order Payments Table (Enhanced Checkout)
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT,
        payment_method VARCHAR(50),
        amount DECIMAL(10, 2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        -- Foreign Key added later to be safe
    )");
    echo "✅ Order Payments table checked.<br>";

    // 4. Update Products Table
    $pCols = $pdo->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN);
    $alters = [];
    if (!in_array('sku', $pCols)) $alters[] = "ADD COLUMN sku VARCHAR(50) UNIQUE AFTER id";
    if (!in_array('barcode', $pCols)) $alters[] = "ADD COLUMN barcode VARCHAR(100) UNIQUE AFTER sku";
    if (!in_array('low_stock_threshold', $pCols)) $alters[] = "ADD COLUMN low_stock_threshold INT DEFAULT 10 AFTER stock";
    if (!in_array('supplier_id', $pCols)) $alters[] = "ADD COLUMN supplier_id INT AFTER category_id";
    if (!in_array('parent_id', $pCols)) $alters[] = "ADD COLUMN parent_id INT DEFAULT NULL AFTER id";
    if (!in_array('variant_name', $pCols)) $alters[] = "ADD COLUMN variant_name VARCHAR(100) AFTER name";
    
    if (!empty($alters)) {
        $pdo->exec("ALTER TABLE products " . implode(", ", $alters));
        echo "✅ Products table schema updated.<br>";
    } else {
        echo "✅ Products table schema correct.<br>";
    }

    // 5. Update Orders Table
    $oCols = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN);
    $oAlters = [];
    if (!in_array('subtotal', $oCols)) $oAlters[] = "ADD COLUMN subtotal DECIMAL(10, 2) AFTER user_id";
    if (!in_array('tax_amount', $oCols)) $oAlters[] = "ADD COLUMN tax_amount DECIMAL(10, 2) AFTER subtotal";
    if (!in_array('status', $oCols)) $oAlters[] = "ADD COLUMN status ENUM('pending', 'completed', 'parked') DEFAULT 'completed' AFTER total_amount";
    if (!in_array('discount_amount', $oCols)) $oAlters[] = "ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0.00 AFTER tax_amount";
    if (!in_array('customer_email', $oCols)) $oAlters[] = "ADD COLUMN customer_email VARCHAR(100) AFTER user_id";

    if (!empty($oAlters)) {
        $pdo->exec("ALTER TABLE orders " . implode(", ", $oAlters));
        echo "✅ Orders table schema updated.<br>";
    } else {
        echo "✅ Orders table schema correct.<br>";
    }

    echo "<h3>Database Repair Complete!</h3>";
    echo "<a href='pos.php'>Return to POS</a>";

} catch (PDOException $e) {
    echo "<h2>Error: " . $e->getMessage() . "</h2>";
}
?>
