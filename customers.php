<?php
// customers.php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'config/db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRM - CloudPOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9fa; margin: 0; display: flex; height: 100vh; }
        .sidebar { width: 250px; background: white; border-right: 1px solid #ddd; padding: 20px; display: flex; flex-direction: column; gap: 10px; }
        .sidebar a { text-decoration: none; color: #333; padding: 10px; border-radius: 5px; display: block; }
        .sidebar a:hover { background: #f0f0f0; }
        .sidebar a.active { background: #e8f0fe; color: #1a73e8; font-weight: 600; }
        
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .btn { padding: 10px 20px; background: #1a73e8; color: white; border: none; border-radius: 5px; cursor: pointer; }
        
        .card-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
        .customer-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .customer-card h3 { margin: 0 0 10px 0; font-size: 1.1rem; }
        .points-badge { background: #d2e3fc; color: #174ea6; padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: 600; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; padding: 30px; border-radius: 10px; width: 400px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 0.9rem; font-weight: 500; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="header">
            <div>
                <h1>Customers</h1>
                <p>Manage profiles numbering 4n and loyalty points</p>
            </div>
            <button class="btn" onclick="openModal()">+ Add Customer</button>
        </div>

        <div class="search-bar" style="margin-bottom: 20px;">
            <input type="text" id="searchInput" placeholder="Search by name or phone..." style="width: 100%; max-width: 400px; padding: 10px; border-radius: 5px; border: 1px solid #ccc;">
        </div>

        <div id="customerGrid" class="card-grid">
            <!-- Loaded via JS -->
            <div style="color: #888;">Loading...</div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div id="customerModal" class="modal">
        <div class="modal-content">
            <h2 id="modalTitle">Add Customer</h2>
            <form id="customerForm">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="id" id="customerId">
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required placeholder="e.g. John Doe">
                </div>
                <div class="form-group">
                    <label>Phone Number (4n)</label>
                    <input type="text" name="phone" required placeholder="e.g. 555-0123">
                </div>
                <div class="form-group">
                    <label>Email (Optional)</label>
                    <input type="email" name="email" placeholder="john@example.com">
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" rows="3" placeholder="Preferences, allergies..."></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" style="background:transparent; border:none; cursor:pointer;" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn">Save Customer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- History Modal -->
    <div id="historyModal" class="modal">
        <div class="modal-content" style="width: 500px;">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:15px;">
                <h2 id="historyTitle" style="margin:0;">Purchase History</h2>
                <button onclick="document.getElementById('historyModal').style.display='none'" style="border:none; background:none; font-size:1.2rem; cursor:pointer;">&times;</button>
            </div>
            <div id="historyList" style="max-height:400px; overflow-y:auto;"></div>
        </div>
    </div>

    <script>
        const grid = document.getElementById('customerGrid');
        const modal = document.getElementById('customerModal');
        const form = document.getElementById('customerForm');

        document.addEventListener('DOMContentLoaded', loadCustomers);

        async function loadCustomers() {
            try {
                const res = await fetch('api/customers.php');
                const customers = await res.json();
                renderCustomers(customers);
            } catch (err) {
                grid.innerHTML = 'Error loading customers.';
            }
        }

        function renderCustomers(list) {
            grid.innerHTML = '';
            if (list.length === 0) {
                grid.innerHTML = 'No customers found.';
                return;
            }
            list.forEach(c => {
                const card = document.createElement('div');
                card.className = 'customer-card';
                card.innerHTML = `
                    <div style="display:flex; justify-content:space-between; align-items:start;">
                        <h3>${c.name}</h3>
                        <span class="points-badge">${c.points} pts</span>
                    </div>
                    <p style="color:#666; font-size:0.9rem;">📞 ${c.phone}</p>
                    <p style="color:#666; font-size:0.9rem;">✉️ ${c.email || '-'}</p>
                    <div style="margin-top:10px; font-size:0.85rem; color:#888;">${c.notes || 'No notes'}</div>
                    <div style="margin-top:10px; display:flex; gap:10px;">
                        <button style="padding:5px 10px; border:1px solid #ddd; background:none; border-radius:4px; cursor:pointer;" onclick='editUser(${JSON.stringify(c)})'>Edit</button>
                        <button style="padding:5px 10px; border:1px solid var(--primary); background:#e8f0fe; color:var(--primary); border-radius:4px; cursor:pointer;" onclick='viewHistory(${c.id}, "${c.name}")'>View History</button>
                    </div>
                `;
                grid.appendChild(card);
            });
        }

        async function viewHistory(id, name) {
            const hModal = document.getElementById('historyModal');
            document.getElementById('historyTitle').innerText = `History for ${name}`;
            const list = document.getElementById('historyList');
            list.innerHTML = 'Loading...';
            hModal.style.display = 'flex';

            try {
                const res = await fetch(`api/customers.php?action=history&id=${id}`);
                const data = await res.json();
                list.innerHTML = '';
                if(data.length === 0) {
                    list.innerHTML = '<p>No orders found.</p>';
                    return;
                }
                data.forEach(order => {
                    list.innerHTML += `
                        <div style="padding:10px; border-bottom:1px solid #eee; display:flex; justify-content:space-between;">
                            <div>Order #${order.id} <br><small>${order.created_at}</small></div>
                            <div style="text-align:right;">
                                <strong>$${parseFloat(order.total_amount).toFixed(2)}</strong><br>
                                <a href="receipt.php?order_id=${order.id}" target="_blank" style="font-size:0.8rem;">View Receipt</a>
                            </div>
                        </div>
                    `;
                });
            } catch(e) {
                list.innerHTML = 'Error loading history';
            }
        }

        function searchCustomers(term) {
             fetch(`api/customers.php?action=search&term=${term}`)
             .then(r => r.json())
             .then(data => renderCustomers(data));
        }

        document.getElementById('searchInput').addEventListener('input', (e) => {
            if (e.target.value.length > 1) searchCustomers(e.target.value);
            else if (e.target.value.length === 0) loadCustomers();
        });

        function openModal() {
            modal.style.display = 'flex';
            form.reset();
            document.querySelector('[name=action]').value = 'add';
            document.getElementById('modalTitle').innerText = 'Add Customer';
        }
        function closeModal() { modal.style.display = 'none'; }

        function editUser(user) {
            openModal();
            document.getElementById('modalTitle').innerText = 'Edit Customer';
            document.querySelector('[name=action]').value = 'update';
            document.querySelector('[name=id]').value = user.id;
            document.querySelector('[name=name]').value = user.name;
            document.querySelector('[name=phone]').value = user.phone;
            document.querySelector('[name=email]').value = user.email;
            document.querySelector('[name=notes]').value = user.notes;
        }

        form.onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(form);
            const res = await fetch('api/customers.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                closeModal();
                loadCustomers();
            } else {
                alert('Error saving customer');
            }
        };
    </script>
</body>
</html>
