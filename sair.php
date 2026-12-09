<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') redirect(app_url('index.php'));
verify_csrf();
sign_out();
redirect(app_url('index.php'));
