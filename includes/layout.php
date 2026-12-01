<?php
// Shared page layout for ALL modules (M1, M2, M3). How to use: docs/DESIGN.md
// Needs helpers.php (for e()). Logged-in pages also need delivery_auth.php (or M1's
// replacement) for homeUrl(), csrfToken() and LOGOUT_URL.

/**
 * Menu links for each role: file => [label, icon].
 * Add your module's pages here. Links to pages that don't exist on this branch are hidden automatically.
 */
function navLinksFor($role) {
    $links = [
        'admin' => [
            'admin_assign.php' => ['Assign Riders', 'users'],
        ],
        'rider' => [
            'rider_parcels.php' => ['My Deliveries', 'truck'],
        ],
        'seller' => [
            'my_parcels.php'       => ['My Parcels', 'package'],
            'register_parcel.php'  => ['Register Parcel', 'plus'],
        ],
    ];

    return array_filter(
        $links[$role] ?? [],
        fn($file) => is_file(__DIR__ . '/../public/' . $file),
        ARRAY_FILTER_USE_KEY
    );
}

// URL of a file in public/assets, with a version so browsers reload it after changes
function asset($path) {
    $file = __DIR__ . '/../public/assets/' . $path;
    return 'assets/' . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/**
 * Prints everything from <!DOCTYPE> to the opening <main>.
 *   $title   Page title
 *   $user    ['user_id', 'role', 'email'] from requireRole(), or null on public pages
 *   $active  Menu item to highlight (defaults to the current file)
 *   $options ['narrow' => true] for a slim centred page (login, forms)
 */
function renderHeader($title, $user = null, $active = null, array $options = []) {
    $active = $active ?? basename($_SERVER['SCRIPT_NAME'] ?? '');
    $links = $user ? navLinksFor($user['role']) : [];
    $home = ($user && function_exists('homeUrl')) ? homeUrl($user['role'])
          : (defined('LOGIN_URL') ? LOGIN_URL : '#');
    $containerClass = 'container' . (!empty($options['narrow']) ? ' container-narrow' : '');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#2563eb">
    <title><?= e($title) ?> · ParcelTrack</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="<?= $links ? 'has-tabs' : '' ?>">
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="<?= e($home) ?>"><?= icon('package') ?><span>ParcelTrack</span></a>

            <?php if ($links): ?>
                <nav class="tabs" aria-label="Main menu">
                    <?php foreach ($links as $file => [$label, $iconName]): ?>
                        <a class="tab<?= $file === $active ? ' is-active' : '' ?>" href="<?= e($file) ?>"
                           <?= $file === $active ? 'aria-current="page"' : '' ?>>
                            <?= icon($iconName) ?><span><?= e($label) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <?php if ($user): ?>
                <div class="user-menu">
                    <span class="user-chip" title="<?= e($user['email']) ?>">
                        <span class="avatar" aria-hidden="true"><?= e(mb_substr($user['email'], 0, 1)) ?></span>
                        <span class="truncate hide-sm"><?= e($user['email']) ?></span>
                        <span class="badge badge-role"><?= e($user['role']) ?></span>
                    </span>
                    <?php if (defined('LOGIN_URL') && LOGIN_URL === 'dev_login.php'): ?>
                        <a class="btn btn-ghost btn-sm" href="dev_login.php" title="Switch user">
                            <?= icon('repeat') ?><span class="hide-sm">Switch</span>
                        </a>
                    <?php endif; ?>
                    <form method="post" action="<?= e(LOGOUT_URL) ?>" class="inline-form">
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <button type="submit" name="logout" value="1" class="btn btn-sm" title="Log out">
                            <?= icon('log-out') ?><span class="hide-sm">Log out</span>
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </header>
    <main id="main" class="<?= $containerClass ?>">
    <?php
}

function renderFooter() {
    ?>
    </main>
</body>
</html>
    <?php
}

/** Error list and/or success message. Success messages fade out by themselves. */
function renderAlerts(array $errors = [], $success = '') {
    if ($errors): ?>
        <div class="alert alert-error" role="alert">
            <?= icon('alert') ?>
            <div class="alert-body">
                <?php if (count($errors) === 1): ?>
                    <?= e($errors[0]) ?>
                <?php else: ?>
                    <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
            </div>
        </div>
    <?php endif;
    if ($success !== ''): ?>
        <div class="alert alert-success" role="status" data-autohide>
            <?= icon('check') ?>
            <div class="alert-body"><?= e($success) ?></div>
            <button type="button" class="alert-close js-only" aria-label="Close"><?= icon('x') ?></button>
        </div>
    <?php endif;
}

/**
 * Status history as a timeline. Each row needs: status_event_id, status, changed_at,
 * and optionally note and proof_photo_key. Proof photos are shown as a thumbnail;
 * proof_photo.php decides who may actually see them.
 * Pass $showNotes = false on pages where notes must stay hidden (e.g. sellers, public tracking).
 */
function renderStatusTimeline(array $history, $showNotes = true) {
    ?>
    <ol class="timeline">
        <?php foreach ($history as $h): ?>
            <li>
                <div class="timeline-head">
                    <?= statusBadge($h['status']) ?>
                    <?= formatDateTime($h['changed_at']) ?>
                </div>
                <?php if ($showNotes && ($h['note'] ?? '') !== ''): ?>
                    <p class="timeline-note"><?= e($h['note']) ?></p>
                <?php endif; ?>
                <?php if (!empty($h['proof_photo_key'])): ?>
                    <?php $photoUrl = 'proof_photo.php?id=' . (int) $h['status_event_id']; ?>
                    <a class="timeline-photo" href="<?= e($photoUrl) ?>" target="_blank" rel="noopener">
                        <img src="<?= e($photoUrl) ?>" alt="Proof-of-delivery photo" loading="lazy">
                        <span class="timeline-link"><?= icon('image') ?> Open full size</span>
                    </a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php
}

/** Coloured pill for a parcel status, e.g. statusBadge('Out for Delivery') */
function statusBadge($status) {
    $slug = trim(strtolower(preg_replace('/[^a-z]+/i', '-', (string) $status)), '-');
    return '<span class="badge badge-' . e($slug) . '">' . e($status) . '</span>';
}

/** "1 Dec 2026, 4:05 pm" in a <time> tag */
function formatDateTime($value) {
    $ts = strtotime((string) $value);
    if (!$ts) {
        return '';
    }
    return '<time datetime="' . e(date('c', $ts)) . '">' . e(date('j M Y, g:i a', $ts)) . '</time>';
}

/** Inline SVG icon (24x24 line icons). Unknown names print nothing. */
function icon($name, $class = 'icon') {
    static $paths = [
        'package'  => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
        'truck'    => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'plus'     => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'log-out'  => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'log-in'   => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/>',
        'repeat'   => '<polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>',
        'phone'    => '<rect x="7" y="2" width="10" height="20" rx="2"/><line x1="11" y1="18" x2="13" y2="18"/>',
        'map-pin'  => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'camera'   => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'image'    => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'check'    => '<polyline points="20 6 9 17 4 12"/>',
        'x'        => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'alert'    => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'chevron-right' => '<polyline points="9 18 15 12 9 6"/>',
        'arrow-left'    => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'scale'    => '<path d="M6 3h12l3 18H3z"/><circle cx="12" cy="9" r="2"/>',
        'inbox'    => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
    ];
    if (!isset($paths[$name])) {
        return '';
    }
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
         . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . $paths[$name] . '</svg>';
}
