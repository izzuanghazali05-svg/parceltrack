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
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Track Your Parcel</title>
</head>
<body>
    <h1>Track Your Parcel</h1>

    <form method="get" action="track.php">
        <input type="text" name="t" maxlength="20" placeholder="e.g. RX3F9A1C7B20" value="<?= e($tracking) ?>" required>
        <button type="submit">Track</button>
    </form>

    <?php if ($error): ?>
        <p style="color:red;"><?= e($error) ?></p>
    <?php elseif ($events): ?>
        <h2>Status: <?= e(end($events)['status']) ?></h2>
        <table border="1" cellpadding="6">
            <tr><th>Status</th><th>Date and time</th></tr>
            <?php foreach ($events as $ev): ?>
                <tr>
                    <td><?= e($ev['status']) ?></td>
                    <td><?= e($ev['changed_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>