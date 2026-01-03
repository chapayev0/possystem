<?php
// logs.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: pos.php");
    exit;
}
require_once 'config/db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - CloudPOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9fa; margin: 0; display: flex; height: 100vh; }
        .sidebar { width: 250px; background: white; border-right: 1px solid #ddd; padding: 20px; display: flex; flex-direction: column; gap: 10px; }
        .sidebar a { text-decoration: none; color: #333; padding: 10px; border-radius: 5px; display: block; }
        .sidebar a:hover { background: #f0f0f0; }
        .sidebar a.active { background: #e8f0fe; color: #1a73e8; font-weight: 600; }
        
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        .log-table { width: 100%; border-collapse: collapse; background: white; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; margin-top: 20px; }
        .log-table th, .log-table td { text-align: left; padding: 12px; border-bottom: 1px solid #eee; font-size: 0.9rem; }
        .log-table th { background: #f1f3f4; font-weight: 600; color: #555; }
        .code-block { font-family: monospace; background: #eee; padding: 2px 5px; border-radius: 4px; font-size: 0.8rem; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>CloudPOS</h2>
        <a href="pos.php">POS</a>
        <a href="inventory.php">Inventory</a>
        <a href="customers.php">Customers</a>
        <a href="reports.php">Reports</a>
        <a href="users.php">Users</a>
        <a href="logs.php" class="active">Activity Logs</a>
        <a href="logout.php" style="margin-top: auto; color: red;">Logout</a>
    </div>

    <div class="main">
        <h1>System Activity Logs</h1>
        <p>Audit trail of user actions</p>

        <table class="log-table">
            <thead>
                <tr>
                    <th width="150">Date</th>
                    <th width="120">User</th>
                    <th width="150">Action</th>
                    <th>Details</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody id="logBody"></tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', loadLogs);

        async function loadLogs() {
            const res = await fetch('api/logs.php');
            const logs = await res.json();
            const tbody = document.getElementById('logBody');
            tbody.innerHTML = '';
            logs.forEach(l => {
                tbody.innerHTML += `
                    <tr>
                        <td>${new Date(l.created_at).toLocaleString()}</td>
                        <td><b>${l.username || 'System'}</b></td>
                        <td style="color:#1a73e8;">${l.action}</td>
                        <td style="color:#555;">${l.details || '-'}</td>
                        <td style="color:#888; font-size:0.8rem;">${l.ip_address}</td>
                    </tr>
                `;
            });
        }
    </script>
</body>
</html>
