<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/delivery.php';
require __DIR__ . '/../includes/nav.php';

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
    "SELECT parcel_id, tracking_number, current_status, updated_at
     FROM parcels
     WHERE assigned_rider_id = ? AND current_status IN ($placeholders)
       AND updated_at >= NOW() - INTERVAL 7 DAY
     ORDER BY updated_at DESC"
);
$stmt->execute(array_merge([$rider['user_id']], FINISHED_STATUSES));
$finished = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Deliveries</title>
</head>
<body>
    <?php renderNav($rider); ?>
    <h1>My Deliveries</h1>

    <h2>To do</h2>
    <?php if (!$active): ?>
        <p>You have no parcels to deliver right now.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <tr><th>Tracking number</th><th>Recipient</th><th>Address</th><th>Status</th><th></th></tr>
            <?php foreach ($active as $p): ?>
                <tr>
                    <td><?= e($p['tracking_number']) ?></td>
                    <td><?= e($p['recipient_name']) ?></td>
                    <td><?= e($p['recipient_address']) ?></td>
                    <td><?= e($p['current_status']) ?></td>
                    <td><a href="rider_parcel.php?id=<?= (int) $p['parcel_id'] ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h2>Finished in the last 7 days</h2>
    <?php if (!$finished): ?>
        <p>None.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <tr><th>Tracking number</th><th>Status</th><th>Date and time</th><th></th></tr>
            <?php foreach ($finished as $p): ?>
                <tr>
                    <td><?= e($p['tracking_number']) ?></td>
                    <td><?= e($p['current_status']) ?></td>
                    <td><?= e($p['updated_at']) ?></td>
                    <td><a href="rider_parcel.php?id=<?= (int) $p['parcel_id'] ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
