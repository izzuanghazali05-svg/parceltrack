<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/ratelimit.php';

$db = getDB();
$tracking = strtoupper(trim($_GET['t'] ?? ''));
$tracking = mb_substr($tracking, 0, 20);

$error = '';
$events = [];
$latestEvent = null;
$seenStatuses = [];
$searched = ($tracking !== '');

if ($searched) {
    if (!allowRequest($db)) {
        http_response_code(429);
        $error = 'Too many requests. Please wait a minute and try again.';
    } elseif (!preg_match('/^RX[0-9A-F]{10}$/', $tracking)) {
        $error = 'Tracking number not found.';
    } else {
        $stmt = $db->prepare(
            'SELECT sh.status, sh.changed_at
             FROM status_history sh
             JOIN parcels p ON p.parcel_id = sh.parcel_id
             WHERE p.tracking_number = ?
             ORDER BY sh.changed_at, sh.status_event_id'
        );
        $stmt->execute([$tracking]);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$events) {
            $error = 'Tracking number not found.';
        } else {
            $latestEvent = $events[count($events) - 1];
            $seenStatuses = array_column($events, 'status');
        }
    }
}
?>
<?php
require __DIR__ . '/../includes/layout.php';
renderHeader('Track a parcel', null, 'track.php', ['narrow' => true]);
renderAlerts($error ? [$error] : []);
?>
<div class="page-header"><div><h1>Track a parcel</h1><p class="subtitle">Enter your tracking number to see its delivery status history.</p></div></div>
<section class="card"><div class="card-body">
  <form method="get" action="track.php" class="field">
    <label class="label" for="tracking">Tracking number</label>
    <div class="tracking-search"><input class="input mono" id="tracking" name="t" maxlength="20" placeholder="e.g. RX3F9A1C7B20" value="<?= e($tracking) ?>" required><button class="btn btn-primary" type="submit"><?= icon('search') ?> Track parcel</button></div>
    <p class="hint">Only status and date/time are displayed here.</p>
  </form>
</div></section>
<?php if ($events): ?>
  <section class="card tracking-card" aria-labelledby="tracking-status-title">
    <div class="card-header"><div><h2 id="tracking-status-title">Current status</h2><p class="subtitle mono"><?= e($tracking) ?></p></div><?= statusBadge($latestEvent['status']) ?></div>
    <div class="card-body">
      <div class="tracking-latest"><span class="muted">Latest update</span><strong><?= formatDateTime($latestEvent['changed_at']) ?></strong></div>
      <?php if ($latestEvent['status'] === 'Failed'): ?><div class="tracking-failed" role="status"><?= icon('alert') ?><span>Delivery could not be completed. Please contact the courier for assistance.</span></div><?php endif; ?>
      <ol class="tracking-progress" aria-label="Parcel delivery progress">
        <?php foreach (['Registered', 'Assigned', 'Out for Delivery', 'Delivered'] as $step): $complete = in_array($step, $seenStatuses, true); $current = $latestEvent['status'] === $step; ?>
          <li class="tracking-step<?= $complete ? ' is-complete' : '' ?><?= $current ? ' is-current' : '' ?>"><span class="tracking-step-mark" aria-hidden="true"><?= $complete ? icon('check') : '' ?></span><span><?= e($step) ?></span></li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>
  <div class="page-header"><div><h2>Delivery history</h2><p class="subtitle">Status updates and their recorded times.</p></div></div>
  <section class="card"><div class="card-body"><?php renderStatusTimeline($events, false); ?></div></section>
<?php endif; ?>
<?php renderFooter(); ?>
