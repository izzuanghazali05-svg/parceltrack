<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= escape_html($title) ?> · ParcelTrack Lite</title>
  <link rel="stylesheet" href="/assets/css/app.css">
  <script src="/assets/js/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="topbar"><div class="topbar-inner">
  <a class="brand" href="/login.php"><span>ParcelTrack</span></a>
  <?php if (current_user()): $navUser = current_user(); ?>
    <nav class="tabs" aria-label="Main menu">
      <?php if ($navUser['role'] === 'Seller'): ?><a class="tab" href="/my_parcels.php">My Parcels</a><a class="tab" href="/register_parcel.php">Register Parcel</a><?php endif; ?>
      <?php if ($navUser['role'] === 'Rider'): ?><a class="tab" href="/rider_parcels.php">My Deliveries</a><?php endif; ?>
      <?php if ($navUser['role'] === 'Admin'): ?><a class="tab" href="/admin/dashboard.php">User Management</a><a class="tab" href="/admin_assign.php">Assign Riders</a><?php endif; ?>
    </nav>
    <div class="user-menu"><span class="user-chip"><span class="avatar"><?= escape_html(mb_substr($navUser['display_name'], 0, 1)) ?></span><span class="truncate hide-sm"><?= escape_html($navUser['display_name']) ?></span><span class="badge badge-role"><?= escape_html($navUser['role']) ?></span></span>
      <a class="btn btn-sm btn-ghost" href="/change-password.php">Password</a>
      <form method="post" action="/logout.php" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Sign out</button></form>
    </div>
  <?php endif; ?>
</div></header>
<main id="main" class="container container-narrow">
  <?php require __DIR__ . '/' . $contentView; ?>
</main>
</body>
</html>
