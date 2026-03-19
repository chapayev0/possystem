<?php
// api/inventory.php
header('Content-Type: application/json');
session_start();
require_once '../config/db_connect.php';

// Auth check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// --- SELF-HEAL SCHEMA START ---
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS suppliers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        contact_name VARCHAR(100),
        email VARCHAR(100),
        phone VARCHAR(50),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Check/Update Columns
    $columns = $pdo->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN);
    $alters = [];
    if (!in_array('sku', $columns)) $alters[] = "ADD COLUMN sku VARCHAR(50) UNIQUE AFTER id";
    if (!in_array('barcode', $columns)) $alters[] = "ADD COLUMN barcode VARCHAR(100) UNIQUE AFTER sku";
    if (!in_array('cost_price', $columns)) $alters[] = "ADD COLUMN cost_price DECIMAL(10,2) DEFAULT 0.00 AFTER price";
    if (!in_array('low_stock_threshold', $columns)) $alters[] = "ADD COLUMN low_stock_threshold INT DEFAULT 10 AFTER stock";
    if (!in_array('supplier_id', $columns)) $alters[] = "ADD COLUMN supplier_id INT AFTER category_id";
    if (!in_array('parent_id', $columns)) $alters[] = "ADD COLUMN parent_id INT DEFAULT NULL AFTER id";
    if (!in_array('variant_name', $columns)) $alters[] = "ADD COLUMN variant_name VARCHAR(100) AFTER name";
    
    if (!empty($alters)) {
        $pdo->exec("ALTER TABLE products " . implode(", ", $alters));
    }
} catch (Exception $e) {
    // Silent fail or log if needed, but main query might fail if this fails
}
// --- SELF-HEAL SCHEMA END ---

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'add_product':
            $name = $_POST['name'];
            $cat_id = $_POST['category_id'];
            $price = $_POST['price'];
            $cost_price = $_POST['cost_price'] ?? 0;
            $stock = $_POST['stock'];
            $image = $_POST['image'] ?? '📦';
            $sku = $_POST['sku'] ?? null;
            $barcode = $_POST['barcode'] ?? null;
            $threshold = $_POST['low_stock_threshold'] ?? 10;
            $supplier_id = $_POST['supplier_id'] ?: null; // Handle empty string as NULL
            $parent_id = $_POST['parent_id'] ?: null;
            $variant_name = $_POST['variant_name'] ?? null;

            $stmt = $pdo->prepare("INSERT INTO products (category_id, name, price, cost_price, stock, image, sku, barcode, low_stock_threshold, supplier_id, parent_id, variant_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$cat_id, $name, $price, $cost_price, $stock, $image, $sku, $barcode, $threshold, $supplier_id, $parent_id, $variant_name]);
            echo json_encode(['success' => true]);
            break;

        case 'add_supplier':
            $name = $_POST['name'];
            $contact = $_POST['contact_name'];
            $phone = $_POST['phone'];
            
            $stmt = $pdo->prepare("INSERT INTO suppliers (name, contact_name, phone) VALUES (?, ?, ?)");
            $stmt->execute([$name, $contact, $phone]);
            echo json_encode(['success' => true]);
            break;

        case 'delete_supplier':
            $id = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            break;

        case 'update_stock':
            $id = $_POST['id'];
            $quantity = $_POST['quantity']; // Can be negative/positive
            
            $stmt = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            $stmt->execute([$quantity, $id]);
            echo json_encode(['success' => true]);
            break;

        case 'delete_product':
            $id = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
            break;

        case 'add_category':
            $name = $_POST['name'];
            $slug = strtolower(str_replace(' ', '-', $name));
            
            $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
            $stmt->execute([$name, $slug]);
            echo json_encode(['success' => true]);
            break;

        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
