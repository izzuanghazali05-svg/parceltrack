<?php
// Serves a proof-of-delivery photo to the people allowed to see it:
// any admin, the rider who took it, and the seller who owns the parcel.
// Link to it as proof_photo.php?id=<status_event_id>
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/delivery.php';

$db = getDB();
$user = requireRole($db, 'admin', 'seller', 'rider');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Photo not found.');
}

$stmt = $db->prepare(
    'SELECT sh.proof_photo_key, sh.changed_by, p.seller_id
     FROM status_history sh
     JOIN parcels p ON p.parcel_id = sh.parcel_id
     WHERE sh.status_event_id = ? AND sh.proof_photo_key IS NOT NULL'
);
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

$allowed = $row && (
    $user['role'] === 'admin'
    || ($user['role'] === 'rider' && (int) $row['changed_by'] === $user['user_id'])
    || ($user['role'] === 'seller' && (int) $row['seller_id'] === $user['user_id'])
);

// Same response whether the photo doesn't exist or the user may not see it
if (!$allowed || !preg_match(PROOF_KEY_REGEX, $row['proof_photo_key'])) {
    http_response_code(404);
    exit('Photo not found.');
}

$path = PROOF_DIR . '/' . $row['proof_photo_key'];
if (!is_file($path)) {
    error_log('Proof photo missing on disk: ' . $row['proof_photo_key']);
    http_response_code(404);
    exit('Photo not found.');
}

$type = str_ends_with($row['proof_photo_key'], '.png') ? 'image/png' : 'image/jpeg';

header('Content-Type: ' . $type);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="proof-' . $id . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store');
readfile($path);
