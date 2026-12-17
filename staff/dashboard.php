<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

require_role(['admin', 'super_admin']);
header('Location: ' . app_url('admin/dashboard.php'), true, 303);
exit;
