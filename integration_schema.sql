-- Run this against the existing `parceltrack` database AFTER schema.sql.
-- Do not run either contributed M2/M3 database/schema.sql: they recreate users.
-- Safe for the current Module 1 schema, which uses users.id and title-case roles.
USE parceltrack;

CREATE TABLE IF NOT EXISTS parcels (
    parcel_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tracking_number VARCHAR(32) NOT NULL,
    seller_id BIGINT UNSIGNED NOT NULL,
    recipient_name VARCHAR(100) NOT NULL,
    recipient_phone VARCHAR(20) NOT NULL,
    recipient_address VARCHAR(255) NOT NULL,
    weight DECIMAL(6,2) NOT NULL,
    current_status VARCHAR(30) NOT NULL DEFAULT 'Registered',
    assigned_rider_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    anonymised_at DATETIME NULL,
    PRIMARY KEY (parcel_id),
    UNIQUE KEY uq_parcels_tracking (tracking_number),
    KEY ix_parcels_seller (seller_id),
    KEY ix_parcels_rider_status (assigned_rider_id, current_status),
    KEY ix_parcels_status (current_status),
    CONSTRAINT fk_parcels_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_parcels_rider FOREIGN KEY (assigned_rider_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS status_history (
    status_event_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    parcel_id BIGINT UNSIGNED NOT NULL,
    changed_by BIGINT UNSIGNED NOT NULL,
    status VARCHAR(30) NOT NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    proof_photo_key VARCHAR(64) NULL,
    note VARCHAR(255) NULL,
    PRIMARY KEY (status_event_id),
    KEY ix_history_parcel_time (parcel_id, changed_at),
    CONSTRAINT fk_history_parcel FOREIGN KEY (parcel_id) REFERENCES parcels(parcel_id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- M2 public tracking throttling. Store a keyed IP digest instead of a raw address.
CREATE TABLE IF NOT EXISTS rate_limits (
    bucket_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    window_start DATETIME NOT NULL,
    hits INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (bucket_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Read-only naming adapter for M2/M3 code. M1 remains the sole owner of user accounts.
CREATE OR REPLACE VIEW users_compat AS
SELECT id AS user_id, username AS email,
       LOWER(role) AS role, is_active
FROM users;
