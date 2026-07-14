<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';
requireLogin();

$answer = null;
$question = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getPDO();
    $question = strtolower(trim($_POST['question'] ?? ''));
    $today = date('Y-m-d');

    if (str_contains($question, 'pending orders today')) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE DATE(date_created)=:today AND status IN ('Pending','Washing','Drying','Ready')");
        $stmt->execute(['today' => $today]);
        $answer = 'Pending orders today: ' . $stmt->fetchColumn();
    } elseif (str_contains($question, 'total sales today')) {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount_paid - change_amount),0) FROM payments WHERE DATE(payment_date)=:today');
        $stmt->execute(['today' => $today]);
        $answer = 'Total sales today: ' . peso((float) $stmt->fetchColumn());
    } else {
        $answer = 'I can answer: "How many pending orders today?" or "Total sales today?".';
    }
}

require_once __DIR__ . '/partials/header.php';
?>
<h2 class="mb-3">AI Assistant (Rule-based)</h2>
<div class="card shadow-sm">
    <div class="card-body">
        <p class="text-muted">Ask quick operational questions.</p>
        <form method="POST" class="row g-2 form-with-image">
            <div class="col-md-10">
                <input class="form-control" name="question" value="<?= e($question) ?>" placeholder="How many pending orders today?" required>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-primary">Ask</button>
            </div>
        </form>
        <?php if ($answer !== null): ?>
            <div class="alert alert-info mt-3 mb-0"><strong>Assistant:</strong> <?= e($answer) ?></div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>

