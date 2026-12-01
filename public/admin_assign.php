<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/delivery.php';
require __DIR__ . '/../includes/nav.php';

$db = getDB();
$admin = requireRole($db, 'admin');

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $parcelId = filter_input(INPUT_POST, 'parcel_id', FILTER_VALIDATE_INT);
    $riderId  = filter_input(INPUT_POST, 'rider_id', FILTER_VALIDATE_INT);

    if (!$parcelId || $parcelId < 1 || !$riderId || $riderId < 1) {
        $errors[] = 'Please choose a parcel and a rider.';
    } else {
        $error = assignRider($db, $parcelId, $riderId, $admin['user_id']);
        if ($error) {
            $errors[] = $error;
        } else {
            // Post/Redirect/Get so a page refresh doesn't resubmit the form
            $_SESSION['flash'] = 'Rider assigned.';
            header('Location: admin_assign.php');
            exit;
        }
    }
}

if (!empty($_SESSION['flash'])) {
    $success = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$riders = getActiveRiders($db);

// Parcels waiting for pickup (can be assigned or reassigned)
$placeholders = implode(',', array_fill(0, count(ASSIGNABLE_STATUSES), '?'));
$stmt = $db->prepare(
    "SELECT p.parcel_id, p.tracking_number, p.recipient_address, p.weight,
            p.current_status, p.assigned_rider_id, r.email AS rider_email, p.created_at
     FROM parcels p
     LEFT JOIN users r ON r.user_id = p.assigned_rider_id
     WHERE p.current_status IN ($placeholders)
     ORDER BY p.created_at
     LIMIT 200"
);
$stmt->execute(ASSIGNABLE_STATUSES);
$pending = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Parcels already with a rider (read-only overview)
$excluded = array_merge(ASSIGNABLE_STATUSES, FINISHED_STATUSES);
$placeholders = implode(',', array_fill(0, count($excluded), '?'));
$stmt = $db->prepare(
    "SELECT p.tracking_number, p.current_status, r.email AS rider_email, p.updated_at
     FROM parcels p
     LEFT JOIN users r ON r.user_id = p.assigned_rider_id
     WHERE p.current_status NOT IN ($placeholders)
     ORDER BY p.updated_at DESC
     LIMIT 200"
);
$stmt->execute($excluded);
$inDelivery = $stmt->fetchAll(PDO::FETCH_ASSOC);

$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Assign Riders</title>
</head>
<body>
    <?php renderNav($admin); ?>
    <h1>Assign Riders</h1>

    <?php foreach ($errors as $err): ?>
        <p style="color:red;"><?= e($err) ?></p>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <p style="color:green;"><?= e($success) ?></p>
    <?php endif; ?>

    <h2>Awaiting pickup</h2>
    <?php if (!$riders): ?>
        <p>There are no active riders, so parcels cannot be assigned yet.</p>
    <?php endif; ?>

    <?php if (!$pending): ?>
        <p>No parcels are waiting for a rider.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <tr>
                <th>Tracking number</th><th>Address</th><th>Weight (kg)</th>
                <th>Status</th><th>Rider</th><th>Assign to</th>
            </tr>
            <?php foreach ($pending as $p): ?>
                <tr>
                    <td><?= e($p['tracking_number']) ?></td>
                    <td><?= e($p['recipient_address']) ?></td>
                    <td><?= e($p['weight']) ?></td>
                    <td><?= e($p['current_status']) ?></td>
                    <td><?= e($p['rider_email'] ?? '-') ?></td>
                    <td>
                        <?php if ($riders): ?>
                            <form method="post" action="admin_assign.php">
                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                <input type="hidden" name="parcel_id" value="<?= (int) $p['parcel_id'] ?>">
                                <select name="rider_id" required>
                                    <option value="">Choose rider</option>
                                    <?php foreach ($riders as $r): ?>
                                        <option value="<?= (int) $r['user_id'] ?>"
                                            <?= (int) $r['user_id'] === (int) $p['assigned_rider_id'] ? 'selected' : '' ?>>
                                            <?= e($r['email']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit"><?= $p['assigned_rider_id'] ? 'Reassign' : 'Assign' ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h2>With riders</h2>
    <?php if (!$inDelivery): ?>
        <p>No parcels are currently out with riders.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <tr><th>Tracking number</th><th>Status</th><th>Rider</th><th>Last update</th></tr>
            <?php foreach ($inDelivery as $p): ?>
                <tr>
                    <td><?= e($p['tracking_number']) ?></td>
                    <td><?= e($p['current_status']) ?></td>
                    <td><?= e($p['rider_email'] ?? '-') ?></td>
                    <td><?= e($p['updated_at']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
