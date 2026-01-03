<?php
// api/logs.php
header('Content-Type: application/json');
session_start();
require_once '../config/db_connect.php';

// Access Check: Admin Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    // Helper to Log Action (internal use mostly, but can be called via POST if needed)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'];
        $details = $_POST['details'] ?? '';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $action, $details, $_SERVER['REMOTE_ADDR']]);
        echo json_encode(['success' => true]);
        exit;
    }

    // LIST Logs
    $start = $_GET['start'] ?? date('Y-m-d', strtotime('-7 days'));
    $end = $_GET['end'] ?? date('Y-m-d');
    
    $stmt = $pdo->prepare("SELECT l.*, u.username FROM activity_logs l LEFT JOIN users u ON l.user_id = u.id WHERE l.created_at BETWEEN ? AND ? ORDER BY l.created_at DESC LIMIT 100");
    $stmt->execute(["$start 00:00:00", "$end 23:59:59"]);
    echo json_encode($stmt->fetchAll());

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
