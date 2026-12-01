<?php
// TEMPORARY: pick a user to log in as, for testing M3 before M1's login exists.
// Only works when config 'dev_login' is true AND the request comes from this computer.
// Delete this file once M1's login is merged.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/layout.php';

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
$roleIcons = ['admin' => 'users', 'rider' => 'truck', 'seller' => 'package'];

renderHeader('Dev Login', null, null, ['narrow' => true]);
?>
<div class="page-header">
    <div>
        <h1>Dev Login</h1>
        <p class="subtitle">Pick a test user. This page will be replaced by the real login (M1).</p>
    </div>
</div>

<?php renderAlerts([], $flash); ?>

<?php if ($current): ?>
    <section class="card" aria-labelledby="current-title">
        <div class="card-header"><h2 id="current-title">Logged in</h2></div>
        <div class="card-body">
            <p>
                <strong><?= e($current['email']) ?></strong>
                <span class="badge badge-role"><?= e($current['role']) ?></span>
            </p>
            <?php if (!homePageExists($current['role'])): ?>
                <div class="alert alert-info">
                    <?= icon('alert') ?>
                    <div class="alert-body">
                        The <?= e($current['role']) ?> pages are part of another module and are not on this branch yet.
                        <?php if ($current['role'] === 'seller'): ?>
                            You can still open proof photos of your own parcels.
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            <div class="actions">
                <?php if (homePageExists($current['role'])): ?>
                    <a class="btn btn-primary" href="<?= e(homeUrl($current['role'])) ?>">Go to my home page</a>
                <?php endif; ?>
                <form method="post" action="dev_login.php" class="inline-form">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <button type="submit" name="logout" value="1" class="btn"><?= icon('log-out') ?> Log out</button>
                </form>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="card" aria-labelledby="users-title">
    <div class="card-header"><h2 id="users-title">Log in as</h2></div>
    <?php if (!$users): ?>
        <div class="empty">
            <?= icon('users') ?>
            <p class="empty-title">No active users</p>
            <p>Import database/m3_seed_dev.sql first.</p>
        </div>
    <?php else: ?>
        <ul class="list">
            <?php foreach ($users as $u): ?>
                <?php $isCurrent = (int) $u['user_id'] === $currentId; ?>
                <li class="list-item">
                    <span class="list-icon"><?= icon($roleIcons[$u['role']] ?? 'user') ?></span>
                    <span class="list-main">
                        <span class="list-title truncate"><?= e($u['email']) ?></span>
                        <span class="list-sub"><span class="badge badge-role"><?= e($u['role']) ?></span></span>
                    </span>
                    <form method="post" action="dev_login.php" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                        <?php if ($isCurrent): ?>
                            <button type="button" class="btn btn-sm" disabled><?= icon('check') ?> Current</button>
                        <?php else: ?>
                            <button type="submit" class="btn btn-primary btn-sm"><?= icon('log-in') ?> Log in</button>
                        <?php endif; ?>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php renderFooter(); ?>
