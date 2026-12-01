<?php
// M3 Delivery: status rules, rider assignment and proof-of-delivery photos.

const STATUS_REGISTERED = 'Registered';
const STATUS_ASSIGNED   = 'Assigned';
const STATUS_PICKED_UP  = 'Picked Up';
const STATUS_OUT        = 'Out for Delivery';
const STATUS_DELIVERED  = 'Delivered';
const STATUS_FAILED     = 'Failed Delivery';
const STATUS_RETURNED   = 'Returned to Seller';

// Which statuses a rider may move a parcel to, keyed by its current status
const RIDER_TRANSITIONS = [
    STATUS_ASSIGNED  => [STATUS_PICKED_UP],
    STATUS_PICKED_UP => [STATUS_OUT],
    STATUS_OUT       => [STATUS_DELIVERED, STATUS_FAILED],
    STATUS_FAILED    => [STATUS_OUT, STATUS_RETURNED],
];

// Admin may (re)assign a rider only before the parcel has been picked up
const ASSIGNABLE_STATUSES = [STATUS_REGISTERED, STATUS_ASSIGNED];

// No further changes once a parcel reaches one of these
const FINISHED_STATUSES = [STATUS_DELIVERED, STATUS_RETURNED];

const NOTE_MAX_LENGTH  = 255;
const PROOF_MAX_BYTES  = 5 * 1024 * 1024;   // 5 MB
const PROOF_MAX_PIXELS = 4096;              // per side; keeps GD memory use bounded
const PROOF_DIR        = __DIR__ . '/../storage/proofs';
const PROOF_KEY_REGEX  = '/^[0-9a-f]{32}\.(jpg|png)$/';

// One-line explanation shown next to each status choice on the rider's form
const STATUS_DESCRIPTIONS = [
    STATUS_PICKED_UP => 'You have collected the parcel.',
    STATUS_OUT       => 'You are on the way to the recipient.',
    STATUS_DELIVERED => 'Handed to the recipient. A photo is required.',
    STATUS_FAILED    => 'Could not deliver. Please give a reason.',
    STATUS_RETURNED  => 'The parcel has been taken back to the seller.',
];

function allowedNextStatuses($current) {
    return RIDER_TRANSITIONS[$current] ?? [];
}

