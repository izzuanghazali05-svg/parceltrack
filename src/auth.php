<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/csrf.php';

function normalize_username(string $username): string
{
    return strtolower(trim($username));
}

function username_is_valid(string $username): bool
{
    return strlen($username) >= 3 && strlen($username) <= 190
        && preg_match('/\A[a-z0-9][a-z0-9._@+\-]*\z/i', $username) === 1;
}

function password_is_valid(string $password): bool
{
    // PASSWORD_DEFAULT currently uses bcrypt, which considers only the first 72 bytes.
    return mb_check_encoding($password, 'UTF-8') && mb_strlen($password, 'UTF-8') >= 10 && strlen($password) <= 72;
}

function throttle_bucket(string $username): string
{
    $identity = normalize_username($username);
    // Remote address is used only as input to a keyed digest; never logged/stored raw.
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    return hash_hmac('sha256', $identity . "\0" . $ip, app_config()['app_key']);
}

function is_login_locked(string $bucket): bool
{
    $statement = db()->prepare('SELECT locked_until FROM auth_throttle WHERE bucket_key = :bucket AND locked_until > UTC_TIMESTAMP()');
    $statement->execute(['bucket' => $bucket]);
    return $statement->fetchColumn() !== false;
}

/** Seconds left on a login lock for this username and address, or 0 when not locked. */
function login_lock_seconds_remaining(string $username): int
{
    $statement = db()->prepare('SELECT TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), locked_until) FROM auth_throttle WHERE bucket_key = :bucket AND locked_until > UTC_TIMESTAMP()');
    $statement->execute(['bucket' => throttle_bucket($username)]);
    $seconds = $statement->fetchColumn();
    return $seconds === false ? 0 : max(0, (int) $seconds);
}

function record_login_failure(string $bucket): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Create a bucket first so concurrent first failures serialize on its primary key.
        $ensure = $pdo->prepare('INSERT IGNORE INTO auth_throttle (bucket_key, failed_count, window_started_at) VALUES (:bucket, 0, UTC_TIMESTAMP())');
        $ensure->execute(['bucket' => $bucket]);
        $find = $pdo->prepare('SELECT failed_count, window_started_at, locked_until FROM auth_throttle WHERE bucket_key = :bucket FOR UPDATE');
        $find->execute(['bucket' => $bucket]);
        $row = $find->fetch();
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $windowExpired = !$row || (new DateTimeImmutable($row['window_started_at'], new DateTimeZone('UTC'))) < $now->modify('-15 minutes');
        $count = $windowExpired ? 1 : ((int) $row['failed_count'] + 1);
        $start = $windowExpired ? $now->format('Y-m-d H:i:s') : $row['window_started_at'];
        $lockedUntil = $count >= app_config()['login_max_failures']
            ? $now->modify('+' . app_config()['login_lock_minutes'] . ' minutes')->format('Y-m-d H:i:s')
            : null;

        if ($row) {
            $save = $pdo->prepare('UPDATE auth_throttle SET failed_count = :count, window_started_at = :started, locked_until = :locked WHERE bucket_key = :bucket');
        } else {
            $save = $pdo->prepare('INSERT INTO auth_throttle (failed_count, window_started_at, locked_until, bucket_key) VALUES (:count, :started, :locked, :bucket)');
        }
        $save->execute(['count' => $count, 'started' => $start, 'locked' => $lockedUntil, 'bucket' => $bucket]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function clear_login_failures(string $bucket): void
{
    $statement = db()->prepare('DELETE FROM auth_throttle WHERE bucket_key = :bucket');
    $statement->execute(['bucket' => $bucket]);
}

function attempt_login(string $username, string $password): bool
{
    $normalized = normalize_username($username);
    $bucket = throttle_bucket($normalized);
    if (is_login_locked($bucket)) {
        security_log('login_blocked');
        return false;
    }

    $statement = db()->prepare('SELECT id, username, display_name, role, password_hash, auth_version FROM users WHERE username = :username AND is_active = 1 LIMIT 1');
    $statement->execute(['username' => $normalized]);
    $user = $statement->fetch();

    // Verify a fixed dummy hash for unknown accounts to reduce timing-based enumeration.
    $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    $candidate = strlen($password) <= 72 ? $password : 'password-input-too-long';
    $valid = password_verify($candidate, $user ? $user['password_hash'] : $dummyHash);
    if (!$user || !$valid) {
        record_login_failure($bucket);
        security_log('login_failed');
        return false;
    }

    clear_login_failures($bucket);
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'username' => $user['username'],
        'display_name' => $user['display_name'],
        'role' => $user['role'],
        'auth_version' => (int) $user['auth_version'],
    ];
    unset($_SESSION['_csrf']);
    csrf_token();
    security_log('login_succeeded', (int) $user['id'], $user['role']);
    return true;
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_login(): array
{
    $sessionUser = current_user();
    if (!$sessionUser) {
        redirect('/login.php');
    }

    // Re-check active state, role and auth version against the database on every protected request.
    $statement = db()->prepare('SELECT id, username, display_name, role, auth_version FROM users WHERE id = :id AND is_active = 1 LIMIT 1');
    $statement->execute(['id' => $sessionUser['id']]);
    $user = $statement->fetch();
    if (!$user || (int) $user['auth_version'] !== (int) $sessionUser['auth_version']) {
        logout_user();
        redirect('/login.php');
    }
    $_SESSION['user'] = [
        'id' => (int) $user['id'], 'username' => $user['username'],
        'display_name' => $user['display_name'], 'role' => $user['role'],
        'auth_version' => (int) $user['auth_version'],
    ];
    return $_SESSION['user'];
}

function require_role(string ...$allowedRoles): array
{
    $user = require_login();
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        render_page('Access denied', 'error.php', ['message' => 'You are not authorized to access this page.']);
        exit;
    }
    return $user;
}

