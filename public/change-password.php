<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/auth.php';
$user = require_login();
$error = '';
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $new = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
    $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    if (!password_is_valid($new)) {
        $error = 'Use at least 10 characters and no more than 72 bytes for the new password.';
    } elseif (!hash_equals($new, $confirm)) {
        $error = 'The new passwords do not match.';
    } elseif (!change_current_password((int) $user['id'], $current, $new)) {
        $error = 'Unable to change the password. Check your current password and choose a different new password.';
    } else {
        $success = true;
        $user = current_user();
    }
}
render_page('Change password', 'change-password.php', ['error' => $error, 'success' => $success, 'user' => $user]);
