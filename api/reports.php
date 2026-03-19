<?php
// api/reports.php
header('Content-Type: application/json');
require_once '../config/db_connect.php';

$type = $_GET['type'] ?? 'summary';
$start = $_GET['start'] ?? date('Y-m-d');
$end = $_GET['end'] ?? date('Y-m-d');

// Ensure end date covers the full day
$endQuery = "$end 23:59:59";
$startQuery = "$start 00:00:00";

// Role-Based Filtering
session_start();
$requestUserId = $_GET['user_id'] ?? 'all';
$userFilter = "";
$uParams = [];

// If Cashier, force ONLY their data
if (isset($_SESSION['role']) && $_SESSION['role'] === 'cashier') {
    $userFilter = " AND user_id = ? ";
    $uParams[] = $_SESSION['user_id'];
}
// If Admin selects specific user
elseif ($requestUserId !== 'all') {
    $userFilter = " AND user_id = ? ";
    $uParams[] = $requestUserId;
}

// Helper to merge params
function getParams($dates, $u) {
    return array_merge($dates, $u);
}

try {
    if ($type === 'summary') {
        // Total Sales & Count
        $stmt = $pdo->prepare("SELECT 
            COUNT(*) as total_orders, 
            SUM(total_amount) as total_sales,
            AVG(total_amount) as avg_order_value
        FROM orders 
        WHERE created_at BETWEEN ? AND ? AND status = 'completed' $userFilter");
        $stmt->execute(getParams([$startQuery, $endQuery], $uParams));
        $data = $stmt->fetch();
        
        // Profit (Estimated based on current cost) 
        // Gross Profit = (Total Rev - Discounts) - (Quantity * Cost Price)
        // Taking discount into account by looking at the order's total vs subtotal
        $profitStmt = $pdo->prepare("SELECT 
            SUM( (oi.quantity * oi.price) - (oi.quantity * p.cost_price) ) as raw_profit
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        WHERE o.created_at BETWEEN ? AND ? AND o.status = 'completed'");
        $profitStmt->execute([$startQuery, $endQuery]);
        $rawProfit = $profitStmt->fetchColumn() ?: 0;
        
        // Subtract discounts to get true gross profit
        // We need the sum of discounts for these orders
        $discStmt = $pdo->prepare("SELECT SUM(discount_amount) FROM orders WHERE created_at BETWEEN ? AND ? AND status = 'completed' $userFilter");
        $discStmt->execute(getParams([$startQuery, $endQuery], $uParams));
        $totalDiscount = $discStmt->fetchColumn() ?: 0;

        $data['gross_profit'] = $rawProfit - $totalDiscount;

        echo json_encode($data);
    }
    elseif ($type === 'chart_sales') {
        // Group by Date
        $stmt = $pdo->prepare("SELECT 
            DATE(created_at) as date, 
            SUM(total_amount) as revenue 
        FROM orders 
        WHERE created_at BETWEEN ? AND ? AND status = 'completed'
        GROUP BY DATE(created_at)
        ORDER BY date ASC");
        $stmt->execute([$startQuery, $endQuery]);
        echo json_encode($stmt->fetchAll());
    }
    elseif ($type === 'chart_payments') {
        // Payment Methods
        $stmt = $pdo->prepare("SELECT 
            payment_method, 
            COUNT(*) as count,
            SUM(total_amount) as total
        FROM orders 
        WHERE created_at BETWEEN ? AND ? AND status = 'completed'
        GROUP BY payment_method");
        $stmt->execute([$startQuery, $endQuery]);
        echo json_encode($stmt->fetchAll());
    }
    elseif ($type === 'top_products') {
        // Best Sellers
        $stmt = $pdo->prepare("SELECT 
            p.name, 
            SUM(oi.quantity) as qty_sold,
            SUM(oi.quantity * oi.price) as revenue
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON oi.product_id = p.id
        WHERE o.created_at BETWEEN ? AND ? AND o.status = 'completed'
        GROUP BY p.id
        ORDER BY qty_sold DESC
        LIMIT 5");
        $stmt->execute([$startQuery, $endQuery]);
        echo json_encode($stmt->fetchAll());
    }
    elseif ($type === 'employees') {
        // Sales by User
        $stmt = $pdo->prepare("SELECT 
            u.username,
            COUNT(o.id) as orders_count,
            SUM(o.total_amount) as total_sales
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.created_at BETWEEN ? AND ? AND o.status = 'completed'
        GROUP BY u.id
        ORDER BY total_sales DESC");
        $stmt->execute([$startQuery, $endQuery]);
        echo json_encode($stmt->fetchAll());
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
