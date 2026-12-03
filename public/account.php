<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/auth.php';
$user = require_role('Seller', 'Rider');
render_page('Account', 'account.php', ['user' => $user]);
