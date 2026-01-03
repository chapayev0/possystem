<?php
// reports.php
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
    <title>Analytics - CloudPOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9fa; margin: 0; display: flex; height: 100vh; overflow: hidden; }
        .sidebar { width: 250px; background: white; border-right: 1px solid #ddd; padding: 20px; display: flex; flex-direction: column; gap: 10px; }
        .sidebar a { text-decoration: none; color: #333; padding: 10px; border-radius: 5px; display: block; }
        .sidebar a:hover { background: #f0f0f0; }
        .sidebar a.active { background: #e8f0fe; color: #1a73e8; font-weight: 600; }
        
        .main { flex: 1; padding: 30px; overflow-y: auto; }
        
        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .stat-val { font-size: 1.8rem; font-weight: 700; color: #1a73e8; margin: 10px 0 5px 0; }
        .stat-label { color: #666; font-size: 0.9rem; }
        
        /* Charts */
        .charts-row { display: flex; gap: 20px; margin-bottom: 30px; flex-wrap: wrap; }
        .chart-container { flex: 1; min-width: 400px; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); height: 400px; }
        
        /* Tables */
        .data-section { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .data-table th, .data-table td { text-align: left; padding: 12px; border-bottom: 1px solid #eee; }
        .data-table th { color: #666; font-weight: 600; font-size: 0.9rem; }

        .date-filter { background: white; padding: 10px 20px; border-radius: 20px; border: 1px solid #ddd; display: inline-flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .date-filter input { border: 1px solid #ddd; padding: 5px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>CloudPOS</h2>
        <a href="pos.php">POS</a>
        <a href="inventory.php">Inventory</a>
        <a href="customers.php">Customers</a>
        <a href="reports.php" class="active">Reports & Analytics</a>
        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a href="users.php">Users (Admin)</a>
        <a href="logs.php">Activity Logs</a>
        <?php endif; ?>
        <a href="logout.php" style="margin-top: auto; color: red;">Logout</a>
    </div>

    <div class="main">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h1>Sales Dashboard</h1>
            <div class="date-filter">
                <label>From: <input type="date" id="start" value="<?php echo date('Y-m-01'); ?>"></label>
                <label>To: <input type="date" id="end" value="<?php echo date('Y-m-d'); ?>"></label>
                <button onclick="loadDashboard()" style="background:#1a73e8; color:white; border:none; padding:6px 15px; border-radius:4px; cursor:pointer;">Update</button>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Sales</div>
                <div class="stat-val" id="totalSales">$0.00</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Transactions</div>
                <div class="stat-val" id="totalOrders">0</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Gross Profit (Est)</div>
                <div class="stat-val" id="totalProfit" style="color:green;">$0.00</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Avg Order Value</div>
                <div class="stat-val" id="avgOrder">$0.00</div>
            </div>
        </div>

        <div class="charts-row">
            <div class="chart-container">
                <h3>Revenue Over Time</h3>
                <canvas id="revenueChart"></canvas>
            </div>
            <div class="chart-container">
                <h3>Payment Methods</h3>
                <canvas id="paymentChart"></canvas>
            </div>
        </div>

        <div class="charts-row">
            <div class="chart-container">
                <h3>Top Selling Products</h3>
                <canvas id="topProductsChart"></canvas>
            </div>
            <div class="container" style="flex:1; background:white; padding:20px; border-radius:10px; box-shadow:0 1px 3px rgba(0,0,0,0.1);">
                <h3>Employee Performance</h3>
                <table class="data-table">
                    <thead><tr><th>Name</th><th>Sales</th><th>Revenue</th></tr></thead>
                    <tbody id="employeeTable"></tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        let revenueChartInst = null;
        let paymentChartInst = null;
        let topProdChartInst = null;

        document.addEventListener('DOMContentLoaded', loadDashboard);

        async function loadDashboard() {
            const start = document.getElementById('start').value;
            const end = document.getElementById('end').value;
            const q = `?start=${start}&end=${end}`;

            // 1. Summary
            const sumRes = await fetch('api/reports.php' + q + '&type=summary');
            const summary = await sumRes.json();
            document.getElementById('totalSales').innerText = '$' + (parseFloat(summary.total_sales || 0).toFixed(2));
            document.getElementById('totalOrders').innerText = summary.total_orders;
            document.getElementById('totalProfit').innerText = '$' + (parseFloat(summary.gross_profit || 0).toFixed(2));
            document.getElementById('avgOrder').innerText = '$' + (parseFloat(summary.avg_order_value || 0).toFixed(2));

            // 2. Revenue Chart
            const revRes = await fetch('api/reports.php' + q + '&type=chart_sales');
            const revData = await revRes.json();
            updateRevenueChart(revData);

            // 3. Payment Chart
            const payRes = await fetch('api/reports.php' + q + '&type=chart_payments');
            const payData = await payRes.json();
            updatePaymentChart(payData);

            // 4. Top Products
            const topRes = await fetch('api/reports.php' + q + '&type=top_products');
            const topData = await topRes.json();
            updateTopProducts(topData);

            // 5. Employees
            const empRes = await fetch('api/reports.php' + q + '&type=employees');
            const empData = await empRes.json();
            const tb = document.getElementById('employeeTable');
            tb.innerHTML = '';
            empData.forEach(e => {
                tb.innerHTML += `<tr><td>${e.username}</td><td>${e.orders_count}</td><td>$${parseFloat(e.total_sales).toFixed(2)}</td></tr>`;
            });
        }

        function updateRevenueChart(data) {
            const ctx = document.getElementById('revenueChart');
            if (revenueChartInst) revenueChartInst.destroy();
            revenueChartInst = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.map(d => d.date),
                    datasets: [{
                        label: 'Revenue',
                        data: data.map(d => d.revenue),
                        borderColor: '#1a73e8',
                        backgroundColor: 'rgba(26, 115, 232, 0.1)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }

        function updatePaymentChart(data) {
            const ctx = document.getElementById('paymentChart');
            if (paymentChartInst) paymentChartInst.destroy();
            paymentChartInst = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: data.map(d => d.payment_method),
                    datasets: [{
                        data: data.map(d => d.count),
                        backgroundColor: ['#ea4335', '#fbbc04', '#34a853', '#4285f4']
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }

        function updateTopProducts(data) {
            const ctx = document.getElementById('topProductsChart');
            if (topProdChartInst) topProdChartInst.destroy();
            topProdChartInst = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.map(d => d.name),
                    datasets: [{
                        label: 'Units Sold',
                        data: data.map(d => d.qty_sold),
                        backgroundColor: '#34a853'
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }
    </script>
</body>
</html>
