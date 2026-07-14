<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/sms.php';
requireLogin();

$pdo = getPDO();
try {
    $pdo->exec('ALTER TABLE orders ADD COLUMN IF NOT EXISTS ready_at DATETIME NULL AFTER date_created');
} catch (Throwable $e) {
    // Ignore schema sync errors; app remains usable even if migration is managed externally.
}
$allowedFlow = [
    'Pending' => 'Washing',
    'Washing' => 'Drying',
    'Drying' => 'Ready',
    'Ready' => 'Claimed',
    'Claimed' => 'Claimed',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_order') {
        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $serviceId = (int) ($_POST['service_id'] ?? 0);
        $totalWeight = (float) ($_POST['total_weight'] ?? 0);
        $description = trim($_POST['description'] ?? 'Laundry Items');

        $serviceStmt = $pdo->prepare('SELECT service_name, price_per_kilo FROM services WHERE service_id = :id');
        $serviceStmt->execute(['id' => $serviceId]);
        $service = $serviceStmt->fetch();

        if (!$service || $totalWeight <= 0 || $customerId <= 0) {
            setFlash('danger', 'Invalid order details.');
            redirect('orders.php');
        }

        $totalPrice = $totalWeight * (float) $service['price_per_kilo'];

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('
                INSERT INTO orders (customer_id, total_weight, service_type, total_price, status, date_created)
                VALUES (:customer_id, :total_weight, :service_type, :total_price, :status, NOW())
            ');
            $stmt->execute([
                'customer_id' => $customerId,
                'total_weight' => $totalWeight,
                'service_type' => $service['service_name'],
                'total_price' => $totalPrice,
                'status' => 'Pending',
            ]);

            $orderId = (int) $pdo->lastInsertId();
            $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, description, weight) VALUES (:order_id, :description, :weight)');
            $itemStmt->execute([
                'order_id' => $orderId,
                'description' => $description,
                'weight' => $totalWeight,
            ]);

            // Optional inventory usage deduction: detergent 0.05/kg, conditioner 0.03/kg
            $deductions = [
                'Detergent' => 0.05 * $totalWeight,
                'Fabric Conditioner' => 0.03 * $totalWeight,
            ];
            foreach ($deductions as $item => $used) {
                $invStmt = $pdo->prepare('UPDATE inventory SET quantity = GREATEST(quantity - :used, 0) WHERE item_name = :item');
                $invStmt->execute(['used' => $used, 'item' => $item]);

                $logStmt = $pdo->prepare('INSERT INTO inventory_logs (order_id, item_name, quantity_used, date_logged) VALUES (:order_id, :item, :used, NOW())');
                $logStmt->execute(['order_id' => $orderId, 'item' => $item, 'used' => $used]);
            }

            $pdo->commit();
            setFlash('success', "Order #{$orderId} created.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('danger', 'Unable to create order.');
        }
        redirect('orders.php');
    }

    if ($action === 'update_status') {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? '';
        $currentStatus = $_POST['current_status'] ?? '';

        if (($allowedFlow[$currentStatus] ?? '') !== $newStatus && $newStatus !== $currentStatus) {
            setFlash('danger', 'Invalid status transition.');
            redirect('orders.php');
        }

        $stmt = $pdo->prepare("
            UPDATE orders
            SET status = :new_status,
                ready_at = IF(:is_ready = 1, NOW(), ready_at)
            WHERE order_id = :id
        ");
        $stmt->execute([
            'new_status' => $newStatus,
            'is_ready' => $newStatus === 'Ready' ? 1 : 0,
            'id' => $orderId,
        ]);
        if ($newStatus === 'Ready') {
            $smsStmt = $pdo->prepare('
                SELECT c.contact_number, c.name
                FROM orders o
                INNER JOIN customers c ON c.customer_id = o.customer_id
                WHERE o.order_id = :id
            ');
            $smsStmt->execute(['id' => $orderId]);
            $smsData = $smsStmt->fetch();
            if ($smsData) {
                sendSmsNotification(
                    $smsData['contact_number'],
                    "Hi {$smsData['name']}, your laundry order #{$orderId} is now READY for pickup."
                );
            }
        }
        setFlash('success', "Order #{$orderId} status updated to {$newStatus}.");
        redirect('orders.php');
    }

    if ($action === 'pay_order') {
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $amountPaid = (float) ($_POST['amount_paid'] ?? 0);
        $paymentMethod = trim($_POST['payment_method'] ?? 'Cash');

        $stmt = $pdo->prepare('SELECT total_price FROM orders WHERE order_id = :id');
        $stmt->execute(['id' => $orderId]);
        $order = $stmt->fetch();

        if (!$order || $amountPaid <= 0) {
            setFlash('danger', 'Invalid payment.');
            redirect('orders.php');
        }

        $total = (float) $order['total_price'];
        if ($amountPaid < $total) {
            setFlash('danger', 'Insufficient payment amount.');
            redirect('orders.php');
        }

        $change = $amountPaid - $total;
        $stmt = $pdo->prepare('
            INSERT INTO payments (order_id, amount_paid, change_amount, payment_method, payment_date)
            VALUES (:order_id, :amount_paid, :change_amount, :payment_method, NOW())
            ON DUPLICATE KEY UPDATE
                amount_paid = VALUES(amount_paid),
                change_amount = VALUES(change_amount),
                payment_method = VALUES(payment_method),
                payment_date = NOW()
        ');
        $stmt->execute([
            'order_id' => $orderId,
            'amount_paid' => $amountPaid,
            'change_amount' => $change,
            'payment_method' => $paymentMethod,
        ]);
        setFlash('success', "Payment saved for order #{$orderId}. Change: " . peso($change));
        redirect('orders.php');
    }
}

$customers = $pdo->query('SELECT customer_id, name FROM customers ORDER BY name ASC')->fetchAll();
$services = $pdo->query('SELECT service_id, service_name, price_per_kilo FROM services ORDER BY service_id')->fetchAll();

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$params = [];
$conditions = [];
if ($search !== '') {
    $conditions[] = '(c.name LIKE :search_name OR CAST(o.order_id AS CHAR) LIKE :search_order_id)';
    $params['search_name'] = "%{$search}%";
    $params['search_order_id'] = "%{$search}%";
}
if ($statusFilter !== '') {
    $conditions[] = 'o.status = :status';
    $params['status'] = $statusFilter;
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$stmt = $pdo->prepare("
    SELECT o.*, c.name AS customer_name, p.amount_paid, p.change_amount
    FROM orders o
    INNER JOIN customers c ON c.customer_id = o.customer_id
    LEFT JOIN payments p ON p.order_id = o.order_id
    {$where}
    ORDER BY o.order_id DESC
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

require_once __DIR__ . '/partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Orders & POS</h2>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header"><strong>Create New Laundry Order</strong></div>
    <div class="card-body">
        <form method="POST" class="row g-2 form-with-image">
            <input type="hidden" name="action" value="create_order">
            <div class="col-md-3">
                <label class="form-label">Customer</label>
                <select class="form-select" name="customer_id" required>
                    <option value="">Select</option>
                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= e((string) $customer['customer_id']) ?>"><?= e($customer['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Service Type</label>
                <select class="form-select service-select" name="service_id" required>
                    <option value="">Select</option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?= e((string) $service['service_id']) ?>" data-price="<?= e((string) $service['price_per_kilo']) ?>">
                            <?= e($service['service_name']) ?> (<?= e(peso((float) $service['price_per_kilo'])) ?>/kg)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Weight (kg)</label>
                <input type="number" class="form-control weight-input" step="0.01" min="0.10" name="total_weight" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Item Description</label>
                <input type="text" class="form-control" name="description" placeholder="Clothes, blankets, uniforms">
            </div>
            <div class="col-md-1 d-grid">
                <label class="form-label">&nbsp;</label>
                <button class="btn btn-primary">Save</button>
            </div>
            <div class="col-12">
                <strong>Estimated Total: <span id="estimateTotal">PHP 0.00</span></strong>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 form-with-image">
            <div class="col-md-5"><input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search by order ID or customer"></div>
            <div class="col-md-3">
                <select class="form-select" name="status">
                    <option value="">All Statuses</option>
                    <?php foreach (['Pending', 'Washing', 'Drying', 'Ready', 'Claimed'] as $status): ?>
                        <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Filter</button></div>
            <div class="col-md-2 d-grid"><a href="orders.php" class="btn btn-outline-secondary">Reset</a></div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle">
            <thead>
            <tr>
                <th>#</th><th>Customer</th><th>Service</th><th>Weight</th><th>Total</th><th>Status</th><th>Payment</th><th>Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <?php
                $nextStatus = $allowedFlow[$order['status']] ?? $order['status'];
                $isPaid = $order['amount_paid'] !== null;
                ?>
                <tr>
                    <td><?= e((string) $order['order_id']) ?></td>
                    <td><?= e($order['customer_name']) ?></td>
                    <td><?= e($order['service_type']) ?></td>
                    <td><?= e((string) $order['total_weight']) ?> kg</td>
                    <td><?= e(peso((float) $order['total_price'])) ?></td>
                    <td><span class="badge bg-info text-dark"><?= e($order['status']) ?></span></td>
                    <td><?= $isPaid ? '<span class="badge bg-success">Paid</span>' : '<span class="badge bg-secondary">Unpaid</span>' ?></td>
                    <td class="d-flex gap-1 flex-wrap">
                        <?php if ($order['status'] !== 'Claimed'): ?>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="order_id" value="<?= e((string) $order['order_id']) ?>">
                            <input type="hidden" name="current_status" value="<?= e($order['status']) ?>">
                            <input type="hidden" name="new_status" value="<?= e($nextStatus) ?>">
                            <button class="btn btn-sm btn-outline-primary">Move to <?= e($nextStatus) ?></button>
                        </form>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-outline-success" data-bs-toggle="collapse" data-bs-target="#pay-<?= e((string) $order['order_id']) ?>">Pay</button>
                        <a class="btn btn-sm btn-outline-dark" target="_blank" href="receipt.php?order_id=<?= e((string) $order['order_id']) ?>">Receipt</a>
                    </td>
                </tr>
                <tr class="collapse" id="pay-<?= e((string) $order['order_id']) ?>">
                    <td colspan="8">
                        <form method="POST" class="row g-2 form-with-image">
                            <input type="hidden" name="action" value="pay_order">
                            <input type="hidden" name="order_id" value="<?= e((string) $order['order_id']) ?>">
                            <div class="col-md-3">
                                <input class="form-control" type="number" step="0.01" min="<?= e((string) $order['total_price']) ?>" name="amount_paid" placeholder="Amount Paid" required>
                            </div>
                            <div class="col-md-3">
                                <select name="payment_method" class="form-select">
                                    <option>Cash</option>
                                    <option>GCash</option>
                                    <option>Card</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-grid"><button class="btn btn-success btn-sm">Save Payment</button></div>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const serviceSelect = document.querySelector('.service-select');
    const weightInput = document.querySelector('.weight-input');
    const totalEl = document.getElementById('estimateTotal');
    function computeEstimate() {
        const selected = serviceSelect?.selectedOptions?.[0];
        const price = parseFloat(selected?.dataset?.price || 0);
        const weight = parseFloat(weightInput?.value || 0);
        const total = price * weight;
        totalEl.textContent = 'PHP ' + total.toFixed(2);
    }
    serviceSelect?.addEventListener('change', computeEstimate);
    weightInput?.addEventListener('input', computeEstimate);
</script>
<?php require_once __DIR__ . '/partials/footer.php'; ?>

