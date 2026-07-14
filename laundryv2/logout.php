<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/functions.php';

session_unset();
session_destroy();
session_start();
setFlash('success', 'Logged out successfully.');
redirect('index.php');

