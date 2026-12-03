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
$history = array_map(static fn($row, $i) => ['status_event_id' => $i + 1, 'status' => $row['status'], 'changed_at' => $row['changed_at']], $history, array_keys($history));
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/layout.php';
$user = requireRole($db, 'seller');
renderHeader('Parcel details', $user, 'my_parcels.php');
?>
<a class="back-link" href="my_parcels.php"><?= icon('arrow-left') ?> My parcels</a>
<div class="page-header"><div><h1 class="mono"><?= e($parcel['tracking_number']) ?></h1><p class="subtitle">Parcel details and delivery history</p></div><?= statusBadge($parcel['current_status']) ?></div>
<div class="grid-2">
  <section class="card"><div class="card-header"><h2>Recipient details</h2></div><div class="card-body"><dl class="details">
    <div><dt>Name</dt><dd><?= e($parcel['recipient_name']) ?></dd></div><div><dt>Phone</dt><dd><?= e($parcel['recipient_phone']) ?></dd></div><div><dt>Address</dt><dd><?= e($parcel['recipient_address']) ?></dd></div><div><dt>Weight</dt><dd><?= e($parcel['weight']) ?> kg</dd></div><div><dt>Registered</dt><dd><?= formatDateTime($parcel['created_at']) ?></dd></div>
  </dl></div></section>
  <section class="card"><div class="card-header"><h2>Status history</h2></div><div class="card-body"><?php renderStatusTimeline($history, false); ?></div></section>
</div>
<?php renderFooter(); ?>
