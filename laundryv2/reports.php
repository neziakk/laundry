<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
requireLogin();

$pdo = getPDO();
try {
    $pdo->exec('ALTER TABLE orders ADD COLUMN IF NOT EXISTS ready_at DATETIME NULL AFTER date_created');
} catch (Throwable $e) {
    // Ignore schema sync errors; app remains usable even if migration is managed externally.
}

$period = $_GET['period'] ?? 'monthly';
$formats = ['daily' => '%Y-%m-%d', 'weekly' => '%x-%v', 'monthly' => '%Y-%m'];
$format = $formats[$period] ?? $formats['daily'];

$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(payment_date, '{$format}') AS period_label,
           COUNT(*) AS total_payments,
           SUM(amount_paid - change_amount) AS net_sales
    FROM payments
    GROUP BY period_label
    ORDER BY period_label DESC
    LIMIT 20
");
$stmt->execute();
$salesRows = $stmt->fetchAll();

$totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalClaimed = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status='Claimed'")->fetchColumn();
$pending = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('Pending','Washing','Drying','Ready')")->fetchColumn();

$inventoryUsage = $pdo->query("
    SELECT item_name, SUM(quantity_used) AS total_used
    FROM inventory_logs
    GROUP BY item_name
    ORDER BY total_used DESC
")->fetchAll();

$monthlyChartRows = $pdo->query("
    SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month_key,
           SUM(amount_paid - change_amount) AS net_sales
    FROM payments
    GROUP BY month_key
    ORDER BY month_key ASC
")->fetchAll();

$chartLabels = [];
$chartData = [];
foreach ($monthlyChartRows as $chartRow) {
    $monthText = DateTime::createFromFormat('Y-m', $chartRow['month_key']);
    $chartLabels[] = $monthText ? $monthText->format('M Y') : $chartRow['month_key'];
    $chartData[] = (float) $chartRow['net_sales'];
}

$clothesStatusRows = $pdo->query("
    SELECT
        o.order_id,
        c.name AS customer_name,
        o.status,
        o.ready_at,
        CASE
            WHEN o.status = 'Claimed' THEN 'Claimed by customer'
            WHEN o.status = 'Ready' THEN 'Not yet received'
            ELSE 'In process'
        END AS pickup_status,
        CASE
            WHEN o.status = 'Ready' THEN TIMESTAMPDIFF(DAY, COALESCE(o.ready_at, o.date_created), NOW())
            ELSE NULL
        END AS days_since_ready
    FROM orders o
    INNER JOIN customers c ON c.customer_id = o.customer_id
    ORDER BY o.order_id DESC
")->fetchAll();

require_once __DIR__ . '/partials/header.php';
?>
<h2 class="mb-3">Reports</h2>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><h6>Total Orders</h6><h4><?= e((string) $totalOrders) ?></h4></div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><h6>Claimed Orders</h6><h4><?= e((string) $totalClaimed) ?></h4></div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><h6>Pending Pipeline</h6><h4><?= e((string) $pending) ?></h4></div></div></div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <?php if (($_SESSION['user']['role'] ?? '') === 'Admin'): ?>
            <form method="GET" class="row g-2 align-items-center form-with-image">
                <div class="col-md-3">
                    <select name="period" class="form-select">
                        <option value="monthly" <?= $period === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                        <option value="daily" <?= $period === 'daily' ? 'selected' : '' ?>>Daily</option>
                        <option value="weekly" <?= $period === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Apply</button></div>
            </form>
        <?php else: ?>
            <div class="alert alert-secondary mb-0">
                Reports filters are available for Admin accounts only.
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header"><strong>Monthly Sales Overview</strong></div>
    <div class="card-body">
        <canvas id="monthlySalesChart" height="100"></canvas>
        <div class="small text-muted mt-2">Shows net sales trend for each month based on recorded payments.</div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header"><strong>Sales Report</strong></div>
    <div class="card-body table-responsive">
        <table class="table table-striped">
            <thead><tr><th>Period</th><th>Total Transactions</th><th>Net Sales</th></tr></thead>
            <tbody>
            <?php foreach ($salesRows as $row): ?>
                <tr>
                    <td><?= e($row['period_label']) ?></td>
                    <td><?= e((string) $row['total_payments']) ?></td>
                    <td><?= e(peso((float) $row['net_sales'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><strong>Inventory Usage</strong></div>
    <div class="card-body table-responsive">
        <table class="table table-bordered">
            <thead><tr><th>Item</th><th>Total Used</th></tr></thead>
            <tbody>
            <?php foreach ($inventoryUsage as $usage): ?>
                <tr>
                    <td><?= e($usage['item_name']) ?></td>
                    <td><?= e(number_format((float) $usage['total_used'], 2)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="card shadow-sm mt-4">
    <div class="card-header"><strong>Clothes Pickup Status</strong></div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-striped">
            <thead>
            <tr>
                <th>Order #</th>
                <th>Customer</th>
                <th>Order Status</th>
                <th>Pickup Status</th>
                <th>Ready Since</th>
                <th>Days Since Ready</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($clothesStatusRows as $row): ?>
                <tr>
                    <td><?= e((string) $row['order_id']) ?></td>
                    <td><?= e($row['customer_name']) ?></td>
                    <td><?= e($row['status']) ?></td>
                    <td><?= e($row['pickup_status']) ?></td>
                    <td><?= e($row['ready_at'] ? (string) $row['ready_at'] : '-') ?></td>
                    <td>
                        <?php if ($row['days_since_ready'] !== null): ?>
                            <?= e((string) $row['days_since_ready']) ?> day(s)
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const chartLabels = <?= json_encode($chartLabels, JSON_UNESCAPED_SLASHES) ?>;
    const chartData = <?= json_encode($chartData, JSON_UNESCAPED_SLASHES) ?>;
    const chartCanvas = document.getElementById('monthlySalesChart');

    let monthlyChart = null;
    if (chartCanvas && chartLabels.length > 0) {
        monthlyChart = new Chart(chartCanvas, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [
                    {
                        label: 'Net Sales (Monthly)',
                        data: chartData,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.15)',
                        borderWidth: 3,
                        tension: 0.25,
                        fill: true,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: true, position: 'top' }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (value) =>
                                'PHP ' + Number(value).toLocaleString(undefined, {
                                    minimumFractionDigits: 0,
                                    maximumFractionDigits: 0
                                })
                        }
                    }
                }
            }
        });
    }
</script>
<?php require_once __DIR__ . '/partials/footer.php'; ?>

