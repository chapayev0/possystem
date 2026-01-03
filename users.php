<?php
// users.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: pos.php"); // Redirect non-admins
    exit;
}
require_once 'config/db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - CloudPOS</title>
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
        .btn-danger { background: #ea4335; }
        
        .user-table { width: 100%; border-collapse: collapse; background: white; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; }
        .user-table th, .user-table td { text-align: left; padding: 15px; border-bottom: 1px solid #eee; }
        .user-table th { background: #f8f9fa; font-weight: 600; color: #555; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; padding: 30px; border-radius: 10px; width: 400px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>CloudPOS</h2>
        <a href="pos.php">POS</a>
        <a href="inventory.php">Inventory</a>
        <a href="customers.php">Customers</a>
        <a href="reports.php">Reports</a>
        <a href="users.php" class="active">Users (Admin)</a>
        <a href="logout.php" style="margin-top: auto; color: red;">Logout</a>
    </div>

    <div class="main">
        <div class="header">
            <div>
                <h1>User Management</h1>
                <p>Manage access for Cashiers, Stock Managers, and Admins</p>
            </div>
            <button class="btn" onclick="openModal()">+ Add User</button>
        </div>

        <table class="user-table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="userTableBody">
                <!-- Loaded via JS -->
            </tbody>
        </table>
    </div>

    <!-- Add User Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <h2>Add New User</h2>
            <form id="userForm">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role">
                        <option value="cashier">Cashier</option>
                        <option value="stock_manager">Stock Manager</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" style="background:transparent; border:none; cursor:pointer;" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn">Create User</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', loadUsers);

        async function loadUsers() {
            const res = await fetch('api/users.php');
            const users = await res.json();
            const tbody = document.getElementById('userTableBody');
            tbody.innerHTML = '';
            users.forEach(u => {
                tbody.innerHTML += `
                    <tr>
                        <td><b>${u.username}</b></td>
                        <td><span style="padding:4px 8px; border-radius:15px; background:${getRoleColor(u.role)}; font-size:0.85rem;">${u.role.toUpperCase()}</span></td>
                        <td>${new Date(u.created_at).toLocaleDateString()}</td>
                        <td>
                            <button class="btn btn-danger" style="padding:5px 10px; font-size:0.8rem;" onclick="deleteUser(${u.id})">Delete</button>
                        </td>
                    </tr>
                `;
            });
        }

        function getRoleColor(role) {
            if(role === 'admin') return '#fce8b2';
            if(role === 'stock_manager') return '#e6c9a8';
            return '#ceead6';
        }

        function openModal() { document.getElementById('userModal').style.display = 'flex'; }
        function closeModal() { document.getElementById('userModal').style.display = 'none'; }

        document.getElementById('userForm').onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const res = await fetch('api/users.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                closeModal();
                e.target.reset();
                loadUsers();
            } else {
                alert('Error: ' + (data.error || 'Failed'));
            }
        };

        async function deleteUser(id) {
            if(!confirm('Are you sure you want to delete this user?')) return;
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', id);
            const res = await fetch('api/users.php', { method: 'POST', body: formData });
            loadUsers();
        }
    </script>
</body>
</html>
