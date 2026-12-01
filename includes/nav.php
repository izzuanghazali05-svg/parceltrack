<?php
// Top bar shown on every logged-in M3 page: who you are, home link, switch user, log out.
// Needs delivery_auth.php and helpers.php to be loaded first.
function renderNav(array $user) {
    $links = [];
    if ($user['role'] === 'admin') {
        $links['admin_assign.php'] = 'Assign Riders';
    }
    if ($user['role'] === 'rider') {
        $links['rider_parcels.php'] = 'My Deliveries';
    }
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    ?>
    <nav style="display:flex; flex-wrap:wrap; gap:12px; align-items:center; justify-content:space-between;
                padding:10px 14px; margin:-8px -8px 16px; background:#1f3a5f; color:#fff; font-family:sans-serif;">
        <div style="display:flex; flex-wrap:wrap; gap:14px; align-items:center;">
            <strong>ParcelTrack</strong>
            <?php foreach ($links as $href => $label): ?>
                <a href="<?= e($href) ?>"
                   style="color:#fff; <?= $href === $current ? 'text-decoration:underline; font-weight:bold;' : 'text-decoration:none;' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:12px; align-items:center;">
            <span><?= e($user['email']) ?> (<?= e($user['role']) ?>)</span>
            <?php if (LOGIN_URL === 'dev_login.php'): ?>
                <a href="dev_login.php" style="color:#fff;">Switch user</a>
            <?php endif; ?>
            <form method="post" action="<?= e(LOGOUT_URL) ?>" style="margin:0;">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <button type="submit" name="logout" value="1">Log out</button>
            </form>
        </div>
    </nav>
    <?php
}
