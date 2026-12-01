<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/delivery.php';
require __DIR__ . '/../includes/layout.php';

$db = getDB();
$rider = requireRole($db, 'rider');

$placeholders = implode(',', array_fill(0, count(FINISHED_STATUSES), '?'));

// Active jobs: only parcels assigned to this rider
$stmt = $db->prepare(
    "SELECT parcel_id, tracking_number, recipient_name, recipient_address, current_status, updated_at
     FROM parcels
     WHERE assigned_rider_id = ? AND current_status NOT IN ($placeholders)
     ORDER BY updated_at"
);
$stmt->execute(array_merge([$rider['user_id']], FINISHED_STATUSES));
$active = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recently finished jobs, for reference
$stmt = $db->prepare(
    "SELECT parcel_id, tracking_number, recipient_name, current_status, updated_at
     FROM parcels
     WHERE assigned_rider_id = ? AND current_status IN ($placeholders)
       AND updated_at >= NOW() - INTERVAL 7 DAY
     ORDER BY updated_at DESC"
);
$stmt->execute(array_merge([$rider['user_id']], FINISHED_STATUSES));
$finished = $stmt->fetchAll(PDO::FETCH_ASSOC);

renderHeader('My Deliveries', $rider);
?>
<div class="page-header">
    <div>
        <h1>My Deliveries</h1>
        <p class="subtitle">
            <?= $active
                ? count($active) . ' parcel' . (count($active) === 1 ? '' : 's') . ' to deliver. Tap one to update it.'
                : 'You are all caught up.' ?>
        </p>
    </div>
</div>

<section class="card" aria-labelledby="todo-title">
    <div class="card-header">
        <h2 id="todo-title">To do <span class="count"><?= count($active) ?></span></h2>
    </div>
    <?php if (!$active): ?>
        <div class="empty">
            <?= icon('check') ?>
            <p class="empty-title">No parcels to deliver</p>
            <p>New jobs appear here when an admin assigns them to you.</p>
        </div>
    <?php else: ?>
        <ul class="list">
            <?php foreach ($active as $p): ?>
                <li>
                    <a class="list-item" href="rider_parcel.php?id=<?= (int) $p['parcel_id'] ?>">
                        <span class="list-icon"><?= icon('package') ?></span>
                        <span class="list-main">
                            <span class="list-title"><?= e($p['recipient_name']) ?></span>
                            <span class="list-sub"><?= icon('map-pin') ?><span class="truncate"><?= e($p['recipient_address']) ?></span></span>
                            <span class="list-sub mono small"><?= e($p['tracking_number']) ?></span>
                        </span>
                        <span class="list-end">
                            <?= statusBadge($p['current_status']) ?>
                            <?= icon('chevron-right', 'icon chevron') ?>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="card" aria-labelledby="done-title">
    <div class="card-header">
        <h2 id="done-title">Finished in the last 7 days <span class="count"><?= count($finished) ?></span></h2>
    </div>
    <?php if (!$finished): ?>
        <div class="empty">
            <?= icon('inbox') ?>
            <p class="empty-title">Nothing yet</p>
            <p>Delivered and returned parcels are listed here for a week.</p>
        </div>
    <?php else: ?>
        <ul class="list">
            <?php foreach ($finished as $p): ?>
                <li>
                    <a class="list-item" href="rider_parcel.php?id=<?= (int) $p['parcel_id'] ?>">
                        <span class="list-main">
                            <span class="list-title"><?= e($p['recipient_name']) ?></span>
                            <span class="list-sub small"><span class="mono"><?= e($p['tracking_number']) ?></span> · <?= formatDateTime($p['updated_at']) ?></span>
                        </span>
                        <span class="list-end">
                            <?= statusBadge($p['current_status']) ?>
                            <?= icon('chevron-right', 'icon chevron') ?>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php renderFooter(); ?>
