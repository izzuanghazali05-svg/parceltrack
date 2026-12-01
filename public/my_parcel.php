<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/auth_temp.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';

$sellerId = requireSeller();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Parcel not found.');
}

$db = getDB();

// Ownership check: the parcel must belong to the logged-in seller
$stmt = $db->prepare(
    'SELECT parcel_id, tracking_number, recipient_name, recipient_phone,
            recipient_address, weight, current_status, created_at
     FROM parcels
     WHERE parcel_id = ? AND seller_id = ?'
);
$stmt->execute([$id, $sellerId]);
$parcel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$parcel) {
    // Same message whether it doesn't exist or belongs to someone else
    http_response_code(404);
    exit('Parcel not found.');
}

$stmt = $db->prepare(
    'SELECT status, changed_at FROM status_history
     WHERE parcel_id = ? ORDER BY changed_at, status_event_id'
);
$stmt->execute([$id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Parcel Details</title>
</head>
<body>
    <h1>Parcel <?= e($parcel['tracking_number']) ?></h1>
    <p><a href="my_parcels.php">Back to my parcels</a></p>

    <p>Recipient: <?= e($parcel['recipient_name']) ?></p>
    <p>Phone: <?= e($parcel['recipient_phone']) ?></p>
    <p>Address: <?= e($parcel['recipient_address']) ?></p>
    <p>Weight: <?= e($parcel['weight']) ?> kg</p>
    <p>Current status: <?= e($parcel['current_status']) ?></p>

    <h2>History</h2>
    <table border="1" cellpadding="6">
        <tr><th>Status</th><th>Date and time</th></tr>
        <?php foreach ($history as $h): ?>
            <tr>
                <td><?= e($h['status']) ?></td>
                <td><?= e($h['changed_at']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>