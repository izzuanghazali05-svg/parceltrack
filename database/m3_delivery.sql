-- M3 Delivery changes. Run once after schema.sql.
USE parceltrack;

-- Reason for a failed delivery / assignment details.
-- Shown to admins and riders only; the public tracking page does not select it.
ALTER TABLE status_history ADD COLUMN note VARCHAR(255) NULL;

-- Rider dashboard looks up parcels by rider and status
CREATE INDEX idx_parcels_rider_status ON parcels (assigned_rider_id, current_status);
