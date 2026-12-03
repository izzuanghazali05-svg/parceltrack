<?php
declare(strict_types=1);

function security_log(string $event, ?int $userId = null, ?string $role = null): void
{
    // Deliberately excludes usernames, passwords, full names, addresses and IPs.
    $record = [
        'time' => gmdate('c'),
        'event' => $event,
        'user_id' => $userId,
        'role' => $role,
        'request_id' => request_id(),
    ];
    error_log((string) json_encode($record, JSON_UNESCAPED_SLASHES));
}

function log_exception(Throwable $exception): void
{
    // Technical details go to the server error log, never to the response.
    error_log(sprintf('[%s] %s in %s:%d', request_id(), $exception->getMessage(), $exception->getFile(), $exception->getLine()));
}
