<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/db.php';

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php bin/create_admin.php <username> <display-name>\n");
    exit(2);
}
$username = strtolower(trim($argv[1]));
$displayName = trim($argv[2]);
if (strlen($username) < 3 || strlen($username) > 190 || preg_match('/\A[a-z0-9][a-z0-9._@+\-]*\z/i', $username) !== 1 || $displayName === '' || mb_strlen($displayName) > 120) {
    fwrite(STDERR, "Invalid username or display name.\n");
    exit(2);
}

$hideInput = PHP_OS_FAMILY !== 'Windows' && function_exists('shell_exec');
fwrite(STDOUT, $hideInput ? "Initial admin password: " : "Initial admin password (input will be visible): ");
if ($hideInput) {
    shell_exec('stty -echo 2>/dev/null');
}
try {
    $password = rtrim((string) fgets(STDIN), "\r\n");
} finally {
    if ($hideInput) {
        shell_exec('stty echo 2>/dev/null');
        fwrite(STDOUT, PHP_EOL);
    }
}
if (!mb_check_encoding($password, 'UTF-8') || mb_strlen($password, 'UTF-8') < 10 || strlen($password) > 72) {
    fwrite(STDERR, "Password must be at least 10 characters and no more than 72 bytes.\n");
    exit(2);
}
$hash = password_hash($password, PASSWORD_DEFAULT);
unset($password);
$statement = db()->prepare("INSERT INTO users (username, display_name, role, password_hash) VALUES (:username, :display_name, 'Admin', :password_hash)");
$statement->execute(['username' => $username, 'display_name' => $displayName, 'password_hash' => $hash]);
fwrite(STDOUT, "Admin account created. Remove access to this script after setup.\n");
