<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/auth.php';
if (current_user()) {
    $signedIn = require_login();
    redirect(match ($signedIn['role']) {
        'Admin' => '/admin/dashboard.php', 'Rider' => '/rider_parcels.php', default => '/my_parcels.php',
    });
}
$error = '';
$created = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
    $displayName = is_string($_POST['display_name'] ?? null) ? $_POST['display_name'] : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    if (!password_is_valid($password)) {
        $error = 'Use at least 10 characters and no more than 72 bytes.';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'The passwords do not match.';
    } elseif (!username_is_valid(normalize_username($username)) || trim($displayName) === '' || mb_strlen(trim($displayName)) > 120) {
        $error = 'Enter a valid username and display name.';
    } else {
        $created = create_seller($username, $displayName, $password);
        if (!$created) {
            $error = 'Unable to create the account. Review the submitted details and try again.';
        }
    }
}
render_page('Seller registration', 'register.php', ['error' => $error, 'created' => $created]);
