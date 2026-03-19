<?php
// api/save_settings.php
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require_once '../config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Only support tax_rate right now, but easy to expand
    $tax_rate = isset($_POST['tax_rate']) ? trim($_POST['tax_rate']) : null;

    if ($tax_rate === null || !is_numeric($tax_rate)) {
        echo json_encode(['success' => false, 'error' => 'Invalid tax rate value.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('tax_rate', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$tax_rate, $tax_rate]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
