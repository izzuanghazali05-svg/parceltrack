<?php
function allowRequest(PDO $db, int $limit = 10, int $windowSeconds = 60): bool {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $key = hash_hmac('sha256', $ip, app_config()['app_key']);
    $q = $db->prepare('INSERT INTO rate_limits (bucket_key, window_start, hits) VALUES (?, UTC_TIMESTAMP(), 1) ON DUPLICATE KEY UPDATE hits = IF(window_start < UTC_TIMESTAMP() - INTERVAL ? SECOND, 1, hits + 1), window_start = IF(window_start < UTC_TIMESTAMP() - INTERVAL ? SECOND, UTC_TIMESTAMP(), window_start)');
    $q->execute([$key, $windowSeconds, $windowSeconds]);
    $q = $db->prepare('SELECT hits FROM rate_limits WHERE bucket_key = ?');
    $q->execute([$key]);
    return (int) $q->fetchColumn() <= $limit;
}
