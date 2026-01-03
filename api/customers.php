<?php
// api/customers.php
header('Content-Type: application/json');
require_once '../config/db_connect.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    if ($action === 'search') {
        $term = $_GET['term'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE name LIKE ? OR phone LIKE ? LIMIT 10");
        $stmt->execute(["%$term%", "%$term%"]);
        echo json_encode($stmt->fetchAll());
    }
    elseif ($action === 'add') {
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $email = $_POST['email'] ?? null;
        $notes = $_POST['notes'] ?? null;

        $stmt = $pdo->prepare("INSERT INTO customers (name, phone, email, notes) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $phone, $email, $notes]);
        echo json_encode(['success' => true, 'id' => $pdo->lastInsertId()]);
    }
    elseif ($action === 'update') {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $notes = $_POST['notes'];

        $stmt = $pdo->prepare("UPDATE customers SET name = ?, phone = ?, email = ?, notes = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $email, $notes, $id]);
        echo json_encode(['success' => true]);
    }
    elseif ($action === 'history') {
        $id = $_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC LIMIT 20");
        $stmt->execute([$id]);
        echo json_encode($stmt->fetchAll());
    }
    else {
        // List all (latest 50)
        $msg = $pdo->query("SELECT * FROM customers ORDER BY created_at DESC LIMIT 50")->fetchAll();
        echo json_encode($msg);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
