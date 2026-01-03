<?php
// update_db_tax.php
require_once 'config/db_connect.php';

try {
    // 1. Create Settings Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(50) NOT NULL UNIQUE,
        setting_value TEXT
    )");
    echo "Settings table created or already exists.<br>";

    // Seed Tax Rate if not exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE setting_key = ?");
    $stmt->execute(['tax_rate']);
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
        $stmt->execute(['tax_rate', '10']); // Default 10%
        echo "Default tax_rate set to 10.<br>";
    }

    // 2. Update Orders Table
    // Check if columns exist first to avoid errors on re-run
    $columns = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array('subtotal', $columns)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN subtotal DECIMAL(10, 2) AFTER user_id");
        echo "Column 'subtotal' added to orders.<br>";
    }

    if (!in_array('tax_amount', $columns)) {
        $pdo->exec("ALTER TABLE orders ADD COLUMN tax_amount DECIMAL(10, 2) AFTER subtotal");
        echo "Column 'tax_amount' added to orders.<br>";
    }

    echo "Database update completed successfully.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
