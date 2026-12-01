<?php
// P3: anonymise recipient data 12 months after delivery. Run from the command line only.
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Not allowed.');
}

require __DIR__ . '/../includes/db.php';

$db = getDB();

$stmt = $db->prepare(
    "UPDATE parcels p
     SET p.recipient_name = 'Anonymised',
         p.recipient_phone = '0000000000',
         p.recipient_address = 'Anonymised',
         p.anonymised_at = NOW()
     WHERE p.anonymised_at IS NULL
       AND p.current_status = 'Delivered'
       AND EXISTS (
           SELECT 1 FROM status_history sh
           WHERE sh.parcel_id = p.parcel_id
             AND sh.status = 'Delivered'
             AND sh.changed_at < NOW() - INTERVAL 12 MONTH
       )"
);
$stmt->execute();

echo 'Anonymised parcels: ' . $stmt->rowCount() . PHP_EOL;