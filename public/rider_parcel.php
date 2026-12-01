<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/delivery.php';
require __DIR__ . '/../includes/nav.php';

$db = getDB();
$rider = requireRole($db, 'rider');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Parcel not found.');
}

function loadRiderParcel(PDO $db, $parcelId, $riderId) {
    $stmt = $db->prepare(
        'SELECT parcel_id, tracking_number, recipient_name, recipient_phone,
                recipient_address, weight, current_status
         FROM parcels
         WHERE parcel_id = ? AND assigned_rider_id = ?'
    );
    $stmt->execute([$parcelId, $riderId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Ownership check: riders only see parcels assigned to them
$parcel = loadRiderParcel($db, $id, $rider['user_id']);
if (!$parcel) {
    // Same message whether it doesn't exist or belongs to another rider
    http_response_code(404);
    exit('Parcel not found.');
}

$errors = [];
$newStatus = '';
$note = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // A file larger than post_max_size empties $_POST, so the CSRF token disappears too
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = 'Photo is too large. Maximum size is 5 MB.';
    } else {
        checkCsrf();

        $newStatus = (string) ($_POST['status'] ?? '');
        $note = trim((string) ($_POST['note'] ?? ''));

        if (!in_array($newStatus, allowedNextStatuses($parcel['current_status']), true)) {
            $errors[] = 'Please choose a valid next status.';
        }
        if (mb_strlen($note) > NOTE_MAX_LENGTH) {
            $errors[] = 'Note must be 255 characters or fewer.';
        }
        if ($newStatus === STATUS_FAILED && mb_strlen($note) < 3) {
            $errors[] = 'Please give a reason why the delivery failed.';
        }

        $photoKey = null;
        if (!$errors && $newStatus === STATUS_DELIVERED) {
            try {
                $photoKey = storeProofPhoto($_FILES['proof_photo'] ?? []);
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            }
        }

        if (!$errors) {
            $error = riderUpdateStatus(
                $db, $id, $rider['user_id'], $newStatus, $note === '' ? null : $note, $photoKey
            );
            if ($error) {
                $errors[] = $error;
            } else {
                $_SESSION['flash'] = 'Status updated to ' . $newStatus . '.';
                header('Location: rider_parcel.php?id=' . $id);
                exit;
            }
        }
    }

    // Reload in case the parcel changed or was reassigned in the meantime
    $parcel = loadRiderParcel($db, $id, $rider['user_id']);
    if (!$parcel) {
        http_response_code(404);
        exit('Parcel not found.');
    }
}

$success = '';
if (!empty($_SESSION['flash'])) {
    $success = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$stmt = $db->prepare(
    'SELECT status_event_id, status, changed_at, note, proof_photo_key
     FROM status_history
     WHERE parcel_id = ? ORDER BY changed_at, status_event_id'
);
$stmt->execute([$id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

$nextStatuses = allowedNextStatuses($parcel['current_status']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delivery Details</title>
</head>
<body>
    <?php renderNav($rider); ?>
    <h1>Parcel <?= e($parcel['tracking_number']) ?></h1>
    <p><a href="rider_parcels.php">Back to my deliveries</a></p>

    <?php foreach ($errors as $err): ?>
        <p style="color:red;"><?= e($err) ?></p>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <p style="color:green;"><?= e($success) ?></p>
    <?php endif; ?>

    <p>Recipient: <?= e($parcel['recipient_name']) ?></p>
    <p>Phone: <a href="tel:<?= e($parcel['recipient_phone']) ?>"><?= e($parcel['recipient_phone']) ?></a></p>
    <p>Address: <?= e($parcel['recipient_address']) ?></p>
    <p>Weight: <?= e($parcel['weight']) ?> kg</p>
    <p>Current status: <strong><?= e($parcel['current_status']) ?></strong></p>

    <?php if ($nextStatuses): ?>
        <h2>Update status</h2>
        <form method="post" action="rider_parcel.php?id=<?= (int) $parcel['parcel_id'] ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

            <p>New status:<br>
            <?php foreach ($nextStatuses as $s): ?>
                <label>
                    <input type="radio" name="status" value="<?= e($s) ?>" required
                        <?= $s === $newStatus ? 'checked' : '' ?>>
                    <?= e($s) ?>
                </label><br>
            <?php endforeach; ?>
            </p>

            <?php if (in_array(STATUS_DELIVERED, $nextStatuses, true)): ?>
                <p>Proof-of-delivery photo (required for Delivered, JPEG or PNG, max 5 MB):<br>
                <input type="file" name="proof_photo" accept="image/jpeg,image/png" capture="environment"></p>
            <?php endif; ?>

            <p>Note (required for Failed Delivery):<br>
            <input type="text" name="note" maxlength="255" size="50" value="<?= e($note) ?>"></p>

            <button type="submit">Save</button>
        </form>
    <?php else: ?>
        <p>This delivery is finished. No further updates are possible.</p>
    <?php endif; ?>

    <h2>History</h2>
    <table border="1" cellpadding="6">
        <tr><th>Status</th><th>Date and time</th><th>Note</th><th>Photo</th></tr>
        <?php foreach ($history as $h): ?>
            <tr>
                <td><?= e($h['status']) ?></td>
                <td><?= e($h['changed_at']) ?></td>
                <td><?= e($h['note'] ?? '') ?></td>
                <td>
                    <?php if ($h['proof_photo_key']): ?>
                        <a href="proof_photo.php?id=<?= (int) $h['status_event_id'] ?>" target="_blank">View</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
