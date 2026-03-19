<?php
// api/checkout.php
header('Content-Type: application/json');
require_once '../config/db_connect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['cart']) || empty($input['cart'])) {
    echo json_encode(['success' => false, 'error' => 'Cart is empty']);
    exit;
}

$userId = $_SESSION['user_id'] ?? 1; // Default to 1 (admin) if strictly testing
$cart = $input['cart'];
$paymentMethod = $input['payment_method'] ?? 'cash';
$customerId = $input['customer_id'] ?? null;
$discountAmount = isset($input['discount']) ? (float)$input['discount'] : 0.00;
$splitDetails = $input['split_details'] ?? null;

// --- SELF-HEAL SCHEMA START ---
try {
    // Suppress errors during schema check to avoid breaking JSON
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

    $pdo->exec("CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(50) NOT NULL UNIQUE,
        setting_value TEXT
    )");
    
    $tCheck = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE setting_key = 'tax_rate'");
    $tCheck->execute();
    if ($tCheck->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('tax_rate', '10')");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS order_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT,
        payment_method VARCHAR(50),
        amount DECIMAL(10, 2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Columns
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN subtotal DECIMAL(10, 2) AFTER user_id"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN tax_amount DECIMAL(10, 2) AFTER subtotal"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN status ENUM('pending', 'completed', 'parked') DEFAULT 'completed' AFTER total_amount"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN discount_amount DECIMAL(10,2) DEFAULT 0.00 AFTER tax_amount"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN customer_id INT AFTER user_id"); } catch (Exception $e) {} // Add customer_id column
    try { $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) UNIQUE,
        phone VARCHAR(20),
        points INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"); } catch (Exception $e) {}

    // Restore Error Mode
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    // If schema fix fails, we continue and hope for the best, or the main query will fail and return properly formatted JSON error
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}
// --- SELF-HEAL SCHEMA END ---

try {
    $pdo->beginTransaction();

    // 1. Fetch Tax Rate
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'tax_rate'");
    $stmt->execute();
    $taxRate = (float)($stmt->fetchColumn() ?: 0);

    // 2. Calculate Totals
    $subtotal = 0;
    foreach ($cart as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    // Apply discount before tax for simplicity, or just subtract from total.
    $taxableAmount = max(0, $subtotal - $discountAmount);
    $taxAmount = $taxableAmount * ($taxRate / 100);
    $totalAmount = $taxableAmount + $taxAmount;

    // 3. Create Order
    $stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_id, subtotal, discount_amount, tax_amount, total_amount, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $customerId, $subtotal, $discountAmount, $taxAmount, $totalAmount, $paymentMethod]);
    $orderId = $pdo->lastInsertId();

    // 4. Update Loyalty Points
    if ($customerId) {
        $pointsEarned = floor($totalAmount); // 1 point per $1
        $pdo->prepare("UPDATE customers SET points = points + ? WHERE id = ?")->execute([$pointsEarned, $customerId]);
    }

    // 5. Create Order Items & Update Stock
    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stockStmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

    foreach ($cart as $item) {
        $itemStmt->execute([$orderId, $item['id'], $item['quantity'], $item['price']]);
        $stockStmt->execute([$item['quantity'], $item['id']]);
    }

    // 6. Handle Split Payments if applicable
    if ($paymentMethod === 'split' && $splitDetails) {
        $pmStmt = $pdo->prepare("INSERT INTO order_payments (order_id, payment_method, amount) VALUES (?, ?, ?)");
        if (!empty($splitDetails['cash']) && $splitDetails['cash'] > 0) {
            $pmStmt->execute([$orderId, 'cash', $splitDetails['cash']]);
        }
        if (!empty($splitDetails['card']) && $splitDetails['card'] > 0) {
            $pmStmt->execute([$orderId, 'card', $splitDetails['card']]);
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'order_id' => $orderId]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
