<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/auth.php';
$user = require_role('Admin');
render_page('Admin dashboard', 'admin-dashboard.php', ['user' => $user]);
