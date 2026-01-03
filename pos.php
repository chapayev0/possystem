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
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">CloudPOS</div>
            </div>
            <nav class="sidebar-nav">
                <a href="pos.php" class="nav-item active">POS</a>
                <a href="inventory.php" class="nav-item">Inventory</a>
                <a href="customers.php" class="nav-item">Customers</a>
                <a href="reports.php" class="nav-item">Reports</a>
                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="users.php" class="nav-item">Users (Admin)</a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
                    <div class="user-details">
                        <h4><?php echo htmlspecialchars($username); ?></h4>
                        <p><?php echo $role; ?></p>
                    </div>
                </div>
                <a href="logout.php" style="display: block; text-align: center; margin-top: 10px; color: var(--accent); text-decoration: none; font-size: 0.85rem;">Logout</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h2>New Sale</h2>
                </div>
                <div class="top-bar-right" style="display:flex; align-items:center; gap:20px;">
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
                        <button class="btn-checkout" id="checkoutBtn" disabled>Charge $0.00</button>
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

    <script>
        // State
        let allProducts = [];
        let cart = [];
        let currentCategory = 'all';
        let taxRate = 0;
        let currentCustomer = null;

        // Elements
        const productsGrid = document.getElementById('productsGrid');
        const cartItemsContainer = document.getElementById('cartItems');
        const searchInput = document.getElementById('searchInput');
        const tabs = document.querySelectorAll('.category-tab');
        const checkoutBtn = document.getElementById('checkoutBtn');
        const totalAmountEl = document.getElementById('totalAmount');
        const subtotalAmountEl = document.getElementById('subtotalAmount');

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

            const taxAmount = total * (taxRate / 100);
            const finalTotal = total + taxAmount;

            const formattedSubtotal = total.toFixed(2);
            const formattedTax = taxAmount.toFixed(2);
            const formattedTotal = finalTotal.toFixed(2);

            subtotalAmountEl.innerText = `$${formattedSubtotal}`;
            document.querySelector('.summary-row:nth-child(2) span:first-child').innerText = `Tax (${taxRate}%)`;
            document.querySelector('.summary-row:nth-child(2) span:nth-child(2)').innerText = `$${formattedTax}`;
            totalAmountEl.innerText = `$${formattedTotal}`;
            checkoutBtn.innerText = `Charge $${formattedTotal}`;
            checkoutBtn.disabled = false;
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

        // Checkout
        checkoutBtn.addEventListener('click', async () => {
            if (cart.length === 0) return;

            // Offline & Checkout Logic
            const payload = { 
                cart: cart, 
                payment_method: 'cash',
                customer_id: currentCustomer ? currentCustomer.id : null,
                timestamp: Date.now()
            };

            if (!navigator.onLine) {
                saveOfflineOrder(payload);
                return;
            }

            checkoutBtn.textContent = 'Processing...';
            checkoutBtn.disabled = true;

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
                    checkoutBtn.disabled = false;
                    checkoutBtn.textContent = `Charge $${totalAmountEl.innerText.replace('$','')}`;
                }
            } catch (err) {
                // Network Error -> Offline Fallback
                console.error(err);
                if (confirm("Network Error! System appears offline. Save order locally?")) {
                    saveOfflineOrder(payload);
                } else {
                    checkoutBtn.disabled = false;
                    checkoutBtn.textContent = `Charge $${totalAmountEl.innerText.replace('$','')}`;
                }
            }
        });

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
