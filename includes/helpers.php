<?php
require_once __DIR__ . '/../src/app.php';
function e($value): string { return escape_html((string) $value); }
function generateTrackingNumber(): string { return 'RX' . strtoupper(bin2hex(random_bytes(5))); }
