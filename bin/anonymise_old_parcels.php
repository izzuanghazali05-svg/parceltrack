<?php
declare(strict_types=1);
// Run from the command line only. Recipient fields are anonymised 12 months after delivery.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Not allowed.'); }
require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/db.php';
$stmt = db()->prepare("UPDATE parcels p
 SET p.recipient_name = 'Anonymised', p.recipient_phone = '0000000000',
     p.recipient_address = 'Anonymised', p.anonymised_at = UTC_TIMESTAMP()
 WHERE p.anonymised_at IS NULL AND p.current_status = 'Delivered'
 AND EXISTS (SELECT 1 FROM status_history sh WHERE sh.parcel_id = p.parcel_id
   AND sh.status = 'Delivered' AND sh.changed_at < UTC_TIMESTAMP() - INTERVAL 12 MONTH)");
$stmt->execute();
fwrite(STDOUT, 'Anonymised parcels: ' . $stmt->rowCount() . PHP_EOL);
