<?php
// TEMPORARY: pick a user to log in as, for testing M3 before M1's login exists.
// Only works when config 'dev_login' is true AND the request comes from this computer.
// Delete this file once M1's login is merged.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';

$config = require __DIR__ . '/../config/config.php';
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);

if (empty($config['dev_login']) || !$isLocal) {
    http_response_code(404);
    exit('Not found.');
}

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    if (isset($_POST['logout'])) {
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $stmt = $db->prepare('SELECT user_id, role FROM users WHERE user_id = ? AND is_active = 1');
        $stmt->execute([$userId ?: 0]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['role'] = $user['role'];
            $home = [
                'admin'  => 'admin_assign.php',
                'rider'  => 'rider_parcels.php',
                'seller' => 'my_parcels.php',
            ];
            header('Location: ' . ($home[$user['role']] ?? 'dev_login.php'));
            exit;
        }
    }
    header('Location: dev_login.php');
    exit;
}

$users = $db->query(
    'SELECT user_id, email, role FROM users WHERE is_active = 1 ORDER BY role, email'
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dev Login</title>
</head>
<body>
    <h1>Dev Login (testing only)</h1>
    <p>Logged in as: <?= isset($_SESSION['user_id'])
        ? 'user #' . (int) $_SESSION['user_id'] . ' (' . e($_SESSION['role'] ?? '?') . ')'
        : 'nobody' ?></p>

    <form method="post" action="dev_login.php">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <select name="user_id" required>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int) $u['user_id'] ?>"><?= e($u['role'] . ' - ' . $u['email']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Log in as</button>
    </form>

    <form method="post" action="dev_login.php">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <button type="submit" name="logout" value="1">Log out</button>
    </form>
</body>
</html>
