<?php
// pos.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'config/db_connect.php';

// Fetch Categories for the tabs
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

$username = $_SESSION['username'] ?? 'User';
$role = ucfirst($_SESSION['role'] ?? 'Cashier');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point of Sale - CloudPOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Roboto+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* Reusing styles from pos-light.html */
        :root {
            --primary: #1a73e8;
            --primary-dark: #1557b0;
            --bg-main: #ffffff;
            --bg-secondary: #f8f9fa;
            --bg-hover: #f1f3f4;
            --text-primary: #202124;
            --text-secondary: #5f6368;
            --text-muted: #80868b;
            --border-color: #dadce0;
            --border-light: #e8eaed;
            --accent: #ea4335;
            --shadow-sm: 0 1px 2px 0 rgba(60, 64, 67, 0.1);
            --shadow-md: 0 1px 3px 0 rgba(60, 64, 67, 0.15);
            --transition-base: 250ms cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-secondary);
            color: var(--text-primary);
            overflow: hidden;
        }

        .app-container { display: flex; height: 100vh; }
        
        /* Sidebar */
        .sidebar { width: 260px; background: var(--bg-main); border-right: 1px solid var(--border-color); display: flex; flex-direction: column; }
        .sidebar-header { padding: 20px 24px; border-bottom: 1px solid var(--border-light); }
        .sidebar-logo { font-size: 1.5rem; font-weight: 600; color: var(--primary); }
        .sidebar-nav { flex: 1; padding: 16px 12px; }
        .nav-item { padding: 10px 16px; margin-bottom: 4px; border-radius: 8px; color: var(--text-secondary); display: flex; align-items: center; gap: 12px; cursor: pointer; text-decoration: none; font-weight: 500; }
        .nav-item:hover { background: var(--bg-hover); color: var(--text-primary); }
        .nav-item.active { background: var(--primary); color: white; }
        .sidebar-footer { padding: 12px; border-top: 1px solid var(--border-light); }
        .user-info { display: flex; align-items: center; gap: 12px; padding: 10px; background: var(--bg-secondary); border-radius: 8px; }
        .user-avatar { width: 40px; height: 40px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 600; }
        
        /* Main Content */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        .top-bar { height: 64px; background: var(--bg-main); border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; padding: 0 24px; }
        .top-bar h2 { font-size: 1.5rem; font-weight: 600; }
        
        /* POS Layout */
        .pos-container { display: flex; width: 100%; height: 100%; overflow: hidden; }
        .products-section { flex: 1; padding: 24px; overflow-y: auto; display: flex; flex-direction: column; }
        
        /* Search & Categories */
        .search-bar { margin-bottom: 20px; }
        .search-bar input { width: 100%; padding: 12px 16px; border: 1px solid var(--border-color); border-radius: 24px; font-size: 0.95rem; }
        .category-tabs { display: flex; gap: 8px; margin-bottom: 24px; overflow-x: auto; padding-bottom: 4px; }
        .category-tab { padding: 8px 16px; background: var(--bg-main); border: 1px solid var(--border-light); border-radius: 20px; cursor: pointer; white-space: nowrap; transition: var(--transition-base); }
        .category-tab.active { background: var(--primary); color: white; border-color: var(--primary); }
        
        /* Grid */
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 16px; }
        .product-card { background: var(--bg-main); border: 1px solid var(--border-light); border-radius: 12px; padding: 16px; cursor: pointer; transition: var(--transition-base); }
        .product-card:hover { border-color: var(--primary); transform: translateY(-2px); box-shadow: var(--shadow-md); }
        .product-image { height: 100px; background: var(--bg-secondary); border-radius: 8px; margin-bottom: 12px; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; }
        .product-price { color: var(--primary); font-weight: 700; font-family: 'Roboto Mono', monospace; }
        
        /* Cart */
        .cart-section { width: 380px; background: var(--bg-main); border-left: 1px solid var(--border-color); display: flex; flex-direction: column; }
        .cart-header { padding: 20px; border-bottom: 1px solid var(--border-light); font-weight: 600; }
        .cart-items { flex: 1; overflow-y: auto; padding: 16px 20px; }
        .cart-item { background: var(--bg-secondary); border: 1px solid var(--border-light); border-radius: 12px; padding: 14px; margin-bottom: 12px; }
        .cart-item-header { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .cart-item-controls { display: flex; justify-content: space-between; align-items: center; }
        .quantity-controls { display: flex; align-items: center; gap: 10px; background: var(--bg-main); padding: 4px 8px; border-radius: 8px; border: 1px solid var(--border-light); }
        .qty-btn { border: none; background: transparent; color: var(--primary); cursor: pointer; font-weight: bold; font-size: 1.1rem; }
        .cart-summary { padding: 20px; border-top: 1px solid var(--border-color); background: var(--bg-secondary); }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 0.9rem; }
        .summary-row.total { font-size: 1.25rem; font-weight: 700; color: var(--text-primary); border-top: 2px solid var(--border-color); padding-top: 12px; margin-top: 12px; }
        .btn-checkout { width: 100%; padding: 14px; background: var(--primary); color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; margin-top: 12px; }
        .btn-checkout:hover { background: var(--primary-dark); }
        .btn-checkout:disabled { opacity: 0.5; cursor: not-allowed; }

        /* Loader */
        .loading { text-align: center; padding: 20px; color: var(--text-muted); }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h2>New Sale</h2>
                </div>
                <div class="top-bar-right" style="display:flex; align-items:center; gap:20px;">
                    <button class="btn" id="recallSaleBtn" onclick="openRecallModal()" style="background:#fbbc04; color:#000; border:none; padding:8px 16px; border-radius:4px; cursor:pointer; font-weight:600; font-size:0.9rem;">Recall Sale <span id="parkedCount" style="background:white; color:#000; border-radius:50%; padding:2px 6px; font-size:0.75rem;">0</span></button>
                    <div id="customerDisplay" style="cursor:pointer; display:flex; align-items:center; gap:10px;" onclick="openCustomerModal()">
                        <span style="font-weight:600; color:var(--primary);">+ Assign Customer</span>
                    </div>
                    <span id="datetime"></span>
                </div>
            </div>

            <div class="pos-container">
                <!-- Products Section -->
                <div class="products-section">
                    <div class="search-bar">
                        <input type="text" id="searchInput" placeholder="Search products...">
                    </div>

                    <div class="category-tabs">
                        <div class="category-tab active" data-category="all">All Items</div>
                        <?php foreach($categories as $cat): ?>
                            <div class="category-tab" data-category="<?php echo htmlspecialchars($cat['slug']); ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="products-grid" id="productsGrid">
                        <!-- Products injected here -->
                        <div class="loading">Loading products...</div>
                    </div>
                </div>

                <!-- Cart Section -->
                <div class="cart-section">
                    <div class="cart-header">
                        <h3>Current Order</h3>
                        <p>Order #<?php echo time(); ?></p>
                    </div>
                    <div class="cart-items" id="cartItems">
                        <!-- Cart items injected here -->
                        <div style="text-align: center; color: #888; margin-top: 20px;">Cart is empty</div>
                    </div>
                    <div class="cart-summary">
                        <div class="summary-row" style="align-items:center;">
                            <span>Discount</span>
                            <div style="display:flex; align-items:center; gap:5px;">
                                <input type="number" id="discountInput" value="0" min="0" step="0.01" style="width:60px; padding:4px; text-align:right; border:1px solid var(--border-color); border-radius:4px;">
                                <select id="discountType" style="padding:4px; border:1px solid var(--border-color); border-radius:4px;">
                                    <option value="$">$</option>
                                    <option value="%">%</option>
                                </select>
                            </div>
                        </div>
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span id="subtotalAmount">$0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>Tax (0%)</span>
                            <span>$0.00</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total</span>
                            <span id="totalAmount">$0.00</span>
                        </div>
                        <div style="display:flex; gap:10px; margin-top:12px;">
                            <button class="btn-checkout" id="holdBtn" onclick="holdSale()" style="background:#f1f3f4; color:#333; border:1px solid #ccc; flex:1;" disabled>Hold Sale</button>
                            <button class="btn-checkout" id="checkoutBtn" onclick="openPaymentModal()" style="flex:2;" disabled>Charge $0.00</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Customer Selection Modal -->
    <div id="posCustomerModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:2000;">
        <div style="background:white; padding:20px; border-radius:10px; width:350px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <h3 style="margin:0;">Select Customer</h3>
                <a href="customers.php" style="font-size:0.85rem; color:#1a73e8; text-decoration:none;">+ New Customer</a>
            </div>
            <input type="text" id="custSearch" placeholder="Search name or phone..." style="width:100%; padding:10px; margin-bottom:10px; border:1px solid #ddd; border-radius:5px;">
            <div id="custResults" style="max-height:200px; overflow-y:auto; border:1px solid #eee;"></div>
            <button onclick="document.getElementById('posCustomerModal').style.display='none'" style="margin-top:10px; width:100%; padding:10px;">Close</button>
        </div>
    </div>

    <!-- Payment Modal -->
    <div id="paymentModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:2000;">
        <div style="background:white; padding:20px; border-radius:10px; width:400px; text-align:center;">
            <h2 style="margin-top:0;">Payment</h2>
            <div style="font-size:2rem; font-weight:bold; color:var(--primary); margin:10px 0;" id="payTotalAmount">$0.00</div>
            
            <div style="display:flex; gap:10px; justify-content:center; margin-bottom:20px;">
                <button class="btn" onclick="setPaymentMethod('cash')" id="btnCash" style="flex:1; padding:15px; font-size:1.1rem; border:1px solid var(--primary); background:var(--primary); color:white; border-radius:8px; cursor:pointer;">💵 Cash</button>
                <button class="btn" onclick="setPaymentMethod('card')" id="btnCard" style="flex:1; padding:15px; font-size:1.1rem; border:1px solid #ccc; background:white; color:#333; border-radius:8px; cursor:pointer;">💳 Card</button>
                <button class="btn" onclick="setPaymentMethod('split')" id="btnSplit" style="flex:1; padding:15px; font-size:1.1rem; border:1px solid #ccc; background:white; color:#333; border-radius:8px; cursor:pointer;">✂️ Split</button>
            </div>
            
            <div id="splitInputs" style="display:none; margin-bottom:20px; text-align:left;">
                <label style="display:block; margin-bottom:5px;">Cash Amount</label>
                <input type="number" id="splitCash" min="0" step="0.01" style="width:100%; padding:10px; margin-bottom:10px; border-radius:5px; border:1px solid #ccc;" oninput="updateSplit('cash')">
                <label style="display:block; margin-bottom:5px;">Card Amount</label>
                <input type="number" id="splitCard" min="0" step="0.01" style="width:100%; padding:10px; border-radius:5px; border:1px solid #ccc;" oninput="updateSplit('card')">
            </div>

            <div style="display:flex; gap:10px;">
                <button onclick="document.getElementById('paymentModal').style.display='none'" style="flex:1; padding:12px; background:#f1f3f4; border:none; border-radius:8px; cursor:pointer; font-weight:bold;">Cancel</button>
                <button id="confirmPayBtn" onclick="processCheckout()" style="flex:2; padding:12px; background:var(--success, #28a745); color:white; border:none; border-radius:8px; cursor:pointer; font-weight:bold; font-size:1.1rem;">Confirm Payment</button>
            </div>
        </div>
    </div>

    <!-- Recall Modal -->
    <div id="recallModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; z-index:2000;">
        <div style="background:white; padding:20px; border-radius:10px; width:450px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h3 style="margin:0;">Parked Sales</h3>
                <button onclick="document.getElementById('recallModal').style.display='none'" style="border:none; background:none; font-size:1.2rem; cursor:pointer;">&times;</button>
            </div>
            <div id="parkedSalesList" style="max-height:300px; overflow-y:auto;"></div>
        </div>
    </div>

    <script>
        // State
        let allProducts = [];
        let cart = [];
        let currentCategory = 'all';
        let taxRate = 0;
        let currentCustomer = null;
        let discountType = '$';
        let discountValue = 0;
        let finalTotalAmount = 0;
        let currentPaymentMethod = 'cash';
        let parkedSales = JSON.parse(localStorage.getItem('parkedSales') || '[]');

        // Elements
        const productsGrid = document.getElementById('productsGrid');
        const cartItemsContainer = document.getElementById('cartItems');
        const searchInput = document.getElementById('searchInput');
        const tabs = document.querySelectorAll('.category-tab');
        const checkoutBtn = document.getElementById('checkoutBtn');
        const holdBtn = document.getElementById('holdBtn');
        const totalAmountEl = document.getElementById('totalAmount');
        const subtotalAmountEl = document.getElementById('subtotalAmount');
        const parkedCountEl = document.getElementById('parkedCount');
        
        // Discount listeners
        document.getElementById('discountInput').addEventListener('input', (e) => {
            discountValue = parseFloat(e.target.value) || 0;
            renderCart();
        });
        document.getElementById('discountType').addEventListener('change', (e) => {
            discountType = e.target.value;
            renderCart();
        });

        function updateParkedCount() {
            parkedCountEl.innerText = parkedSales.length;
            parkedCountEl.style.background = parkedSales.length > 0 ? 'red' : 'white';
            parkedCountEl.style.color = parkedSales.length > 0 ? 'white' : 'black';
        }


        // Customer Logic
        function openCustomerModal() {
            document.getElementById('posCustomerModal').style.display = 'flex';
            document.getElementById('custSearch').focus();
        }

        document.getElementById('custSearch').addEventListener('input', async (e) => {
            if (e.target.value.length < 2) return;
            const res = await fetch(`api/customers.php?action=search&term=${e.target.value}`);
            const data = await res.json();
            const list = document.getElementById('custResults');
            list.innerHTML = '';
            data.forEach(c => {
                const div = document.createElement('div');
                div.style.padding = '10px';
                div.style.borderBottom = '1px solid #eee';
                div.style.cursor = 'pointer';
                div.innerHTML = `<b>${c.name}</b> <br><small>${c.phone}</small> <span style="float:right; background:#e8f0fe; padding:2px 6px; border-radius:10px;">${c.points} pts</span>`;
                div.onclick = () => selectCustomer(c);
                list.appendChild(div);
            });
        });

        function selectCustomer(c) {
            currentCustomer = c;
            document.getElementById('posCustomerModal').style.display = 'none';
            document.getElementById('customerDisplay').innerHTML = `
                <div style="text-align:right;">
                    <div style="font-weight:bold; color:#333;">${c.name}</div>
                    <div style="font-size:0.8rem; color:#1a73e8;">${c.points} Points</div>
                </div>
                <button onclick="currentCustomer=null; selectCustomer(null)" style="border:none; background:none; color:red; cursor:pointer;">x</button>
            `;
            if (!c) {
                document.getElementById('customerDisplay').innerHTML = `<span style="font-weight:600; color:var(--primary);">+ Assign Customer</span>`;
            }
        }

        // ... Existing Logic ...

        // Initial Load
        document.addEventListener('DOMContentLoaded', () => {
            fetchSettings();
            fetchProducts();
            updateTime();
            updateParkedCount();
            setInterval(updateTime, 60000);
        });

        async function fetchSettings() {
            try {
                const response = await fetch('api/get_settings.php');
                const settings = await response.json();
                taxRate = parseFloat(settings.tax_rate) || 0;
            } catch (err) {
                console.error('Error loading settings', err);
            }
        }

        function updateTime() {
            const now = new Date();
            document.getElementById('datetime').innerText = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        // Fetch Products
        async function fetchProducts() {
            try {
                const response = await fetch('api/get_products.php');
                allProducts = await response.json();
                renderProducts(allProducts);
            } catch (err) {
                productsGrid.innerHTML = '<div style="color:red">Error loading products</div>';
            }
        }

        // Render Products
        function renderProducts(products) {
            productsGrid.innerHTML = '';
            
            // Filter by category if needed (client side for speed, though API supports it too)
            let filtered = products;
            if (currentCategory !== 'all') {
                filtered = products.filter(p => p.category_slug === currentCategory);
            }
            // Filter by search
            const term = searchInput.value.toLowerCase();
            if (term) {
                filtered = filtered.filter(p => p.name.toLowerCase().includes(term));
            }

            if (filtered.length === 0) {
                productsGrid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: #888;">No products found</div>';
                return;
            }

            filtered.forEach(product => {
                const card = document.createElement('div');
                card.className = 'product-card';
                card.onclick = () => addToCart(product);
                const lowStock = product.stock < (product.low_stock_threshold || 10);
                card.innerHTML = `
                    <div class="product-image">
                        ${product.image || '📦'}
                        ${lowStock ? '<div style="position:absolute;top:5px;right:5px;background:orange;color:white;padding:2px 6px;border-radius:4px;font-size:0.7rem;font-weight:bold;">LOW STOCK</div>' : ''}
                    </div>
                    <div class="product-info">
                        <h3>${product.name}</h3>
                        <p class="product-price">$${parseFloat(product.price).toFixed(2)}</p>
                    </div>
                `;
                productsGrid.appendChild(card);
            });
        }

        // Cart Logic
        function addToCart(product) {
            // Check for variants
            if (product.has_variants && product.variants && product.variants.length > 0) {
                showVariantModal(product);
                return;
            }

            // Normal add
            addItemToCart(product);
        }

        function addItemToCart(item) {
            const existing = cart.find(i => i.id === item.id);
            if (existing) {
                existing.quantity++;
            } else {
                cart.push({ ...item, quantity: 1 });
            }
            renderCart();
        }

        function showVariantModal(product) {
            // Simple prompt for now, can be a nice modal later
            // Create a temporary overlay
            const modal = document.createElement('div');
            modal.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);display:flex;justify-content:center;align-items:center;z-index:9999;';
            
            let variantsHtml = product.variants.map(v => `
                <button 
                    style="padding:15px; margin:5px; border:1px solid #ccc; background:white; font-size:1.1rem; cursor:pointer;"
                    onclick="selectVariant(${v.id})"
                >
                    ${v.variant_name} ($${v.price})
                </button>
            `).join('');

            modal.innerHTML = `
                <div style="background:white; padding:30px; border-radius:10px; text-align:center;">
                    <h2>Select Option for ${product.name}</h2>
                    <div style="display:flex; flex-wrap:wrap; justify-content:center;">${variantsHtml}</div>
                    <button style="margin-top:20px; padding:10px 20px; background:#dc3545; color:white; border:none;" onclick="this.closest('div').parentElement.remove()">Cancel</button>
                </div>
            `;
            document.body.appendChild(modal);

            // Helper to handle selection
            window.selectVariant = (variantId) => {
                const variant = product.variants.find(v => v.id == variantId);
                // Variant is a product row, but we want to display Parent Name + Variant Name
                const displayItem = { ...variant, name: `${product.name} (${variant.variant_name})` };
                addItemToCart(displayItem);
                modal.remove();
                delete window.selectVariant; // cleanup
            };
        }

        // Barcode Scanning (Global Listener)
        let barcodeBuffer = '';
        let barcodeTimeout;
        document.addEventListener('keydown', (e) => {
            // If focused on an input, ignore (except enter)
            if (e.target.tagName === 'INPUT') return;

            if (e.key === 'Enter') {
                if (barcodeBuffer.length > 0) {
                    handleBarcode(barcodeBuffer);
                    barcodeBuffer = '';
                }
            } else if (e.key.length === 1) {
                barcodeBuffer += e.key;
                // Clear buffer if typing stops for 100ms (standard scanner speed is fast)
                clearTimeout(barcodeTimeout);
                barcodeTimeout = setTimeout(() => barcodeBuffer = '', 200);
            }
        });

        function handleBarcode(code) {
            // Search in allProducts and their variants
            let found = null;
            
            // Check top level
            found = allProducts.find(p => p.barcode === code);
            
            if (!found) {
                // Check variants
                for (const p of allProducts) {
                    if (p.variants) {
                        const v = p.variants.find(v => v.barcode === code);
                        if (v) {
                            found = { ...v, name: `${p.name} (${v.variant_name})` };
                            break;
                        }
                    }
                }
            }

            if (found) {
                addItemToCart(found);
                // Visual feedback
                const toast = document.createElement('div');
                toast.innerText = `Scanned: ${found.name}`;
                toast.style.cssText = 'position:fixed;bottom:20px;right:20px;background:#333;color:white;padding:10px 20px;border-radius:5px;';
                document.body.appendChild(toast);
                setTimeout(() => toast.remove(), 2000);
            }
        }

        function updateQuantity(id, delta) {
            const item = cart.find(i => i.id === id);
            if (item) {
                item.quantity += delta;
                if (item.quantity <= 0) {
                    cart = cart.filter(i => i.id !== id);
                }
                renderCart();
            }
        }

        function renderCart() {
            cartItemsContainer.innerHTML = '';
            let total = 0;

            if (cart.length === 0) {
                cartItemsContainer.innerHTML = '<div style="text-align: center; color: #888; margin-top: 20px;">Cart is empty</div>';
                checkoutBtn.disabled = true;
                checkoutBtn.innerText = `Charge $0.00`;
                totalAmountEl.innerText = '$0.00';
                subtotalAmountEl.innerText = '$0.00';
                document.querySelector('.summary-row:nth-child(2) span:nth-child(2)').innerText = '$0.00'; // Reset tax display
                return;
            }

            cart.forEach(item => {
                total += item.price * item.quantity;
                const div = document.createElement('div');
                div.className = 'cart-item';
                div.innerHTML = `
                    <div class="cart-item-header">
                        <span style="font-weight:600">${item.name}</span>
                        <span>$${(item.price * item.quantity).toFixed(2)}</span>
                    </div>
                    <div class="cart-item-controls">
                        <div class="quantity-controls">
                            <button class="qty-btn" onclick="updateQuantity(${item.id}, -1)">-</button>
                            <span style="font-weight:600">${item.quantity}</span>
                            <button class="qty-btn" onclick="updateQuantity(${item.id}, 1)">+</button>
                        </div>
                        <span style="color:#666; font-size: 0.85rem">@ $${parseFloat(item.price).toFixed(2)}</span>
                    </div>
                `;
                cartItemsContainer.appendChild(div);
            });

            const formattedSubtotal = total.toFixed(2);
            subtotalAmountEl.innerText = `$${formattedSubtotal}`;

            // Calculate Discount
            let discountAmount = 0;
            if (discountType === '$') {
                discountAmount = discountValue;
            } else if (discountType === '%') {
                discountAmount = total * (discountValue / 100);
            }
            // Ensure discount doesn't exceed subtotal
            discountAmount = Math.min(discountAmount, total);

            const taxableAmount = total - discountAmount;
            const taxAmount = taxableAmount * (taxRate / 100);
            finalTotalAmount = taxableAmount + taxAmount;

            const formattedTax = taxAmount.toFixed(2);
            const formattedTotal = finalTotalAmount.toFixed(2);

            document.querySelector('.summary-row:nth-child(3) span:first-child').innerText = `Tax (${taxRate}%)`;
            document.querySelector('.summary-row:nth-child(3) span:nth-child(2)').innerText = `$${formattedTax}`;
            
            // Show discount row value if > 0
            if (discountAmount > 0) {
                 // We kept the input there, no need to inject a new row, just visually it applies to total.
            }

            totalAmountEl.innerText = `$${formattedTotal}`;
            checkoutBtn.innerText = `Checkout $${formattedTotal}`;
            checkoutBtn.disabled = false;
            holdBtn.disabled = false;
        }

        // Event Listeners
        searchInput.addEventListener('input', () => renderProducts(allProducts));

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                currentCategory = tab.dataset.category;
                renderProducts(allProducts);
            });
        });

        // Payment & Hold Sale Logic
        function holdSale() {
            if (cart.length === 0) return;
            const sale = {
                id: Date.now(),
                timestamp: new Date().toLocaleTimeString(),
                cart: JSON.parse(JSON.stringify(cart)),
                total: finalTotalAmount,
                discountValue, discountType,
                customer: currentCustomer
            };
            parkedSales.push(sale);
            localStorage.setItem('parkedSales', JSON.stringify(parkedSales));
            updateParkedCount();
            
            // clear form
            cart = [];
            currentCustomer = null;
            selectCustomer(null);
            document.getElementById('discountInput').value = 0;
            discountValue = 0;
            renderCart();
            
            alert('Sale Parked Successfully');
        }

        function openRecallModal() {
            if (parkedSales.length === 0) {
                alert('No parked sales found.');
                return;
            }
            const list = document.getElementById('parkedSalesList');
            list.innerHTML = '';
            parkedSales.forEach(s => {
                const div = document.createElement('div');
                div.style.cssText = 'padding:15px; border:1px solid #ccc; border-radius:5px; margin-bottom:10px; display:flex; justify-content:space-between; align-items:center;';
                div.innerHTML = `
                    <div>
                        <strong>${s.timestamp}</strong> - $${s.total.toFixed(2)}<br>
                        <small>${s.customer ? s.customer.name : 'Walk-in'} - ${s.cart.length} items</small>
                    </div>
                    <div>
                        <button onclick="recallSale(${s.id})" style="padding:8px 15px; background:var(--primary); color:white; border:none; border-radius:4px; cursor:pointer;">Resume</button>
                        <button onclick="deleteParked(${s.id})" style="padding:8px 15px; background:#ea4335; color:white; border:none; border-radius:4px; cursor:pointer; margin-left:5px;">Discard</button>
                    </div>
                `;
                list.appendChild(div);
            });
            document.getElementById('recallModal').style.display = 'flex';
        }

        function recallSale(id) {
            const saleIdx = parkedSales.findIndex(s => s.id === id);
            if (saleIdx === -1) return;
            const sale = parkedSales[saleIdx];
            
            cart = sale.cart;
            currentCustomer = sale.customer;
            selectCustomer(currentCustomer);
            discountValue = sale.discountValue;
            discountType = sale.discountType;
            document.getElementById('discountInput').value = discountValue;
            document.getElementById('discountType').value = discountType;
            
            // remove from parked
            parkedSales.splice(saleIdx, 1);
            localStorage.setItem('parkedSales', JSON.stringify(parkedSales));
            updateParkedCount();
            
            document.getElementById('recallModal').style.display = 'none';
            renderCart();
        }

        function deleteParked(id) {
            if(!confirm("Discard this parked sale?")) return;
            parkedSales = parkedSales.filter(s => s.id !== id);
            localStorage.setItem('parkedSales', JSON.stringify(parkedSales));
            updateParkedCount();
            openRecallModal(); // refresh list
            if (parkedSales.length === 0) document.getElementById('recallModal').style.display = 'none';
        }

        function openPaymentModal() {
            if (cart.length === 0) return;
            document.getElementById('payTotalAmount').innerText = `$${finalTotalAmount.toFixed(2)}`;
            setPaymentMethod('cash');
            document.getElementById('paymentModal').style.display = 'flex';
        }

        function setPaymentMethod(method) {
            currentPaymentMethod = method;
            document.getElementById('btnCash').style.border = method==='cash' ? '2px solid var(--primary)' : '1px solid #ccc';
            document.getElementById('btnCard').style.border = method==='card' ? '2px solid var(--primary)' : '1px solid #ccc';
            document.getElementById('btnSplit').style.border = method==='split' ? '2px solid var(--primary)' : '1px solid #ccc';
            
            document.getElementById('splitInputs').style.display = method==='split' ? 'block' : 'none';
            if (method === 'split') {
                document.getElementById('splitCash').value = (finalTotalAmount/2).toFixed(2);
                document.getElementById('splitCard').value = (finalTotalAmount/2).toFixed(2);
            }
        }

        function updateSplit(source) {
            const cashEl = document.getElementById('splitCash');
            const cardEl = document.getElementById('splitCard');
            let cashVal = parseFloat(cashEl.value) || 0;
            let cardVal = parseFloat(cardEl.value) || 0;
            
            if (source === 'cash') {
                cardEl.value = Math.max(0, finalTotalAmount - cashVal).toFixed(2);
            } else {
                cashEl.value = Math.max(0, finalTotalAmount - cardVal).toFixed(2);
            }
        }

        async function processCheckout() {
            if (cart.length === 0) return;

            let discountAmount = 0;
            let subtotal = cart.reduce((acc, item) => acc + (item.price * item.quantity), 0);
            if (discountType === '$') discountAmount = discountValue;
            if (discountType === '%') discountAmount = subtotal * (discountValue / 100);
            discountAmount = Math.min(discountAmount, subtotal);

            let splitDetails = null;
            if (currentPaymentMethod === 'split') {
                const cashVal = parseFloat(document.getElementById('splitCash').value) || 0;
                const cardVal = parseFloat(document.getElementById('splitCard').value) || 0;
                // basic validation
                if (Math.abs((cashVal + cardVal) - finalTotalAmount) > 0.05) {
                    alert("Split amounts must equal total amount!");
                    return;
                }
                splitDetails = { cash: cashVal, card: cardVal };
            }

            const payload = { 
                cart: cart, 
                payment_method: currentPaymentMethod,
                split_details: splitDetails,
                customer_id: currentCustomer ? currentCustomer.id : null,
                discount: discountAmount,
                timestamp: Date.now()
            };

            const confirmBtn = document.getElementById('confirmPayBtn');
            confirmBtn.textContent = 'Processing...';
            confirmBtn.disabled = true;

            if (!navigator.onLine) {
                saveOfflineOrder(payload);
                document.getElementById('paymentModal').style.display = 'none';
                confirmBtn.textContent = 'Confirm Payment';
                confirmBtn.disabled = false;
                return;
            }

            try {
                const response = await fetch('api/checkout.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                
                const result = await response.json();
                if (result.success) {
                    window.location.href = `receipt.php?order_id=${result.order_id}`;
                } else {
                    alert('Error: ' + result.error);
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = 'Confirm Payment';
                }
            } catch (err) {
                // Network Error -> Offline Fallback
                console.error(err);
                if (confirm("Network Error! System appears offline. Save order locally?")) {
                    saveOfflineOrder(payload);
                    document.getElementById('paymentModal').style.display = 'none';
                }
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Confirm Payment';
            }
        }

        // Offline Manager
        function saveOfflineOrder(order) {
            const queue = JSON.parse(localStorage.getItem('offlineQueue') || '[]');
            queue.push(order);
            localStorage.setItem('offlineQueue', JSON.stringify(queue));
            alert('Order saved OFFLINE. It will sync automatically when connection is restored.');
            cart = [];
            renderCart();
            document.getElementById('posCustomerModal').style.display = 'none';
        }

        // Auto-Sync
        setInterval(async () => {
            if (!navigator.onLine) return;
            const queue = JSON.parse(localStorage.getItem('offlineQueue') || '[]');
            if (queue.length === 0) return;

            const syncBtn = document.getElementById('datetime'); // repurposing header
            syncBtn.style.color = 'orange';
            syncBtn.innerText = `Syncing ${queue.length} orders...`;

            const order = queue[0]; // Process one by one
            try {
                const res = await fetch('api/checkout.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(order)
                });
                const data = await res.json();
                
                if (data.success || data.error) {
                    // Remove if success OR server error (to prevent blocking forever, though distinct error queue is better in prod)
                    queue.shift();
                    localStorage.setItem('offlineQueue', JSON.stringify(queue));
                }
            } catch (ignore) { /* Still offline */ }
            
            updateTime(); // Restore header text
        }, 10000); // Check every 10s
    </script>
</body>
</html>
