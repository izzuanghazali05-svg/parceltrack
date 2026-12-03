<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/delivery.php';
require __DIR__ . '/../includes/layout.php';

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
     LEFT JOIN users_compat r ON r.user_id = p.assigned_rider_id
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
    "SELECT p.parcel_id, p.tracking_number, p.current_status, r.email AS rider_email, p.updated_at
     FROM parcels p
     LEFT JOIN users_compat r ON r.user_id = p.assigned_rider_id
     WHERE p.current_status NOT IN ($placeholders)
     ORDER BY p.updated_at DESC
     LIMIT 200"
);
$stmt->execute($excluded);
$inDelivery = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Delivered / returned in the last 30 days, with the proof photo event if there is one
$placeholders = implode(',', array_fill(0, count(FINISHED_STATUSES), '?'));
$stmt = $db->prepare(
    "SELECT p.parcel_id, p.tracking_number, p.current_status, r.email AS rider_email, p.updated_at,
            (SELECT MAX(sh.status_event_id) FROM status_history sh
             WHERE sh.parcel_id = p.parcel_id AND sh.proof_photo_key IS NOT NULL) AS proof_event_id
     FROM parcels p
     LEFT JOIN users_compat r ON r.user_id = p.assigned_rider_id
     WHERE p.current_status IN ($placeholders)
       AND p.updated_at >= NOW() - INTERVAL 30 DAY
     ORDER BY p.updated_at DESC
     LIMIT 200"
);
$stmt->execute(FINISHED_STATUSES);
$finished = $stmt->fetchAll(PDO::FETCH_ASSOC);

function parcelLink(array $p) {
    return '<a class="mono" href="admin_parcel.php?id=' . (int) $p['parcel_id'] . '">' . e($p['tracking_number']) . '</a>';
}

$unassignedCount = count(array_filter($pending, fn($p) => $p['assigned_rider_id'] === null));
$csrf = csrfToken();

renderHeader('Assign Riders', $admin);
?>
<div class="page-header">
    <div>
        <h1>Assign Riders</h1>
        <p class="subtitle">Give each new parcel to a rider. You can change the rider until the parcel is picked up.</p>
    </div>
</div>

<?php renderAlerts($errors, $success); ?>

<div class="stats">
    <div class="stat">
        <span class="stat-icon"><?= icon('inbox') ?></span>
        <div><div class="stat-value"><?= $unassignedCount ?></div><div class="stat-label">Need a rider</div></div>
    </div>
    <div class="stat">
        <span class="stat-icon"><?= icon('clock') ?></span>
        <div><div class="stat-value"><?= count($pending) - $unassignedCount ?></div><div class="stat-label">Waiting for pickup</div></div>
    </div>
    <div class="stat">
        <span class="stat-icon"><?= icon('truck') ?></span>
        <div><div class="stat-value"><?= count($inDelivery) ?></div><div class="stat-label">With riders</div></div>
    </div>
    <div class="stat">
        <span class="stat-icon"><?= icon('users') ?></span>
        <div><div class="stat-value"><?= count($riders) ?></div><div class="stat-label">Active riders</div></div>
    </div>
</div>

<?php if (!$riders): ?>
    <div class="alert alert-warning" role="alert">
        <?= icon('alert') ?>
        <div class="alert-body">There are no active riders, so parcels cannot be assigned yet.</div>
    </div>
<?php endif; ?>

