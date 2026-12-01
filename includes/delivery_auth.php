<?php
// TEMPORARY session handling for M3 pages until M1's real login is merged.
// M1's login must set $_SESSION['user_id'] and $_SESSION['role']. For local testing, use public/dev_login.php.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// TEMPORARY: point these at M1's login and logout pages once they are merged
const LOGIN_URL  = 'dev_login.php';
const LOGOUT_URL = 'dev_login.php';

// Where each role lands after logging in, and where the "Home" link goes
function homeUrl($role) {
    $home = [
        'admin'  => 'admin_assign.php',
        'rider'  => 'rider_parcels.php',
        'seller' => 'my_parcels.php',   // M2's page
    ];
    return $home[$role] ?? LOGIN_URL;
}

/**
 * Allows the request only if the logged-in user is active and has one of the given roles.
 * Role and active flag are read from the database, so deactivating a user takes effect immediately.
 * Returns ['user_id' => int, 'role' => string, 'email' => string].
 */
function requireRole(PDO $db, ...$roles) {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . LOGIN_URL);
        exit;
    }

    $stmt = $db->prepare('SELECT user_id, role, email FROM users WHERE user_id = ? AND is_active = 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }

    return ['user_id' => (int) $user['user_id'], 'role' => $user['role'], 'email' => $user['email']];
}

// One random CSRF token per session (same session key as M2's forms)
function csrfToken() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function checkCsrf() {
    if (!hash_equals(csrfToken(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid request.');
    }
}
