<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
requireLogin();

$pdo = getPDO();
$today = date('Y-m-d');

$totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('Pending','Washing','Drying','Ready')")->fetchColumn();
$claimedOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Claimed'")->fetchColumn();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE DATE(payment_date) = :today');
$stmt->execute(['today' => $today]);
$todaySales = (float) $stmt->fetchColumn();

$recentOrders = $pdo->query("
    SELECT o.order_id, c.name AS customer_name, o.service_type, o.total_price, o.status, o.date_created
    FROM orders o
    INNER JOIN customers c ON c.customer_id = o.customer_id
    ORDER BY o.order_id DESC
    LIMIT 10
")->fetchAll();

require_once __DIR__ . '/partials/header.php';
?>
<div class="dashboard-hero p-4 p-md-5 mb-4">
    <div class="d-flex justify-content-between flex-wrap align-items-center gap-2">
        <div>
            <h2 class="mb-2 text-white">Welcome back, <?= e($_SESSION['user']['username'] ?? 'User') ?>!</h2>
            <p class="mb-0 text-white-50">Monitor your laundry shop performance and operations in real time.</p>
        </div>
        <span class="text-white-50"><?= e(date('l, F j, Y g:i A')) ?></span>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm kpi-card kpi-primary text-white">
            <div class="card-body py-4">
                <h6 class="text-white-50">Total Orders</h6>
                <h3 class="mb-0"><?= e((string) $totalOrders) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm kpi-card kpi-warning text-dark">
            <div class="card-body py-4">
                <h6 class="text-dark-emphasis">Active Orders</h6>
                <h3 class="mb-0"><?= e((string) $pendingOrders) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm kpi-card kpi-success text-white">
            <div class="card-body py-4">
                <h6 class="text-white-50">Claimed Orders</h6>
                <h3 class="mb-0"><?= e((string) $claimedOrders) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm kpi-card kpi-dark text-white">
            <div class="card-body py-4">
                <h6 class="text-white-50">Today Sales</h6>
                <h3 class="mb-0"><?= e(peso($todaySales)) ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2">
            <a href="orders.php" class="btn btn-primary">+ New Order</a>
            <a href="customers.php" class="btn btn-outline-primary">Manage Customers</a>
            <a href="inventory.php" class="btn btn-outline-dark">Check Inventory</a>
            <a href="reports.php" class="btn btn-outline-success">View Reports</a>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <strong>Recent Orders</strong>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-striped align-middle">
            <thead>
            <tr>
                <th>#</th>
                <th>Customer</th>
                <th>Service</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($recentOrders as $row): ?>
                <tr>
                    <td><?= e((string) $row['order_id']) ?></td>
                    <td><?= e($row['customer_name']) ?></td>
                    <td><?= e($row['service_type']) ?></td>
                    <td><?= e(peso((float) $row['total_price'])) ?></td>
                    <td><span class="badge bg-info text-dark"><?= e($row['status']) ?></span></td>
                    <td><?= e($row['date_created']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>

