<?php
// inventory.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php"); // Redirect non-admins back to safe area
    exit;
}
require_once 'config/db_connect.php';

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
    
    $columns = $pdo->query("SHOW COLUMNS FROM products")->fetchAll(PDO::FETCH_COLUMN);
    $alters = [];
    if (!in_array('sku', $columns)) $alters[] = "ADD COLUMN sku VARCHAR(50) UNIQUE AFTER id";
    if (!in_array('barcode', $columns)) $alters[] = "ADD COLUMN barcode VARCHAR(100) UNIQUE AFTER sku";
    if (!in_array('low_stock_threshold', $columns)) $alters[] = "ADD COLUMN low_stock_threshold INT DEFAULT 10 AFTER stock";
    if (!in_array('supplier_id', $columns)) $alters[] = "ADD COLUMN supplier_id INT AFTER category_id";
    if (!in_array('parent_id', $columns)) $alters[] = "ADD COLUMN parent_id INT DEFAULT NULL AFTER id";
    if (!in_array('variant_name', $columns)) $alters[] = "ADD COLUMN variant_name VARCHAR(100) AFTER name";
    
    if (!empty($alters)) {
        $pdo->exec("ALTER TABLE products " . implode(", ", $alters));
    }
} catch (Exception $e) { /* Ignore */ }
// --- SELF-HEAL SCHEMA END ---

