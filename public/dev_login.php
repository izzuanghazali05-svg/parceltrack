<?php
// TEMPORARY: pick a user to log in as, for testing M3 before M1's login exists.
// Only works when config 'dev_login' is true AND the request comes from this computer.
// Delete this file once M1's login is merged.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';

$config = require __DIR__ . '/../config/config.php';
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

if (empty($config['dev_login']) || !$isLocal) {
    http_response_code(404);
    exit('Not found.');
}

$db = getDB();

// Some home pages belong to other modules (e.g. seller -> M2) and may not be merged yet
function homePageExists($role) {
    return is_file(__DIR__ . '/' . homeUrl($role));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    if (isset($_POST['logout'])) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'] = 'You have logged out.';
    } else {
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $stmt = $db->prepare('SELECT user_id, role FROM users WHERE user_id = ? AND is_active = 1');
        $stmt->execute([$userId ?: 0]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            session_regenerate_id(true);
            $_SESSION = [
                'user_id' => (int) $user['user_id'],
                'role'    => $user['role'],
            ];
            if (homePageExists($user['role'])) {
                header('Location: ' . homeUrl($user['role']));
                exit;
            }
        }
    }
    header('Location: dev_login.php');
    exit;
}

$flash = '';
if (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$users = $db->query(
    'SELECT user_id, email, role FROM users WHERE is_active = 1 ORDER BY role, email'
)->fetchAll(PDO::FETCH_ASSOC);

$currentId = (int) ($_SESSION['user_id'] ?? 0);
$current = null;
foreach ($users as $u) {
    if ((int) $u['user_id'] === $currentId) {
        $current = $u;
    }
}
$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dev Login</title>
</head>
<body style="font-family:sans-serif; max-width:640px; margin:24px auto; padding:0 16px;">
    <h1>ParcelTrack - Dev Login</h1>
    <p style="color:#a15c00;">Testing only. This page will be replaced by the real login (M1).</p>

    <?php if ($flash): ?>
        <p style="color:green;"><?= e($flash) ?></p>
    <?php endif; ?>

    <?php if ($current): ?>
        <p>
            Logged in as <strong><?= e($current['email']) ?></strong> (<?= e($current['role']) ?>).
            <?php if (homePageExists($current['role'])): ?>
                <a href="<?= e(homeUrl($current['role'])) ?>">Go to my home page</a>
            <?php endif; ?>
        </p>
        <?php if (!homePageExists($current['role'])): ?>
            <p style="color:#a15c00;">
                The <?= e($current['role']) ?> pages (<?= e(homeUrl($current['role'])) ?>) are part of another
                module and are not on this branch yet.
                <?php if ($current['role'] === 'seller'): ?>
                    As a seller you can still open proof photos of your own parcels
                    (proof_photo.php?id=...).
                <?php endif; ?>
            </p>
        <?php endif; ?>
        <form method="post" action="dev_login.php">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <button type="submit" name="logout" value="1">Log out</button>
        </form>
    <?php else: ?>
        <p>You are not logged in.</p>
    <?php endif; ?>

    <h2>Log in as</h2>
    <?php if (!$users): ?>
        <p>No active users. Import database/m3_seed_dev.sql first.</p>
    <?php endif; ?>
    <table cellpadding="6">
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e($u['role']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td>
                    <form method="post" action="dev_login.php" style="margin:0;">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                        <button type="submit" <?= (int) $u['user_id'] === $currentId ? 'disabled' : '' ?>>
                            <?= (int) $u['user_id'] === $currentId ? 'Current user' : 'Log in' ?>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