<section class="card" aria-labelledby="pending-title">
    <div class="card-header">
        <h2 id="pending-title">Awaiting pickup <span class="count"><?= count($pending) ?></span></h2>
        <?php if ($pending): ?>
            <label class="search js-only">
                <span class="sr-only">Search parcels awaiting pickup</span>
                <?= icon('search') ?>
                <input class="input" type="search" placeholder="Search tracking no., address, rider" data-filter="#pending-table">
            </label>
        <?php endif; ?>
    </div>

    <?php if (!$pending): ?>
        <div class="empty">
            <?= icon('inbox') ?>
            <p class="empty-title">Nothing to assign</p>
            <p>New parcels registered by sellers will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="pending-table">
                <thead>
                    <tr>
                        <th>Tracking no.</th><th>Address</th><th>Weight</th>
                        <th>Status</th><th>Rider</th><th>Assign to</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending as $p): ?>
                        <tr>
                            <td data-label="Tracking no."><?= parcelLink($p) ?></td>
                            <td data-label="Address"><?= e($p['recipient_address']) ?></td>
                            <td data-label="Weight"><?= e($p['weight']) ?> kg</td>
                            <td data-label="Status"><?= statusBadge($p['current_status']) ?></td>
                            <td data-label="Rider">
                                <?= $p['rider_email'] ? e($p['rider_email']) : '<span class="muted">Not assigned</span>' ?>
                            </td>
                            <td data-label="Assign to" class="td-full">
                                <?php if ($riders): ?>
                                    <form method="post" action="admin_assign.php" class="inline-form">
                                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="parcel_id" value="<?= (int) $p['parcel_id'] ?>">
                                        <select class="select" name="rider_id" required
                                                aria-label="Rider for <?= e($p['tracking_number']) ?>">
                                            <option value="">Choose rider</option>
                                            <?php foreach ($riders as $r): ?>
                                                <option value="<?= (int) $r['user_id'] ?>"
                                                    <?= (int) $r['user_id'] === (int) $p['assigned_rider_id'] ? 'selected' : '' ?>>
                                                    <?= e($r['email']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-primary">
                                            <?= $p['assigned_rider_id'] ? 'Reassign' : 'Assign' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="empty" data-filter-empty="#pending-table" hidden>No parcels match your search.</p>
        </div>
    <?php endif; ?>
</section>

<section class="card" aria-labelledby="riders-title">
    <div class="card-header">
        <h2 id="riders-title">With riders <span class="count"><?= count($inDelivery) ?></span></h2>
        <?php if ($inDelivery): ?>
            <label class="search js-only">
                <span class="sr-only">Search parcels with riders</span>
                <?= icon('search') ?>
                <input class="input" type="search" placeholder="Search tracking no., status, rider" data-filter="#delivery-table">
            </label>
        <?php endif; ?>
    </div>

    <?php if (!$inDelivery): ?>
        <div class="empty">
            <?= icon('truck') ?>
            <p class="empty-title">No parcels on the road</p>
            <p>Parcels appear here once a rider picks them up.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="delivery-table">
                <thead>
                    <tr><th>Tracking no.</th><th>Status</th><th>Rider</th><th>Last update</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($inDelivery as $p): ?>
                        <tr>
                            <td data-label="Tracking no."><?= parcelLink($p) ?></td>
                            <td data-label="Status"><?= statusBadge($p['current_status']) ?></td>
                            <td data-label="Rider"><?= e($p['rider_email'] ?? '-') ?></td>
                            <td data-label="Last update" class="muted"><?= formatDateTime($p['updated_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="empty" data-filter-empty="#delivery-table" hidden>No parcels match your search.</p>
        </div>
    <?php endif; ?>
</section>

<section class="card" aria-labelledby="finished-title">
    <div class="card-header">
        <h2 id="finished-title">Finished in the last 30 days <span class="count"><?= count($finished) ?></span></h2>
        <?php if ($finished): ?>
            <label class="search js-only">
                <span class="sr-only">Search finished parcels</span>
                <?= icon('search') ?>
                <input class="input" type="search" placeholder="Search tracking no., status, rider" data-filter="#finished-table">
            </label>
        <?php endif; ?>
    </div>

    <?php if (!$finished): ?>
        <div class="empty">
            <?= icon('check') ?>
            <p class="empty-title">No finished deliveries yet</p>
            <p>Delivered and returned parcels appear here with their proof photo.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="finished-table">
                <thead>
                    <tr><th>Tracking no.</th><th>Status</th><th>Rider</th><th>Finished</th><th>Proof</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($finished as $p): ?>
                        <tr>
                            <td data-label="Tracking no."><?= parcelLink($p) ?></td>
                            <td data-label="Status"><?= statusBadge($p['current_status']) ?></td>
                            <td data-label="Rider"><?= e($p['rider_email'] ?? '-') ?></td>
                            <td data-label="Finished" class="muted"><?= formatDateTime($p['updated_at']) ?></td>
                            <td data-label="Proof">
                                <?php if ($p['proof_event_id']): ?>
                                    <a class="btn btn-sm" href="proof_photo.php?id=<?= (int) $p['proof_event_id'] ?>"
                                       target="_blank" rel="noopener"><?= icon('image') ?> View photo</a>
                                <?php else: ?>
                                    <span class="muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="empty" data-filter-empty="#finished-table" hidden>No parcels match your search.</p>
        </div>
    <?php endif; ?>
</section>
<?php renderFooter(); ?>
