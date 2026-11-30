<?php
// Returns true if this IP is still allowed, false if it made too many requests
function allowRequest(PDO $db, $limit = 10, $windowSeconds = 60) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    $stmt = $db->prepare(
        'INSERT INTO rate_limits (ip, window_start, hits) VALUES (?, NOW(), 1)
         ON DUPLICATE KEY UPDATE
           hits = IF(window_start < NOW() - INTERVAL ? SECOND, 1, hits + 1),
           window_start = IF(window_start < NOW() - INTERVAL ? SECOND, NOW(), window_start)'
    );
    $stmt->execute([$ip, $windowSeconds, $windowSeconds]);

    $stmt = $db->prepare('SELECT hits FROM rate_limits WHERE ip = ?');
    $stmt->execute([$ip]);
    $hits = (int) $stmt->fetchColumn();

    return $hits <= $limit;
}