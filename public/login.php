<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/auth.php';
if (current_user()) {
    $u = require_login();
    redirect(match ($u['role']) {
        'Admin' => '/admin/dashboard.php', 'Rider' => '/rider_parcels.php', default => '/my_parcels.php',
    });
}
$error = '';
$lockSeconds = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (attempt_login($username, $password)) {
        $u = current_user();
        redirect(match ($u['role']) {
            'Admin' => '/admin/dashboard.php', 'Rider' => '/rider_parcels.php', default => '/my_parcels.php',
        });
    }
    $lockSeconds = login_lock_seconds_remaining($username);
    $error = 'Invalid username or password.';
}
render_page('Sign in', 'login.php', ['error' => $error, 'lockSeconds' => $lockSeconds]);
