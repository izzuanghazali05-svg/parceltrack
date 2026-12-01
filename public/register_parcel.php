<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/auth_temp.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';

$sellerId = requireSeller();

// CSRF token: one random value per session, checked on every submit
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$errors = [];
$success = '';
$name = $phone = $address = $weight = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CSRF check
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid request.');
    }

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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register Parcel</title>
</head>
<body>
    <h1>Register a Parcel</h1>

    <?php foreach ($errors as $err): ?>
        <p style="color:red;"><?= e($err) ?></p>
    <?php endforeach; ?>

    <?php if ($success): ?>
        <p style="color:green;"><?= e($success) ?></p>
    <?php endif; ?>

    <form method="post" action="register_parcel.php">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

        <p>Recipient name:<br>
        <input type="text" name="recipient_name" maxlength="100" value="<?= e($name) ?>" required></p>

        <p>Recipient phone:<br>
        <input type="text" name="recipient_phone" maxlength="16" value="<?= e($phone) ?>" required></p>

        <p>Recipient address:<br>
        <textarea name="recipient_address" maxlength="255" required><?= e($address) ?></textarea></p>

        <p>Weight (kg):<br>
        <input type="text" name="weight" value="<?= e($weight) ?>" required></p>

        <button type="submit">Register parcel</button>
    </form>
</body>
</html>
