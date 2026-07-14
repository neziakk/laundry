<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/functions.php';

if (user()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = getPDO()->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
    $stmt->execute(['username' => $username]);
    $record = $stmt->fetch();

    $isValid = false;
    if ($record) {
        if (str_starts_with((string) $record['password'], '$2y$')) {
            $isValid = password_verify($password, $record['password']);
        } else {
            // First-login migration for seeded plaintext passwords.
            $isValid = hash_equals((string) $record['password'], $password);
            if ($isValid) {
                $newHash = password_hash($password, PASSWORD_BCRYPT);
                $up = getPDO()->prepare('UPDATE users SET password = :password WHERE user_id = :id');
                $up->execute(['password' => $newHash, 'id' => $record['user_id']]);
            }
        }
    }

    if ($record && $isValid) {
        $_SESSION['user'] = [
            'user_id' => (int) $record['user_id'],
            'username' => $record['username'],
            'role' => $record['role'],
        ];
        setFlash('success', 'Welcome, ' . $record['username'] . '!');
        redirect('dashboard.php');
    }

    setFlash('danger', 'Invalid username or password.');
    redirect('index.php');
}

require_once __DIR__ . '/partials/header.php';
?>
<div class="login-page py-4 py-md-5">
    <div class="row justify-content-center align-items-center g-4">
        <div class="col-lg-5">
            <div class="login-brand text-center text-lg-start">
                <span class="badge rounded-pill text-bg-primary px-3 py-2 mb-3">Keith's Laundry System</span>
                <h1 class="fw-bold mb-3">Smart Laundry System</h1>
                <p class="text-secondary mb-0">
                    Track orders, manage customers, monitor inventory, and handle POS transactions in one clean system.
                </p>
            </div>
        </div>
        <div class="col-md-8 col-lg-4">
            <div class="card login-card shadow-lg">
                <div class="card-header bg-primary text-white py-3">
                    <h4 class="mb-0">Sign In</h4>
                </div>
                <div class="card-body p-4">
                    <p class="text-muted mb-4">Please enter your account credentials.</p>
                    <form method="POST" class="form-with-image">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control form-control-lg" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control form-control-lg" required>
                        </div>
                        <button class="btn btn-primary w-100 btn-lg mt-2" type="submit">Login</button>
                    </form>
                    <hr class="my-4">
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>

