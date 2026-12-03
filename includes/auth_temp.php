<?php
// Replaces M2's temporary hard-coded seller session with Module 1 authentication.
require_once __DIR__ . '/../src/auth.php';
function requireSeller(): int { return (int) require_role('Seller')['id']; }
