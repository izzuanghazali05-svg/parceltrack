<div class="page-header"><div><h1>Welcome, <?= escape_html($user['display_name']) ?></h1><p class="subtitle">Your ParcelTrack Lite account</p></div></div>
<section class="card"><div class="card-body">
  <p class="muted">You are signed in as a <?= escape_html($user['role']) ?>.</p>
  <?php if ($user['role'] === 'Seller'): ?><p><a class="btn btn-primary" href="/my_parcels.php">My parcels</a> <a class="btn btn-ghost" href="/register_parcel.php">Register a parcel</a></p><?php endif; ?>
  <?php if ($user['role'] === 'Rider'): ?><p><a class="btn btn-primary" href="/rider_parcels.php">My deliveries</a></p><?php endif; ?>
  <a class="btn btn-primary" href="/change-password.php">Change password</a>
</div></section>
