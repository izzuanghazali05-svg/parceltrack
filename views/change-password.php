<div class="page-header"><div><h1>Change password</h1><p class="subtitle">Signed in as <?= escape_html($user['display_name']) ?> (<?= escape_html($user['role']) ?>).</p></div></div>
<section class="card"><div class="card-body">
  <?php if ($success): ?><div class="alert alert-success" role="status">Password changed. Other active sessions have been signed out.</div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= escape_html($error) ?></div><?php endif; ?>
  <form method="post" action="/change-password.php" autocomplete="off">
    <?= csrf_field() ?>
    <div class="field"><label class="label" for="current_password">Current password</label><input class="input" id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
    <div class="field"><label class="label" for="new_password">New password</label><input class="input" id="new_password" name="new_password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required></div>
    <div class="field"><label class="label" for="confirm_password">Confirm new password</label><input class="input" id="confirm_password" name="confirm_password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required></div>
    <button class="btn btn-primary" type="submit">Update password</button>
  </form>
</div></section>
