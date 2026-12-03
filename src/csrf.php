<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (!isset($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . escape_html(csrf_token()) . '">';
}

function require_valid_csrf(): void
{
    // Shared-module forms may call the field csrf; Module 1 templates use _csrf.
    $posted = $_POST['_csrf'] ?? $_POST['csrf'] ?? '';
    if (!is_string($posted) || !isset($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $posted)) {
        http_response_code(400);
        render_page('Request rejected', 'error.php', ['message' => 'The request could not be verified. Refresh the page and try again.']);
        exit;
    }
}
