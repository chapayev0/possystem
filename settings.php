<?php
// settings.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: pos.php"); // Redirect non-admins
    exit;
}
require_once 'config/db_connect.php';

// Fetch Current Settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$tax_rate = $settings['tax_rate'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - CloudPOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9fa; margin: 0; display: flex; height: 100vh; }
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        .header { margin-bottom: 30px; }
        .card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); max-width: 600px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; }
        .btn { padding: 10px 20px; background: #1a73e8; color: white; border: none; border-radius: 5px; cursor: pointer; display: inline-block; }
        .alert { padding: 10px; margin-bottom: 20px; border-radius: 5px; display: none; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="header">
            <h1>System Settings</h1>
            <p>Configure global application settings</p>
        </div>

        <div class="card">
            <div id="alertBox" class="alert"></div>
            <form id="settingsForm">
                <h2>Tax Configuration</h2>
                <div class="form-group">
                    <label>Global Tax Rate (%)</label>
                    <input type="number" step="0.01" name="tax_rate" required value="<?php echo htmlspecialchars($tax_rate); ?>">
                    <small style="color: #666; margin-top: 5px; display: block;">This tax rate will be applied by default to all new orders.</small>
                </div>
                
                <button type="submit" class="btn" id="saveBtn">Save Settings</button>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('settingsForm').onsubmit = async (e) => {
            e.preventDefault();
            const btn = document.getElementById('saveBtn');
            const alertBox = document.getElementById('alertBox');
            
            btn.disabled = true;
            btn.textContent = 'Saving...';
            alertBox.style.display = 'none';

            const formData = new FormData(e.target);
            try {
                const res = await fetch('api/save_settings.php', { method: 'POST', body: formData });
                const data = await res.json();
                
                if (data.success) {
                    alertBox.textContent = 'Settings saved successfully!';
                    alertBox.className = 'alert alert-success';
                } else {
                    alertBox.textContent = 'Error: ' + data.error;
                    alertBox.className = 'alert alert-error';
                }
            } catch (err) {
                alertBox.textContent = 'Network error saving settings.';
                alertBox.className = 'alert alert-error';
            }
            
            alertBox.style.display = 'block';
            btn.disabled = false;
            btn.textContent = 'Save Settings';
        };
    </script>
</body>
</html>
