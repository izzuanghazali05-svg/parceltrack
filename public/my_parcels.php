<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/auth_temp.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';

$sellerId = requireSeller();

// Read and limit the search text
$search = trim($_GET['q'] ?? '');
$search = mb_substr($search, 0, 50);
$allowedStatuses = ['Registered', 'Assigned', 'Out for Delivery', 'Delivered', 'Failed'];
$statusFilter = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

$db = getDB();

$countStmt = $db->prepare('SELECT current_status, COUNT(*) AS total FROM parcels WHERE seller_id = ? GROUP BY current_status');
$countStmt->execute([$sellerId]);
$statusCounts = array_fill_keys($allowedStatuses, 0);
foreach ($countStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (array_key_exists($row['current_status'], $statusCounts)) {
        $statusCounts[$row['current_status']] = (int) $row['total'];
    }
}
$totalParcels = array_sum($statusCounts);

$conditions = ['seller_id = ?'];
$params = [$sellerId];
if ($search !== '') {
    $conditions[] = '(tracking_number LIKE ? OR recipient_name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like);
}
if ($statusFilter !== '') {
    $conditions[] = 'current_status = ?';
    $params[] = $statusFilter;
}
$sql = 'SELECT parcel_id, tracking_number, recipient_name, current_status, created_at FROM parcels WHERE '
     . implode(' AND ', $conditions) . ' ORDER BY created_at DESC LIMIT 50';
$stmt = $db->prepare($sql);
$stmt->execute($params);

$parcels = $stmt->fetchAll(PDO::FETCH_ASSOC);
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/layout.php';
$user = requireRole($db, 'seller');
renderHeader('My Parcels', $user, 'my_parcels.php');
?>
<div class="page-header"><div><h1>My parcels</h1><p class="subtitle">Search and manage parcels registered by your seller account.</p></div><a class="btn btn-primary" href="register_parcel.php"><?= icon('plus') ?> Register parcel</a></div>
<section class="stats parcel-stats" aria-label="Your parcel totals">
  <a class="stat parcel-stat<?= $statusFilter === '' ? ' is-selected' : '' ?>" href="my_parcels.php" aria-label="All statuses: <?= $totalParcels ?> parcels"><span class="stat-icon"><?= icon('package') ?></span><span><span class="stat-value"><?= $totalParcels ?></span><span class="stat-label">All parcels</span></span></a>
  <?php foreach ($allowedStatuses as $status): $selected = $statusFilter === $status; ?>
    <a class="stat parcel-stat<?= $selected ? ' is-selected' : '' ?>" href="my_parcels.php?status=<?= rawurlencode($status) ?>" aria-label="<?= e($status) ?>: <?= $statusCounts[$status] ?> parcels">
      <span class="stat-icon"><?= icon(match ($status) { 'Delivered' => 'check', 'Failed' => 'alert', default => 'package' }) ?></span>
      <span><span class="stat-value"><?= $statusCounts[$status] ?></span><span class="stat-label"><?= e($status) ?></span></span>
    </a>
  <?php endforeach; ?>
</section>
<section class="card">
  <div class="card-header parcel-list-header"><h2>Parcel list</h2><form method="get" action="my_parcels.php" class="parcel-search"><label class="sr-only" for="parcel-filter">Search parcels</label><span class="parcel-search-field"><?= icon('search') ?><input class="input" id="parcel-filter" type="search" name="q" maxlength="50" value="<?= e($search) ?>" placeholder="Tracking number or recipient"></span><label class="sr-only" for="status-filter">Filter by status</label><select class="select parcel-status-filter" id="status-filter" name="status"><option value="">All statuses</option><?php foreach ($allowedStatuses as $status): ?><option value="<?= e($status) ?>"<?= $statusFilter === $status ? ' selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select><button class="btn btn-primary" type="submit">Filter</button></form></div>
  <div class="card-body">
    <?php if (!$parcels): ?><div class="empty"><p class="empty-title">No parcels found</p><p>Your registered parcels will appear here.</p></div>
    <?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>Tracking number</th><th>Recipient</th><th>Status</th><th>Registered</th></tr></thead><tbody>
      <?php foreach ($parcels as $p): ?><tr><td data-label="Tracking number"><a class="mono" href="my_parcel.php?id=<?= (int) $p['parcel_id'] ?>"><?= e($p['tracking_number']) ?></a></td><td data-label="Recipient"><?= e($p['recipient_name']) ?></td><td data-label="Status"><?= statusBadge($p['current_status']) ?></td><td data-label="Registered" class="muted"><?= formatDateTime($p['created_at']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </div>
</section>
<?php renderFooter(); ?>
