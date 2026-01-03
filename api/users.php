<?php
// api/users.php
header('Content-Type: application/json');
session_start();
require_once '../config/db_connect.php';

// Security Check: Only Admin can manage users
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    if ($action === 'add') {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];

        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->execute([$username, $password, $role]);
        echo json_encode(['success' => true]);
    }
    elseif ($action === 'delete') {
        $id = $_POST['id'];
        if ($id == $_SESSION['user_id']) {
            throw new Exception("Cannot delete yourself.");
        }
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true]);
    }
    else {
        // List Users (hide passwords)
        $users = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY username ASC")->fetchAll();
        echo json_encode($users);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
