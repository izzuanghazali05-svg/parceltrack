<?php
session_start();

// TEMPORARY: replace with M1's real login later
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'seller';
}

// Only sellers may use seller pages. Returns the logged-in seller's ID.
function requireSeller() {
    if (($_SESSION['role'] ?? '') !== 'seller') {
        http_response_code(403);
        exit('Access denied.');
    }
    return (int) $_SESSION['user_id'];
}