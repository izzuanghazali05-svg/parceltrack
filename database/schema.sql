CREATE DATABASE parceltrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parceltrack;

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','seller','rider') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE parcels (
  parcel_id INT AUTO_INCREMENT PRIMARY KEY,
  tracking_number VARCHAR(32) NOT NULL UNIQUE,
  seller_id INT NOT NULL,
  recipient_name VARCHAR(100) NOT NULL,
  recipient_phone VARCHAR(20) NOT NULL,
  recipient_address VARCHAR(255) NOT NULL,
  weight DECIMAL(6,2) NOT NULL,
  current_status VARCHAR(30) NOT NULL DEFAULT 'Registered',
  assigned_rider_id INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (seller_id) REFERENCES users(user_id),
  FOREIGN KEY (assigned_rider_id) REFERENCES users(user_id)
);

CREATE TABLE status_history (
  status_event_id INT AUTO_INCREMENT PRIMARY KEY,
  parcel_id INT NOT NULL,
  changed_by INT NOT NULL,
  status VARCHAR(30) NOT NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  proof_photo_key VARCHAR(255) NULL,
  FOREIGN KEY (parcel_id) REFERENCES parcels(parcel_id),
  FOREIGN KEY (changed_by) REFERENCES users(user_id)
);

ALTER TABLE parceltrack.parcels ADD COLUMN anonymised_at DATETIME NULL;

-- M2 additions
ALTER TABLE parcels ADD COLUMN anonymised_at DATETIME NULL;

CREATE TABLE rate_limits (
  ip VARCHAR(45) NOT NULL PRIMARY KEY,
  window_start DATETIME NOT NULL,
  hits INT NOT NULL
);