function logout_user(): void
{
    $user = current_user();
    if ($user) {
        security_log('logout', (int) $user['id'], $user['role']);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000, 'path' => $params['path'],
            'domain' => $params['domain'], 'secure' => $params['secure'],
            'httponly' => $params['httponly'], 'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

function create_seller(string $username, string $displayName, string $password): bool
{
    return create_user($username, $displayName, 'Seller', $password);
}

function create_rider(string $username, string $displayName, string $password, int $createdBy): bool
{
    $created = create_user($username, $displayName, 'Rider', $password);
    if ($created) {
        security_log('rider_account_created', $createdBy, 'Admin');
    }
    return $created;
}

function create_user(string $username, string $displayName, string $role, string $password): bool
{
    $username = normalize_username($username);
    $displayName = trim($displayName);
    if (!username_is_valid($username) || $displayName === '' || mb_strlen($displayName) > 120 || !password_is_valid($password)) {
        return false;
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $statement = db()->prepare('INSERT INTO users (username, display_name, role, password_hash) VALUES (:username, :display_name, :role, :password_hash)');
    try {
        $statement->execute(['username' => $username, 'display_name' => $displayName, 'role' => $role, 'password_hash' => $hash]);
        return true;
    } catch (PDOException $exception) {
        // Duplicate and database failures are generic to the user; technical detail stays in the server log.
        if ((string) $exception->getCode() === '23000') {
            return false;
        }
        throw $exception;
    }
}

function change_current_password(int $userId, string $currentPassword, string $newPassword): bool
{
    if (!password_is_valid($newPassword) || hash_equals($currentPassword, $newPassword)) {
        return false;
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $select = $pdo->prepare('SELECT password_hash, auth_version FROM users WHERE id = :id AND is_active = 1 FOR UPDATE');
        $select->execute(['id' => $userId]);
        $row = $select->fetch();
        if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
            $pdo->rollBack();
            return false;
        }
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $update = $pdo->prepare('UPDATE users SET password_hash = :hash, auth_version = auth_version + 1 WHERE id = :id');
        $update->execute(['hash' => $newHash, 'id' => $userId]);
        $pdo->commit();
        $_SESSION['user']['auth_version'] = (int) $row['auth_version'] + 1;
        session_regenerate_id(true);
        security_log('password_changed', $userId, current_user()['role'] ?? null);
        return true;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
