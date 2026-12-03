<?php
require_once __DIR__ . '/../src/auth.php';
const LOGIN_URL = '/login.php';
const LOGOUT_URL = '/logout.php';
function homeUrl($role): string {
    return match (strtolower((string) $role)) {
        'admin' => '/admin/dashboard.php', 'rider' => '/rider_parcels.php',
        'seller' => '/my_parcels.php', default => LOGIN_URL,
    };
}
function requireRole(PDO $db, ...$roles): array {
    $allowed = array_map(static fn($r) => ucfirst(strtolower((string) $r)), $roles);
    $user = require_role(...$allowed);
    return ['user_id' => (int) $user['id'], 'role' => strtolower($user['role']), 'email' => $user['username']];
}
function csrfToken(): string { return csrf_token(); }
function checkCsrf(): void { require_valid_csrf(); }
