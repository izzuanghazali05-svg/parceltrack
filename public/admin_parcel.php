<?php
// Admin: full details and delivery history of any parcel, including proof-of-delivery photos.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/delivery.php';
require __DIR__ . '/../includes/layout.php';

$db = getDB();
$admin = requireRole($db, 'admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Parcel not found.');
}

$stmt = $db->prepare(
    'SELECT p.parcel_id, p.tracking_number, p.recipient_name, p.recipient_phone, p.recipient_address,
            p.weight, p.current_status, p.created_at, p.updated_at,
            s.email AS seller_email, r.email AS rider_email
     FROM parcels p
     JOIN users_compat s ON s.user_id = p.seller_id
     LEFT JOIN users_compat r ON r.user_id = p.assigned_rider_id
     WHERE p.parcel_id = ?'
);
$stmt->execute([$id]);
$parcel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$parcel) {
    http_response_code(404);
    exit('Parcel not found.');
}

$stmt = $db->prepare(
    'SELECT sh.status_event_id, sh.status, sh.changed_at, sh.note, sh.proof_photo_key,
            u.email AS changed_by_email
     FROM status_history sh
     JOIN users_compat u ON u.user_id = sh.changed_by
     WHERE sh.parcel_id = ?
     ORDER BY sh.changed_at, sh.status_event_id'
);
$stmt->execute([$id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Show who made each change, after any note
foreach ($history as &$h) {
    $by = 'By ' . $h['changed_by_email'];
    $h['note'] = ($h['note'] ?? '') !== '' ? $h['note'] . ' · ' . $by : $by;
}
unset($h);

renderHeader('Parcel ' . $parcel['tracking_number'], $admin, 'admin_assign.php');
?>
<a class="back-link" href="admin_assign.php"><?= icon('arrow-left') ?> Assign Riders</a>

<div class="page-header">
    <div>
        <h1 class="mono"><?= e($parcel['tracking_number']) ?></h1>
        <p class="subtitle">Current status: <?= statusBadge($parcel['current_status']) ?></p>
    </div>
</div>

<div class="grid-2">
    <section class="card" aria-labelledby="details-title">
        <div class="card-header"><h2 id="details-title"><?= icon('package') ?> Parcel details</h2></div>
        <div class="card-body">
            <dl class="details">
                <div><dt>Recipient</dt><dd><?= e($parcel['recipient_name']) ?></dd></div>
                <div><dt>Phone</dt><dd><?= e($parcel['recipient_phone']) ?></dd></div>
                <div><dt>Address</dt><dd><?= e($parcel['recipient_address']) ?></dd></div>
                <div><dt>Weight</dt><dd><?= e($parcel['weight']) ?> kg</dd></div>
                <div><dt>Seller</dt><dd><?= e($parcel['seller_email']) ?></dd></div>
                <div><dt>Rider</dt><dd><?= $parcel['rider_email'] ? e($parcel['rider_email']) : '<span class="muted">Not assigned</span>' ?></dd></div>
                <div><dt>Registered</dt><dd><?= formatDateTime($parcel['created_at']) ?></dd></div>
            </dl>
        </div>
    </section>

    <section class="card" aria-labelledby="history-title">
        <div class="card-header"><h2 id="history-title"><?= icon('clock') ?> History</h2></div>
        <div class="card-body">
            <?php renderStatusTimeline($history); ?>
        </div>
    </section>
</div>
<?php renderFooter(); ?>
