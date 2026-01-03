<?php
// api/get_products.php
header('Content-Type: application/json');
require_once '../config/db_connect.php';

try {
    // Fetch products that are either Standalone or Parents
    // Also fetch their variants if any
    
    // 1. Fetch Main Products (Parent or Standalone)
    // We join categories to get slug
    $sql = "
        SELECT p.*, c.slug as category_slug 
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.parent_id IS NULL
        ORDER BY p.name ASC
    ";
    $stmt = $pdo->query($sql);
    $products = $stmt->fetchAll();

    // 2. Fetch Variants for each product
    foreach ($products as &$prod) {
        $vStmt = $pdo->prepare("SELECT * FROM products WHERE parent_id = ?");
        $vStmt->execute([$prod['id']]);
        $variants = $vStmt->fetchAll();
        
        $prod['variants'] = $variants;
        
        // If has variants, calculate stock as sum of variants (optional, but good for display)
        if (!empty($variants)) {
            $totalStock = 0;
            foreach ($variants as $v) {
                $totalStock += $v['stock'];
            }
            $prod['stock'] = $totalStock; // Override display stock
            $prod['has_variants'] = true;
        } else {
            $prod['has_variants'] = false;
        }
    }

    echo json_encode($products);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
