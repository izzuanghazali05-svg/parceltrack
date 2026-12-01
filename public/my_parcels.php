<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/auth_temp.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';

$sellerId = requireSeller();

// Read and limit the search text
$search = trim($_GET['q'] ?? '');
$search = mb_substr($search, 0, 50);

$db = getDB();

if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $db->prepare(
        'SELECT parcel_id, tracking_number, recipient_name, current_status, created_at
         FROM parcels
         WHERE seller_id = ? AND (tracking_number LIKE ? OR recipient_name LIKE ?)
         ORDER BY created_at DESC
         LIMIT 50'
    );
    $stmt->execute([$sellerId, $like, $like]);
} else {
    $stmt = $db->prepare(
        'SELECT parcel_id, tracking_number, recipient_name, current_status, created_at
         FROM parcels
         WHERE seller_id = ?
         ORDER BY created_at DESC
         LIMIT 50'
    );
    $stmt->execute([$sellerId]);
}

$parcels = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Parcels</title>
</head>
<body>
    <h1>My Parcels</h1>
    <p><a href="register_parcel.php">Register a new parcel</a></p>

    <form method="get" action="my_parcels.php">
        <input type="text" name="q" maxlength="50" placeholder="Tracking no. or recipient name" value="<?= e($search) ?>">
        <button type="submit">Search</button>
    </form>

    <?php if (!$parcels): ?>
        <p>No parcels found.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <tr>
                <th>Tracking number</th>
                <th>Recipient</th>
                <th>Status</th>
                <th>Registered</th>
            </tr>
            <?php foreach ($parcels as $p): ?>
                <tr>
                    <td><a href="my_parcel.php?id=<?= (int) $p['parcel_id'] ?>"><?= e($p['tracking_number']) ?></a></td>                    <td><?= e($p['recipient_name']) ?></td>
                    <td><?= e($p['current_status']) ?></td>
                    <td><?= e($p['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>