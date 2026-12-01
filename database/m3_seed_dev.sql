-- DEVELOPMENT TEST DATA ONLY. Never run on a real database.
-- Password hash '!' is not a valid hash, so these accounts cannot log in through M1's real login;
-- use public/dev_login.php instead.
USE parceltrack;

INSERT IGNORE INTO users (email, password_hash, role) VALUES
  ('admin@test.local',  '!', 'admin'),
  ('seller@test.local', '!', 'seller'),
  ('rider1@test.local', '!', 'rider'),
  ('rider2@test.local', '!', 'rider');

INSERT IGNORE INTO parcels
  (tracking_number, seller_id, recipient_name, recipient_phone, recipient_address, weight)
SELECT t.tracking_number, u.user_id, t.recipient_name, t.recipient_phone, t.recipient_address, t.weight
FROM (
  SELECT 'RX00000000A1' AS tracking_number, 'Test Recipient One' AS recipient_name,
         '0120000001' AS recipient_phone, '1 Test Street, Test City' AS recipient_address, 1.20 AS weight
  UNION ALL
  SELECT 'RX00000000A2', 'Test Recipient Two', '0120000002', '2 Test Street, Test City', 0.50
  UNION ALL
  SELECT 'RX00000000A3', 'Test Recipient Three', '0120000003', '3 Test Street, Test City', 3.75
) AS t
JOIN users u ON u.email = 'seller@test.local';

INSERT INTO status_history (parcel_id, changed_by, status, changed_at)
SELECT p.parcel_id, p.seller_id, 'Registered', p.created_at
FROM parcels p
WHERE p.tracking_number LIKE 'RX00000000A%'
  AND NOT EXISTS (SELECT 1 FROM status_history sh WHERE sh.parcel_id = p.parcel_id);
