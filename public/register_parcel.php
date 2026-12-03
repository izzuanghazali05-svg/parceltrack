<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/auth_temp.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';

$sellerId = requireSeller();

$errors = [];
$success = '';
$name = $phone = $address = $weight = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CSRF check
    require_valid_csrf();

    // 2. Read and trim input
    $name    = trim($_POST['recipient_name'] ?? '');
    $phone   = trim($_POST['recipient_phone'] ?? '');
    $address = trim($_POST['recipient_address'] ?? '');
    $weight  = trim($_POST['weight'] ?? '');

    // 3. Server-side validation
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        $errors[] = 'Recipient name must be 2 to 100 characters.';
    }
    if (!preg_match('/^\+?[0-9]{9,15}$/', $phone)) {
        $errors[] = 'Phone must be 9 to 15 digits, with an optional + at the start.';
    }
    if (mb_strlen($address) < 5 || mb_strlen($address) > 255) {
        $errors[] = 'Address must be 5 to 255 characters.';
    }
    if (!is_numeric($weight) || $weight < 0.01 || $weight > 50) {
        $errors[] = 'Weight must be a number between 0.01 and 50 kg.';
    }

    // 4. Save if valid
    if (!$errors) {
        $db = getDB();
        $saved = false;

        for ($try = 0; $try < 5 && !$saved; $try++) {
            $tracking = generateTrackingNumber();
            try {
                $db->beginTransaction();

                $stmt = $db->prepare(
                    'INSERT INTO parcels
                     (tracking_number, seller_id, recipient_name, recipient_phone, recipient_address, weight)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$tracking, $sellerId, $name, $phone, $address, $weight]);
                $parcelId = $db->lastInsertId();

                $stmt = $db->prepare(
                    'INSERT INTO status_history (parcel_id, changed_by, status) VALUES (?, ?, ?)'
                );
                $stmt->execute([$parcelId, $sellerId, 'Registered']);

                $db->commit();
                $saved = true;
            } catch (PDOException $ex) {
                $db->rollBack();
                // 1062 = duplicate tracking number, so loop and try a new one
                if (($ex->errorInfo[1] ?? 0) != 1062) {
                    error_log('Parcel insert failed: ' . $ex->getMessage());
                    $errors[] = 'Something went wrong. Please try again later.';
                    break;
                }
            }
        }

        if ($saved) {
            $success = 'Parcel registered. Tracking number: ' . $tracking;
            $name = $phone = $address = $weight = '';
        } elseif (!$errors) {
            $errors[] = 'Something went wrong. Please try again later.';
        }
    }
}
?>
<?php
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/layout.php';
$user = requireRole(getDB(), 'seller');
renderHeader('Register parcel', $user, 'register_parcel.php', ['narrow' => true]);
renderAlerts($errors, $success);
?>
<div class="page-header"><div><h1>Register a parcel</h1><p class="subtitle">Enter the recipient and parcel details.</p></div></div>
<section class="card"><div class="card-body">
<form method="post" action="register_parcel.php">
  <?= csrf_field() ?>
  <div class="field"><label class="label" for="recipient_name">Recipient name</label><input class="input" id="recipient_name" name="recipient_name" maxlength="100" value="<?= e($name) ?>" required></div>
  <div class="field"><label class="label" for="recipient_phone">Recipient phone</label><input class="input" id="recipient_phone" name="recipient_phone" type="tel" maxlength="16" value="<?= e($phone) ?>" required><p class="hint">Use 9 to 15 digits, optionally starting with +.</p></div>
  <div class="field"><label class="label" for="recipient_address">Recipient address</label><textarea class="textarea" id="recipient_address" name="recipient_address" maxlength="255" rows="3" required><?= e($address) ?></textarea></div>
  <div class="field"><label class="label" for="weight">Weight (kg)</label><input class="input" id="weight" name="weight" type="number" min="0.01" max="50" step="0.01" value="<?= e($weight) ?>" required></div>
  <div class="actions"><button class="btn btn-primary" type="submit" data-loading-text="Saving…"><?= icon('plus') ?> Register parcel</button><a class="btn btn-ghost" href="my_parcels.php">Cancel</a></div>
</form></div></section>
<?php renderFooter(); ?>
