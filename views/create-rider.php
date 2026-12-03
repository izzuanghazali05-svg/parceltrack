<div class="page-header"><div><h1>Create rider account</h1><p class="subtitle">This page is available to Admin accounts only.</p></div></div>
<section class="card"><div class="card-body">
  <?php if ($created): ?><div class="alert alert-success" role="status">Rider account created.</div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= escape_html($error) ?></div><?php endif; ?>
  <?php if (!$created): ?><form method="post" action="/admin/create-rider.php" autocomplete="off">
    <?= csrf_field() ?>
    <div class="field"><label class="label" for="display_name">Rider display name</label><input class="input" id="display_name" name="display_name" maxlength="120" required></div>
    <div class="field"><label class="label" for="username">Username</label><input class="input" id="username" name="username" maxlength="190" required></div>
    <div class="field"><label class="label" for="password">Initial password</label><input class="input" id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required><p class="hint">At least 10 characters; values over 72 bytes are rejected. Share it with the rider through a secure channel.</p></div>
    <div class="field"><label class="label" for="confirm_password">Confirm initial password</label><input class="input" id="confirm_password" name="confirm_password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required></div>
    <div class="actions"><button class="btn btn-primary" type="submit">Create rider</button><a class="btn btn-ghost" href="/admin/dashboard.php">Back to dashboard</a></div>
  </form><?php endif; ?>
</div></section>
