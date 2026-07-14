<?php
$current = basename($_SERVER['PHP_SELF']);
?>
<nav class="col-md-2 d-md-block bg-dark sidebar min-vh-100">
    <div class="position-sticky pt-3">
        <h5 class="text-white px-3">Laundry System</h5>
        <ul class="nav flex-column mt-3">
            <?php
            $menu = [
                'dashboard.php' => 'Dashboard',
                'orders.php' => 'Orders / POS',
                'customers.php' => 'Customers',
                'inventory.php' => 'Inventory',
                'reports.php' => 'Reports',
                'chatbot.php' => 'AI Assistant',
            ];
            foreach ($menu as $file => $label):
            ?>
                <li class="nav-item">
                    <a class="nav-link text-white <?= $current === $file ? 'active bg-primary rounded' : '' ?>" href="<?= e($file) ?>">
                        <?= e($label) ?>
                    </a>
                </li>
            <?php endforeach; ?>
            <li class="nav-item mt-3 px-3 text-white-50">
                Logged in as: <?= e($_SESSION['user']['username'] ?? '') ?> (<?= e($_SESSION['user']['role'] ?? '') ?>)
            </li>
            <li class="nav-item mt-2">
                <a class="nav-link text-warning" href="logout.php">Logout</a>
            </li>
        </ul>
    </div>
</nav>

