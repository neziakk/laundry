<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
requireLogin();

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $stmt = $pdo->prepare('INSERT INTO inventory (item_name, quantity, unit) VALUES (:item_name, :quantity, :unit)');
        $stmt->execute([
            'item_name' => trim($_POST['item_name'] ?? ''),
            'quantity' => (float) ($_POST['quantity'] ?? 0),
            'unit' => trim($_POST['unit'] ?? 'L'),
        ]);
        setFlash('success', 'Inventory item added.');
    } elseif ($action === 'update') {
        $stmt = $pdo->prepare('UPDATE inventory SET item_name = :item_name, quantity = :quantity, unit = :unit WHERE inventory_id = :id');
        $stmt->execute([
            'item_name' => trim($_POST['item_name'] ?? ''),
            'quantity' => (float) ($_POST['quantity'] ?? 0),
            'unit' => trim($_POST['unit'] ?? ''),
            'id' => (int) ($_POST['inventory_id'] ?? 0),
        ]);
        setFlash('success', 'Inventory item updated.');
    } elseif ($action === 'delete') {
        requireAdmin();
        $stmt = $pdo->prepare('DELETE FROM inventory WHERE inventory_id = :id');
        $stmt->execute(['id' => (int) ($_POST['inventory_id'] ?? 0)]);
        setFlash('success', 'Inventory item deleted.');
    }
    redirect('inventory.php');
}

$inventory = $pdo->query('SELECT * FROM inventory ORDER BY inventory_id DESC')->fetchAll();

require_once __DIR__ . '/partials/header.php';
?>
<h2 class="mb-3">Inventory</h2>

<div class="card shadow-sm mb-4">
    <div class="card-header"><strong>Add Item</strong></div>
    <div class="card-body">
        <form method="POST" class="row g-2 form-with-image">
            <input type="hidden" name="action" value="create">
            <div class="col-md-5"><input name="item_name" class="form-control" placeholder="Detergent" required></div>
            <div class="col-md-3"><input name="quantity" type="number" step="0.01" class="form-control" placeholder="Quantity" required></div>
            <div class="col-md-2"><input name="unit" class="form-control" placeholder="L / ml / pcs" required></div>
            <div class="col-md-2 d-grid"><button class="btn btn-primary">Add</button></div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle">
            <thead><tr><th>ID</th><th>Item</th><th>Quantity</th><th>Unit</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($inventory as $item): ?>
                <tr>
                    <td><?= e((string) $item['inventory_id']) ?></td>
                    <td><?= e($item['item_name']) ?></td>
                    <td><?= e((string) $item['quantity']) ?></td>
                    <td><?= e($item['unit']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-warning" data-bs-toggle="collapse" data-bs-target="#edit-<?= e((string) $item['inventory_id']) ?>">Edit</button>
                        <?php if (($_SESSION['user']['role'] ?? '') === 'Admin'): ?>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete item?')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="inventory_id" value="<?= e((string) $item['inventory_id']) ?>">
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr class="collapse" id="edit-<?= e((string) $item['inventory_id']) ?>">
                    <td colspan="5">
                        <form method="POST" class="row g-2 form-with-image">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="inventory_id" value="<?= e((string) $item['inventory_id']) ?>">
                            <div class="col-md-4"><input class="form-control" name="item_name" value="<?= e($item['item_name']) ?>" required></div>
                            <div class="col-md-3"><input type="number" step="0.01" class="form-control" name="quantity" value="<?= e((string) $item['quantity']) ?>" required></div>
                            <div class="col-md-3"><input class="form-control" name="unit" value="<?= e($item['unit']) ?>" required></div>
                            <div class="col-md-2 d-grid"><button class="btn btn-success btn-sm">Save</button></div>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>

