<?php
// api/product_csv.php
require_once '../config/db_connect.php';

if (isset($_GET['action']) && $_GET['action'] == 'export') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="inventory_export.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'ParentID', 'Name', 'VariantName', 'SKU', 'Barcode', 'Price', 'Stock', 'Threshold', 'Category', 'SupplierID']);

    $stmt = $pdo->query("SELECT * FROM products ORDER BY id ASC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['id'], $row['parent_id'], $row['name'], $row['variant_name'],
            $row['sku'], $row['barcode'], $row['price'], $row['stock'],
            $row['low_stock_threshold'], $row['category_id'], $row['supplier_id']
        ]);
    }
    fclose($output);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] == 'import') {
    if (!isset($_FILES['csv_file'])) {
        die("No file uploaded");
    }

    $file = fopen($_FILES['csv_file']['tmp_name'], 'r');
    $header = fgetcsv($file); // Skip header

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO products (parent_id, name, variant_name, sku, barcode, price, stock, low_stock_threshold, category_id, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        while (($row = fgetcsv($file)) !== false) {
            // Map CSV columns to DB (assuming strict order matches export)
            // ['ID', 'ParentID', 'Name', 'VariantName', 'SKU', 'Barcode', 'Price', 'Stock', 'Threshold', 'Category', 'SupplierID']
            // We ignore ID on import to auto-increment, or you can implement Update logic if ID exists.
            // For simplicity: Insert Only mode.
            
            $parentId = $row[1] ?: NULL;
            $name = $row[2];
            $variantName = $row[3] ?: NULL;
            $sku = $row[4];
            $barcode = $row[5];
            $price = $row[6];
            $stock = $row[7];
            $threshold = $row[8];
            $catId = $row[9];
            $supId = $row[10] ?: NULL;

            $stmt->execute([$parentId, $name, $variantName, $sku, $barcode, $price, $stock, $threshold, $catId, $supId]);
        }
        $pdo->commit();
        echo "Import successful! <a href='../inventory.php'>Back to Inventory</a>";
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "Error: " . $e->getMessage();
    }
    exit;
}
?>