// Returns active riders for the assignment dropdown
function getActiveRiders(PDO $db) {
    $stmt = $db->query(
        "SELECT user_id, email FROM users
         WHERE role = 'rider' AND is_active = 1
         ORDER BY email"
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Admin assigns (or reassigns) a rider to a parcel that has not been picked up yet.
 * Returns null on success, or a message safe to show the user.
 */
function assignRider(PDO $db, $parcelId, $riderId, $adminId) {
    $stmt = $db->prepare(
        "SELECT user_id FROM users WHERE user_id = ? AND role = 'rider' AND is_active = 1"
    );
    $stmt->execute([$riderId]);
    if (!$stmt->fetchColumn()) {
        return 'Please choose an active rider.';
    }

    $db->beginTransaction();
    try {
        // Lock the row so two admins can't assign the same parcel at once
        $stmt = $db->prepare(
            'SELECT current_status, assigned_rider_id FROM parcels WHERE parcel_id = ? FOR UPDATE'
        );
        $stmt->execute([$parcelId]);
        $parcel = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$parcel) {
            $db->rollBack();
            return 'Parcel not found.';
        }
        if (!in_array($parcel['current_status'], ASSIGNABLE_STATUSES, true)) {
            $db->rollBack();
            return 'This parcel has already been picked up and can no longer be reassigned.';
        }
        if ((int) $parcel['assigned_rider_id'] === (int) $riderId) {
            $db->rollBack();
            return 'This parcel is already assigned to that rider.';
        }

        $stmt = $db->prepare(
            'UPDATE parcels SET assigned_rider_id = ?, current_status = ? WHERE parcel_id = ?'
        );
        $stmt->execute([$riderId, STATUS_ASSIGNED, $parcelId]);

        $note = $parcel['assigned_rider_id'] === null
            ? 'Assigned to rider #' . (int) $riderId
            : 'Reassigned from rider #' . (int) $parcel['assigned_rider_id'] . ' to rider #' . (int) $riderId;

        $stmt = $db->prepare(
            'INSERT INTO status_history (parcel_id, changed_by, status, note) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$parcelId, $adminId, STATUS_ASSIGNED, $note]);

        $db->commit();
        return null;
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $ex;
    }
}

/**
 * Rider moves one of their own parcels to the next status.
 * The photo (if any) must already be stored; it is deleted again if the update fails.
 * Returns null on success, or a message safe to show the user.
 */
function riderUpdateStatus(PDO $db, $parcelId, $riderId, $newStatus, $note, $photoKey) {
    $db->beginTransaction();
    try {
        // Re-check ownership and current status under a lock, since the page may be stale
        $stmt = $db->prepare(
            'SELECT current_status FROM parcels
             WHERE parcel_id = ? AND assigned_rider_id = ? FOR UPDATE'
        );
        $stmt->execute([$parcelId, $riderId]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            $db->rollBack();
            deleteProofPhoto($photoKey);
            return 'Parcel not found.';
        }
        if (!in_array($newStatus, allowedNextStatuses($current), true)) {
            $db->rollBack();
            deleteProofPhoto($photoKey);
            return 'That status change is not allowed. The parcel may already have been updated; please reload the page.';
        }

        $stmt = $db->prepare('UPDATE parcels SET current_status = ? WHERE parcel_id = ?');
        $stmt->execute([$newStatus, $parcelId]);

        $stmt = $db->prepare(
            'INSERT INTO status_history (parcel_id, changed_by, status, proof_photo_key, note)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$parcelId, $riderId, $newStatus, $photoKey, $note]);

        $db->commit();
        return null;
    } catch (Throwable $ex) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        deleteProofPhoto($photoKey);
        throw $ex;
    }
}

/**
 * Validates an uploaded proof photo and saves it outside the web root.
 * Returns the storage key. Throws RuntimeException with a message safe to show the user.
 */
function storeProofPhoto(array $file) {
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('A proof-of-delivery photo is required.');
    }
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE
        || ($file['size'] ?? 0) > PROOF_MAX_BYTES) {
        throw new RuntimeException('Photo is too large. Maximum size is 5 MB.');
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        error_log('Proof photo upload failed, error code ' . $error);
        throw new RuntimeException('Photo upload failed. Please try again.');
    }

    $tmp = $file['tmp_name'];

    // Check the real file contents, never the browser-supplied name or type
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Photo must be a JPEG or PNG image.');
    }

    $size = @getimagesize($tmp);
    if (!$size || $size[0] < 1 || $size[1] < 1) {
        throw new RuntimeException('That file is not a valid image.');
    }
    if ($size[0] > PROOF_MAX_PIXELS || $size[1] > PROOF_MAX_PIXELS) {
        throw new RuntimeException('Photo dimensions are too large (max 4096 x 4096 pixels).');
    }

    if (!is_dir(PROOF_DIR) && !mkdir(PROOF_DIR, 0750, true)) {
        error_log('Cannot create proof photo directory ' . PROOF_DIR);
        throw new RuntimeException('Something went wrong. Please try again later.');
    }

    // Random name: unguessable and never based on user input
    $key = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $dest = PROOF_DIR . '/' . $key;

    if (extension_loaded('gd')) {
        // Re-encoding drops EXIF metadata (e.g. GPS location) and anything hidden in the file
        $img = $mime === 'image/jpeg' ? @imagecreatefromjpeg($tmp) : @imagecreatefrompng($tmp);
        if (!$img) {
            throw new RuntimeException('That file is not a valid image.');
        }
        $saved = $mime === 'image/jpeg' ? imagejpeg($img, $dest, 85) : imagepng($img, $dest);
        imagedestroy($img);
    } else {
        error_log('GD extension not loaded: proof photo stored without re-encoding (EXIF kept).');
        $saved = move_uploaded_file($tmp, $dest);
    }

    if (!$saved) {
        error_log('Could not save proof photo to ' . $dest);
        throw new RuntimeException('Something went wrong. Please try again later.');
    }

    return $key;
}

function deleteProofPhoto($key) {
    if ($key !== null && preg_match(PROOF_KEY_REGEX, $key)) {
        @unlink(PROOF_DIR . '/' . $key);
    }
}
