<?php
// receipt.php
require_once 'config/db_connect.php';

if (!isset($_GET['order_id'])) {
    die("Order ID missing");
}

$orderId = $_GET['order_id'];

// Fetch Order
$stmt = $pdo->prepare("
    SELECT o.*, u.username as cashier_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    die("Order not found");
}

// Fetch Items
$stmt = $pdo->prepare("
    SELECT oi.*, p.name 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$orderId]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?php echo $orderId; ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; background: #e0e0e0; min-height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; }
        .receipt-container { background: white; width: 300px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 1px dashed #000; padding-bottom: 10px; }
        .store-name { font-size: 1.2rem; font-weight: bold; margin-bottom: 5px; }
        .meta { font-size: 0.8rem; color: #555; }
        .items { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 0.9rem; }
        .items th { text-align: left; border-bottom: 1px solid #000; }
        .items td { padding: 4px 0; }
        .totals { border-top: 1px dashed #000; padding-top: 10px; font-size: 0.9rem; }
        .row { display: flex; justify-content: space-between; margin-bottom: 4px; }
        .total-row { font-weight: bold; font-size: 1.1rem; margin-top: 8px; }
        .footer { text-align: center; margin-top: 20px; font-size: 0.8rem; color: #555; }
        .btn-print { display: block; width: 100%; padding: 10px; background: #333; color: white; text-align: center; text-decoration: none; margin-top: 20px; font-family: sans-serif; cursor: pointer; border: none; }
        .btn-back { display: block; width: 100%; text-align: center; margin-top: 10px; color: #555; text-decoration: none; font-family: sans-serif; font-size: 0.9rem; }
        
        @media print {
            body { background: white; }
            .receipt-container { box-shadow: none; width: 100%; }
            .btn-print, .btn-back { display: none; }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="header">
            <div class="store-name">CloudPOS Coffee</div>
            <div class="meta">123 Brew Street, Caffeine City</div>
            <div class="meta">Tel: (555) 123-4567</div>
        </div>
        
        <div class="meta" style="margin-bottom: 15px;">
            Order #: <?php echo $orderId; ?><br>
            Date: <?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?><br>
            Cashier: <?php echo htmlspecialchars($order['cashier_name'] ?? 'Unknown'); ?>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th style="width: 50%;">Item</th>
                    <th style="width: 25%; text-align: center;">Qty</th>
                    <th style="width: 25%; text-align: right;">Price</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                    <td style="text-align: center;"><?php echo $item['quantity']; ?></td>
                    <td style="text-align: right;"><?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals">
            <div class="row">
                <span>Subtotal</span>
                <span>$<?php echo number_format($order['subtotal'], 2); ?></span>
            </div>
            <?php if (isset($order['discount_amount']) && $order['discount_amount'] > 0): ?>
            <div class="row" style="color:var(--danger, #dc3545);">
                <span>Discount</span>
                <span>-$<?php echo number_format($order['discount_amount'], 2); ?></span>
            </div>
            <?php endif; ?>
            <div class="row">
                <span>Tax</span>
                <span>$<?php echo number_format($order['tax_amount'], 2); ?></span>
            </div>
            <div class="row total-row">
                <span>Total</span>
                <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
            </div>
             <div class="row" style="font-size: 0.8rem; margin-top: 5px;">
                <span>Payment</span>
                <span><?php echo ucfirst($order['payment_method']); ?></span>
            </div>
            <?php if($order['payment_method'] === 'split'): 
                $pmStmt = $pdo->prepare("SELECT * FROM order_payments WHERE order_id = ?");
                $pmStmt->execute([$orderId]);
                $payments = $pmStmt->fetchAll();
                foreach($payments as $pm):
            ?>
            <div class="row" style="font-size: 0.8rem; color:#555;">
                <span style="padding-left:10px;">- <?php echo ucfirst($pm['payment_method']); ?></span>
                <span>$<?php echo number_format($pm['amount'], 2); ?></span>
            </div>
            <?php endforeach; endif; ?>
        </div>

        <div class="footer">
            Thank you for your business!<br>
            Please come again.
        </div>

        <button class="btn-print" onclick="window.print()">Print Receipt</button>
        <a href="pos.php" class="btn-back">Back to POS</a>
    </div>
</body>
</html>
