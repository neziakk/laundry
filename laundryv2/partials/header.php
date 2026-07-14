<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/functions.php';
$flash = getFlash();
$currentPage = basename($_SERVER['PHP_SELF']);
$bodyClass = 'bg-light';
if ($currentPage === 'dashboard.php') {
    $bodyClass .= ' dashboard-page';
}
if ($currentPage === 'index.php') {
    $bodyClass .= ' login-page-bg';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/styles.css" rel="stylesheet">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="container-fluid">
    <div class="row">
        <?php if (user()): ?>
            <?php include __DIR__ . '/nav.php'; ?>
            <main class="col-md-10 ms-sm-auto px-md-4 py-4">
        <?php else: ?>
            <main class="col-12 py-4">
        <?php endif; ?>
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

