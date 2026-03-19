<?php
$current_page = basename($_SERVER['PHP_SELF']);
$sidebar_username = $_SESSION['username'] ?? 'User';
$sidebar_role = ucfirst($_SESSION['role'] ?? '');
if (empty($sidebar_role)) {
    // Default fallback if not set properly in some pages
    $sidebar_role = 'Staff'; 
}
?>
<style>
/* Sidebar Variables */
:root {
    --sidebar-primary: #1a73e8;
    --sidebar-bg-main: #ffffff;
    --sidebar-bg-secondary: #f8f9fa;
    --sidebar-bg-hover: #f1f3f4;
    --sidebar-text-primary: #202124;
    --sidebar-text-secondary: #5f6368;
    --sidebar-border-color: #dadce0;
    --sidebar-border-light: #e8eaed;
    --sidebar-accent: #ea4335;
}

/* Sidebar Box Model Reset */
.pos-sidebar * {
    box-sizing: border-box;
}

/* Sidebar Styles */
.pos-sidebar { 
    width: 260px; 
    background: var(--sidebar-bg-main); 
    border-right: 1px solid var(--sidebar-border-color); 
    display: flex; 
    flex-direction: column; 
    flex-shrink: 0; 
    height: 100vh; 
    font-family: 'Inter', sans-serif;
}
.pos-sidebar-header { 
    padding: 20px 24px; 
    border-bottom: 1px solid var(--sidebar-border-light); 
}
.pos-sidebar-logo { 
    font-size: 1.5rem; 
    font-weight: 600; 
    color: var(--sidebar-primary); 
    margin: 0;
}
.pos-sidebar-nav { 
    flex: 1; 
    padding: 16px 12px; 
    overflow-y: auto; 
}
.pos-nav-item { 
    padding: 10px 16px; 
    margin-bottom: 4px; 
    border-radius: 8px; 
    color: var(--sidebar-text-secondary); 
    display: flex; 
    align-items: center; 
    gap: 12px; 
    cursor: pointer; 
    text-decoration: none; 
    font-weight: 500; 
    transition: background 0.2s, color 0.2s;
}
.pos-nav-item:hover { 
    background: var(--sidebar-bg-hover); 
    color: var(--sidebar-text-primary); 
}
.pos-nav-item.active { 
    background: var(--sidebar-primary); 
    color: white; 
}
.pos-sidebar-footer { 
    padding: 12px; 
    border-top: 1px solid var(--sidebar-border-light); 
}
.pos-user-info { 
    display: flex; 
    align-items: center; 
    gap: 12px; 
    padding: 10px; 
    background: var(--sidebar-bg-secondary); 
    border-radius: 8px; 
}
.pos-user-avatar { 
    width: 40px; 
    height: 40px; 
    border-radius: 50%; 
    background: var(--sidebar-primary); 
    color: white; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    font-weight: 600; 
    flex-shrink: 0;
}
.pos-user-details h4 { 
    margin: 0; 
    font-size: 1rem; 
    color: var(--sidebar-text-primary); 
    line-height: 1.2;
}
.pos-user-details p { 
    margin: 0; 
    font-size: 0.85rem; 
    color: var(--sidebar-text-secondary); 
    margin-top: 2px;
}
</style>

<aside class="pos-sidebar">
    <div class="pos-sidebar-header">
        <div class="pos-sidebar-logo">CloudPOS</div>
    </div>
    <nav class="pos-sidebar-nav">
        <a href="pos.php" class="pos-nav-item <?= $current_page == 'pos.php' ? 'active' : '' ?>">POS</a>
        <a href="inventory.php" class="pos-nav-item <?= $current_page == 'inventory.php' ? 'active' : '' ?>">Inventory</a>
        <a href="customers.php" class="pos-nav-item <?= $current_page == 'customers.php' ? 'active' : '' ?>">Customers</a>
        <a href="reports.php" class="pos-nav-item <?= $current_page == 'reports.php' ? 'active' : '' ?>">Reports</a>
        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a href="users.php" class="pos-nav-item <?= $current_page == 'users.php' ? 'active' : '' ?>">Users (Admin)</a>
        <a href="logs.php" class="pos-nav-item <?= $current_page == 'logs.php' ? 'active' : '' ?>">Activity Log</a>
        <a href="settings.php" class="pos-nav-item <?= $current_page == 'settings.php' ? 'active' : '' ?>">Settings</a>
        <?php endif; ?>
    </nav>
    <div class="pos-sidebar-footer">
        <div class="pos-user-info">
            <div class="pos-user-avatar"><?= strtoupper(substr($sidebar_username, 0, 1)) ?></div>
            <div class="pos-user-details">
                <h4><?= htmlspecialchars($sidebar_username) ?></h4>
                <p><?= htmlspecialchars($sidebar_role) ?></p>
            </div>
        </div>
        <a href="logout.php" style="display: block; text-align: center; margin-top: 10px; color: var(--sidebar-accent); text-decoration: none; font-size: 0.85rem; padding: 5px;">Logout</a>
    </div>
</aside>
