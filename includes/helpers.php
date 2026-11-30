<?php
// Escape text before printing it on a page (protects against XSS)
function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Make a random, hard-to-guess tracking number like RX3F9A1C7B20
function generateTrackingNumber() {
    return 'RX' . strtoupper(bin2hex(random_bytes(5)));
}