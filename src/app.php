<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/logger.php';
ini_set('display_errors', '0');

function request_id(): string
{
    static $id;
    if ($id === null) {
        $id = bin2hex(random_bytes(8));
    }
    return $id;
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_name(app_config()['secure_cookie'] ? '__Host-ParcelTrackSession' : 'ParcelTrackSession');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => app_config()['secure_cookie'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' https://cdn.jsdelivr.net; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    header('Cache-Control: no-store, max-age=0');
}

function escape_html(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function render_page(string $title, string $contentView, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require dirname(__DIR__) . '/views/layout.php';
}

function install_error_handling(): void
{
    set_exception_handler(function (Throwable $exception): void {
        log_exception($exception);
        http_response_code(500);
        render_page('Service unavailable', 'error.php', ['message' => 'The request could not be completed. Please try again later.']);
    });
}

install_error_handling();
start_secure_session();
send_security_headers();
