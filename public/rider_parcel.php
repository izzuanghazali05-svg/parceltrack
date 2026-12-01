<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/delivery.php';
require __DIR__ . '/../includes/layout.php';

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
$confirmFinal = [
    STATUS_DELIVERED => 'Mark this parcel as Delivered? This cannot be undone.',
    STATUS_RETURNED  => 'Mark this parcel as Returned to Seller? This cannot be undone.',
];
$mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($parcel['recipient_address']);

renderHeader('Parcel ' . $parcel['tracking_number'], $rider, 'rider_parcels.php');
?>
<a class="back-link" href="rider_parcels.php"><?= icon('arrow-left') ?> My Deliveries</a>

<div class="page-header">
    <div>
        <h1 class="mono"><?= e($parcel['tracking_number']) ?></h1>
        <p class="subtitle">Current status: <?= statusBadge($parcel['current_status']) ?></p>
    </div>
</div>

<?php renderAlerts($errors, $success); ?>

<div class="detail-layout">
        <section class="card area-info" aria-labelledby="recipient-title">
            <div class="card-header"><h2 id="recipient-title"><?= icon('user') ?> Recipient</h2></div>
            <div class="card-body">
                <dl class="details">
                    <div><dt>Name</dt><dd><?= e($parcel['recipient_name']) ?></dd></div>
                    <div><dt>Phone</dt><dd><?= e($parcel['recipient_phone']) ?></dd></div>
                    <div><dt>Address</dt><dd><?= e($parcel['recipient_address']) ?></dd></div>
                    <div><dt>Weight</dt><dd><?= e($parcel['weight']) ?> kg</dd></div>
                </dl>
            </div>
            <div class="card-footer actions">
                <a class="btn" href="tel:<?= e($parcel['recipient_phone']) ?>"><?= icon('phone') ?> Call</a>
                <a class="btn" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener noreferrer"><?= icon('map-pin') ?> Open in Maps</a>
            </div>
        </section>

    <section class="card area-update" aria-labelledby="update-title">
        <div class="card-header"><h2 id="update-title"><?= icon('truck') ?> Update status</h2></div>
        <div class="card-body">
            <?php if (!$nextStatuses): ?>
                <div class="empty">
                    <?= icon('check') ?>
                    <p class="empty-title">This delivery is finished</p>
                    <p>No further updates are possible.</p>
                </div>
            <?php else: ?>
                <form method="post" action="rider_parcel.php?id=<?= (int) $parcel['parcel_id'] ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

                    <fieldset class="choices">
                        <legend class="label">New status</legend>
                        <?php foreach ($nextStatuses as $s): ?>
                            <label class="choice">
                                <input type="radio" name="status" value="<?= e($s) ?>" required
                                    <?= $s === $newStatus ? 'checked' : '' ?>
                                    <?= isset($confirmFinal[$s]) ? 'data-confirm="' . e($confirmFinal[$s]) . '"' : '' ?>>
                                <span class="choice-text">
                                    <span class="choice-title"><?= e($s) ?></span>
                                    <span class="choice-desc"><?= e(STATUS_DESCRIPTIONS[$s] ?? '') ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </fieldset>

                    <?php if (in_array(STATUS_DELIVERED, $nextStatuses, true)): ?>
                        <div class="field" data-show-when="status=<?= e(STATUS_DELIVERED) ?>">
                            <label class="label" for="proof_photo">
                                <?= icon('camera') ?> Proof-of-delivery photo <span class="req always">*</span>
                            </label>
                            <input class="input" type="file" id="proof_photo" name="proof_photo"
                                   accept="image/jpeg,image/png" capture="environment"
                                   data-preview="#photo-preview" data-error="#photo-error"
                                   data-max-bytes="<?= PROOF_MAX_BYTES ?>">
                            <p class="hint">Required for Delivered. JPEG or PNG, up to 5 MB. On a phone this opens the camera.</p>
                            <p class="field-error" id="photo-error" role="alert" hidden></p>
                            <div class="preview" id="photo-preview" hidden><img src="" alt="Preview of the selected photo"></div>
                        </div>
                    <?php endif; ?>

                    <div class="field<?= $newStatus === STATUS_FAILED ? ' is-required' : '' ?>"
                         data-required-when="status=<?= e(STATUS_FAILED) ?>">
                        <label class="label" for="note">Note <span class="req">*</span></label>
                        <textarea class="textarea" id="note" name="note" maxlength="255" rows="3"
                                  placeholder="e.g. Nobody home, left a card"><?= e($note) ?></textarea>
                        <p class="hint">Required if the delivery failed. Only admins and riders can see notes.</p>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block" data-loading-text="Saving…">
                        <?= icon('check') ?> Save status
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <section class="card area-history" aria-labelledby="history-title">
        <div class="card-header"><h2 id="history-title"><?= icon('clock') ?> History</h2></div>
        <div class="card-body">
            <ol class="timeline">
                <?php foreach ($history as $h): ?>
                    <li>
                        <div class="timeline-head">
                            <?= statusBadge($h['status']) ?>
                            <?= formatDateTime($h['changed_at']) ?>
                        </div>
                        <?php if ($h['note'] !== null && $h['note'] !== ''): ?>
                            <p class="timeline-note"><?= e($h['note']) ?></p>
                        <?php endif; ?>
                        <?php if ($h['proof_photo_key']): ?>
                            <a class="timeline-link" href="proof_photo.php?id=<?= (int) $h['status_event_id'] ?>"
                               target="_blank" rel="noopener"><?= icon('image') ?> View proof photo</a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>
</div>
<?php renderFooter(); ?>