// Fetch data
$products = $pdo->query("SELECT p.*, c.name as category_name, s.name as supplier_name FROM products p LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN suppliers s ON p.supplier_id = s.id ORDER BY p.name ASC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$suppliers = $pdo->query("SELECT * FROM suppliers")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - CloudPOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1a73e8;
            --bg-secondary: #f8f9fa;
            --border-color: #dadce0;
            --text-primary: #202124;
            --danger: #dc3545;
            --success: #28a745;
            --warning: #ffc107;
        }
        body { font-family: 'Inter', sans-serif; background: var(--bg-secondary); color: var(--text-primary); margin: 0; padding: 0; display: flex; height: 100vh; overflow: hidden; }
        .main-content { flex: 1; padding: 30px; overflow-y: auto; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        h1, h2 { margin-bottom: 20px; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; color: white; background: var(--primary); margin-right: 5px; text-decoration: none; display: inline-block; font-size: 0.9rem;}
        .btn-danger { background: var(--danger); }
        .btn-success { background: var(--success); }
        .btn-warning { background: var(--warning); color: #000; }
        
        table { width: 100%; border-collapse: collapse; font-size: 0.95rem; }
        th, td { text-align: left; padding: 10px; border-bottom: 1px solid var(--border-color); }
        th { background: #f1f3f4; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000; }
        .modal-content { background: white; padding: 24px; border-radius: 8px; width: 500px; max-width: 90%; max-height: 90vh; overflow-y: auto; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; font-size: 0.9rem; }
        .form-group input, .form-group select { width: 100%; padding: 8px; border: 1px solid var(--border-color); border-radius: 4px; }
        .row { display: flex; gap: 10px; }
        .col { flex: 1; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
    <div class="container">
        <div class="header">
            <h1>Inventory Management</h1>
            <div>
                <button class="btn btn-warning" onclick="document.getElementById('csvInput').click()">Import CSV</button>
                <input type="file" id="csvInput" style="display:none" onchange="uploadCSV(this)">
                <a href="api/product_csv.php?action=export" class="btn btn-success">Export CSV</a>
                <button class="btn" onclick="openModal('supplierModal')">Suppliers</button>
                <button class="btn" onclick="openModal('categoryModal')">Add Category</button>
                <button class="btn" onclick="openModal('productModal')">Add Product</button>
                <a href="index.php" class="btn" style="background:var(--text-primary);">Back to POS</a>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>SKU/Barcode</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Supplier</th>
                    <th>Cost Price</th>
                    <th>Selling Price</th>
                    <th>Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($products as $p): ?>
                <tr>
                    <td style="font-size:0.85rem; color:#666;">
                        <?php echo $p['sku'] ? htmlspecialchars($p['sku']) : '-'; ?><br>
                        <?php echo $p['barcode'] ? '<small>'.$p['barcode'].'</small>' : ''; ?>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($p['name']); ?>
                        <?php if($p['variant_name']): ?>
                            <span style="font-size:0.8rem; color:var(--primary); background:#e8f0fe; padding:2px 6px; border-radius:4px;"><?php echo htmlspecialchars($p['variant_name']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($p['category_name']); ?></td>
                    <td><?php echo htmlspecialchars($p['supplier_name'] ?? '-'); ?></td>
                    <td>$<?php echo number_format($p['cost_price'] ?? 0, 2); ?></td>
                    <td>$<?php echo number_format($p['price'], 2); ?></td>
                    <td style="font-weight: bold; color: <?php echo $p['stock'] < $p['low_stock_threshold'] ? 'var(--danger)' : 'inherit'; ?>">
                        <?php echo $p['stock']; ?>
                        <?php if($p['stock'] < $p['low_stock_threshold']): ?>
                            <span style="font-size:0.8rem">⚠️</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <button class="btn" onclick="openRestock(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['name']); ?>')">Restock</button>
                        <button class="btn btn-danger" onclick="deleteProduct(<?php echo $p['id']; ?>)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <div style="margin-top:20px; text-align:right;">
        <button class="btn" style="background:#6c757d;" onclick="openModal('variantModal')">Add Variant to Existing Product</button>
    </div>
    </div>
    </div>

    <!-- Product Modal -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <h2>Add New Product</h2>
            <form id="addProductForm">
                <input type="hidden" name="action" value="add_product">
                <div class="row">
                    <div class="col form-group">
                        <label>Name</label>
                        <input type="text" name="name" required>
                    </div>
                     <div class="col form-group">
                        <label>Category</label>
                        <select name="category_id" required>
                            <?php foreach($categories as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col form-group">
                        <label>SKU</label>
                        <input type="text" name="sku">
                    </div>
                    <div class="col form-group">
                        <label>Barcode</label>
                        <input type="text" name="barcode">
                    </div>
                </div>

                <div class="row">
                    <div class="col form-group">
                        <label>Supplier</label>
                        <select name="supplier_id">
                            <option value="">-- None --</option>
                            <?php foreach($suppliers as $s): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col form-group">
                        <label>Low Stock Alert</label>
                        <input type="number" name="low_stock_threshold" value="10">
                    </div>
                </div>

                <div class="row">
                    <div class="col form-group">
                        <label>Cost Price</label>
                        <input type="number" step="0.01" name="cost_price" value="0.00" required>
                    </div>
                    <div class="col form-group">
                        <label>Selling Price</label>
                        <input type="number" step="0.01" name="price" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col form-group">
                        <label>Initial Stock</label>
                        <input type="number" name="stock" value="10" required>
                    </div>
                    <div class="col form-group">
                        <label>Image Icon (Emoji)</label>
                        <input type="text" name="image" value="📦">
                    </div>
                </div>
                <button type="submit" class="btn">Save Product</button>
                <button type="button" class="btn btn-danger" onclick="closeModal('productModal')">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Category Modal -->
    <div id="categoryModal" class="modal">
        <div class="modal-content">
            <h2>Add Category</h2>
            <form id="addCategoryForm">
                <input type="hidden" name="action" value="add_category">
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" required>
                </div>
                <button type="submit" class="btn">Save Category</button>
                <button type="button" class="btn btn-danger" onclick="closeModal('categoryModal')">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Variant Modal -->
    <div id="variantModal" class="modal">
        <div class="modal-content">
            <h2>Add Product Variant</h2>
            <form id="addVariantForm">
                <input type="hidden" name="action" value="add_product">
                <div class="form-group">
                    <label>Parent Product</label>
                    <select name="parent_id" required onchange="populateVariantDefaults(this)">
                        <option value="">-- Select Parent --</option>
                        <?php foreach($products as $p): if(empty($p['parent_id'])): ?>
                            <option value="<?php echo $p['id']; ?>" data-price="<?php echo $p['price']; ?>" data-cost="<?php echo $p['cost_price']; ?>" data-cat="<?php echo $p['category_id']; ?>" data-name="<?php echo htmlspecialchars($p['name']); ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <input type="hidden" name="name" id="varParentName">
                <input type="hidden" name="category_id" id="varCatId">
                <div class="form-group">
                    <label>Variant Name (e.g., Small, Red)</label>
                    <input type="text" name="variant_name" required>
                </div>
                <div class="row">
                    <div class="col form-group">
                        <label>SKU</label>
                        <input type="text" name="sku">
                    </div>
                    <div class="col form-group">
                        <label>Barcode</label>
                        <input type="text" name="barcode">
                    </div>
                </div>
                <div class="row">
                    <div class="col form-group">
                        <label>Cost Price</label>
                        <input type="number" step="0.01" name="cost_price" id="varCostPrice" required>
                    </div>
                    <div class="col form-group">
                        <label>Selling Price</label>
                        <input type="number" step="0.01" name="price" id="varSellPrice" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col form-group">
                        <label>Initial Stock</label>
                        <input type="number" name="stock" value="10" required>
                    </div>
                </div>
                <button type="submit" class="btn">Save Variant</button>
                <button type="button" class="btn btn-danger" onclick="closeModal('variantModal')">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Restock Modal -->
    <div id="restockModal" class="modal">
        <div class="modal-content">
            <h2>Restock <span id="restockName"></span></h2>
            <form id="restockForm">
                <input type="hidden" name="action" value="update_stock">
                <input type="hidden" name="id" id="restockId">
                <div class="form-group">
                    <label>Quantity to Add (use negative to remove)</label>
                    <input type="number" name="quantity" required>
                </div>
                <button type="submit" class="btn">Update Stock</button>
                <button type="button" class="btn btn-danger" onclick="closeModal('restockModal')">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Supplier Modal -->
    <div id="supplierModal" class="modal">
        <div class="modal-content">
            <h2>Manage Suppliers</h2>
            <div style="margin-bottom: 20px; max-height: 150px; overflow-y: auto; border: 1px solid #eee; padding: 10px;">
                <?php foreach($suppliers as $s): ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px; border-bottom: 1px solid #f0f0f0; padding-bottom: 5px;">
                        <span><?php echo htmlspecialchars($s['name']); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <h3>Add New Supplier</h3>
            <form id="addSupplierForm">
                <input type="hidden" name="action" value="add_supplier">
                <div class="form-group">
                    <label>Company Name</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Contact Name</label>
                    <input type="text" name="contact_name">
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone">
                </div>
                <button type="submit" class="btn">Add Supplier</button>
                <button type="button" class="btn btn-danger" onclick="closeModal('supplierModal')">Close</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) { document.getElementById(id).style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }
        
        function openRestock(id, name) {
            document.getElementById('restockId').value = id;
            document.getElementById('restockName').innerText = name;
            openModal('restockModal');
        }

        async function uploadCSV(input) {
            if (input.files.length === 0) return;
            
            const formData = new FormData();
            formData.append('csv_file', input.files[0]);
            formData.append('action', 'import');
            
            try {
                const res = await fetch('api/product_csv.php', { method: 'POST', body: formData });
                const text = await res.text();
                alert('Import processed');
                location.reload();
            } catch (err) {
                alert('Import Failed');
            }
        }

        async function handleForm(e, formId) {
            e.preventDefault();
            const formData = new FormData(document.getElementById(formId));
            
            try {
                const res = await fetch('api/inventory.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            } catch (err) {
                alert('Network Error');
            }
        }

        document.getElementById('addProductForm').onsubmit = (e) => handleForm(e, 'addProductForm');
        document.getElementById('addVariantForm').onsubmit = (e) => handleForm(e, 'addVariantForm');
        document.getElementById('addCategoryForm').onsubmit = (e) => handleForm(e, 'addCategoryForm');
        document.getElementById('restockForm').onsubmit = (e) => handleForm(e, 'restockForm');
        document.getElementById('addSupplierForm').onsubmit = (e) => handleForm(e, 'addSupplierForm');

        function populateVariantDefaults(selectElement) {
            const option = selectElement.options[selectElement.selectedIndex];
            if(option.value) {
                document.getElementById('varParentName').value = option.getAttribute('data-name');
                document.getElementById('varCatId').value = option.getAttribute('data-cat');
                document.getElementById('varCostPrice').value = option.getAttribute('data-cost');
                document.getElementById('varSellPrice').value = option.getAttribute('data-price');
            }
        }

        async function deleteProduct(id) {
            if(!confirm('Are you sure?')) return;
            const formData = new FormData();
            formData.append('action', 'delete_product');
            formData.append('id', id);
            
            const res = await fetch('api/inventory.php', { method: 'POST', body: formData });
            if ((await res.json()).success) location.reload();
        }
    </script>
</body>
</html>
