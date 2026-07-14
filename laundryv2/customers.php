<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
requireLogin();

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $contact = trim($_POST['contact_number'] ?? '');

    if ($action === 'create') {
        $stmt = $pdo->prepare('INSERT INTO customers (name, contact_number) VALUES (:name, :contact)');
        $stmt->execute(['name' => $name, 'contact' => $contact]);
        setFlash('success', 'Customer added.');
    } elseif ($action === 'update') {
        $id = (int) ($_POST['customer_id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE customers SET name = :name, contact_number = :contact WHERE customer_id = :id');
        $stmt->execute(['name' => $name, 'contact' => $contact, 'id' => $id]);
        setFlash('success', 'Customer updated.');
    } elseif ($action === 'delete') {
        requireAdmin();
        $id = (int) ($_POST['customer_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM customers WHERE customer_id = :id');
        $stmt->execute(['id' => $id]);
        setFlash('success', 'Customer deleted.');
    }
    redirect('customers.php');
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare('
        SELECT *
        FROM customers
        WHERE name LIKE :q_name OR contact_number LIKE :q_contact
        ORDER BY customer_id DESC
    ');
    $searchTerm = "%{$q}%";
    $stmt->execute([
        'q_name' => $searchTerm,
        'q_contact' => $searchTerm,
    ]);
    $customers = $stmt->fetchAll();
} else {
    $customers = $pdo->query('SELECT * FROM customers ORDER BY customer_id DESC')->fetchAll();
}

require_once __DIR__ . '/partials/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Customers</h2>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form class="row g-2 form-with-image" method="GET">
            <div class="col-md-10">
                <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search name or contact number">
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-outline-primary">Search</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header"><strong>Add New Customer</strong></div>
    <div class="card-body">
        <form class="row g-2 form-with-image" method="POST">
            <input type="hidden" name="action" value="create">
            <div class="col-md-5"><input class="form-control" name="name" placeholder="Customer Name" required></div>
            <div class="col-md-5"><input class="form-control" name="contact_number" placeholder="09XXXXXXXXX" required></div>
            <div class="col-md-2 d-grid"><button class="btn btn-primary">Add Customer</button></div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
            <tr><th>ID</th><th>Name</th><th>Contact</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td><?= e((string) $c['customer_id']) ?></td>
                    <td><?= e($c['name']) ?></td>
                    <td><?= e($c['contact_number']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-warning" data-bs-toggle="collapse" data-bs-target="#edit-<?= e((string) $c['customer_id']) ?>">Edit</button>
                        <?php if (($_SESSION['user']['role'] ?? '') === 'Admin'): ?>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete customer?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="customer_id" value="<?= e((string) $c['customer_id']) ?>">
                                <button class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr class="collapse" id="edit-<?= e((string) $c['customer_id']) ?>">
                    <td colspan="4">
                        <form method="POST" class="row g-2 form-with-image">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="customer_id" value="<?= e((string) $c['customer_id']) ?>">
                            <div class="col-md-5"><input class="form-control" name="name" value="<?= e($c['name']) ?>" required></div>
                            <div class="col-md-5"><input class="form-control" name="contact_number" value="<?= e($c['contact_number']) ?>" required></div>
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

