<?php
// api/get_settings.php
header('Content-Type: application/json');
require_once '../config/db_connect.php';

try {
    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM settings");
    $stmt->execute();
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Ensure tax_rate is present, default to 0 if not
    if (!isset($settings['tax_rate'])) {
        $settings['tax_rate'] = 0;
    }

    echo json_encode($settings);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
