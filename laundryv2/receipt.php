<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
requireLogin();

$orderId = (int) ($_GET['order_id'] ?? 0);
$pdo = getPDO();

$stmt = $pdo->prepare("
    SELECT o.*, c.name AS customer_name, c.contact_number, p.amount_paid, p.change_amount, p.payment_method, p.payment_date
    FROM orders o
    INNER JOIN customers c ON c.customer_id = o.customer_id
    LEFT JOIN payments p ON p.order_id = o.order_id
    WHERE o.order_id = :id
");
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    exit('Order not found.');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?= e((string) $orderId) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body onload="window.print()">
<div class="container py-4">
    <div class="card">
        <div class="card-body">
            <h3 class="text-center">Laundry Shop Receipt</h3>
            <hr>
            <p><strong>Order #:</strong> <?= e((string) $order['order_id']) ?></p>
            <p><strong>Customer:</strong> <?= e($order['customer_name']) ?> (<?= e($order['contact_number']) ?>)</p>
            <p><strong>Service:</strong> <?= e($order['service_type']) ?></p>
            <p><strong>Weight:</strong> <?= e((string) $order['total_weight']) ?> kg</p>
            <p><strong>Status:</strong> <?= e($order['status']) ?></p>
            <p><strong>Total:</strong> <?= e(peso((float) $order['total_price'])) ?></p>
            <p><strong>Paid:</strong> <?= e(peso((float) ($order['amount_paid'] ?? 0))) ?></p>
            <p><strong>Change:</strong> <?= e(peso((float) ($order['change_amount'] ?? 0))) ?></p>
            <p><strong>Method:</strong> <?= e((string) ($order['payment_method'] ?? 'N/A')) ?></p>
            <p><strong>Date:</strong> <?= e((string) ($order['payment_date'] ?? $order['date_created'])) ?></p>
            <hr>
            <p class="text-center mb-0">Thank you for choosing our laundry service!</p>
        </div>
    </div>
</div>
</body>
</html>

