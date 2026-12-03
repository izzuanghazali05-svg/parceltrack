<div class="page-header"><div><h1>Seller registration</h1><p class="subtitle">Create an account to use ParcelTrack Lite.</p></div></div>
<section class="card"><div class="card-body">
  <?php if ($created): ?><div class="alert alert-success" role="status">Your account was created. <a href="/login.php">Sign in</a>.</div><?php endif; ?>
  <?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= escape_html($error) ?></div><?php endif; ?>
  <?php if (!$created): ?><form method="post" action="/register.php" autocomplete="on">
    <?= csrf_field() ?>
    <div class="field"><label class="label" for="display_name">Display name</label><input class="input" id="display_name" name="display_name" maxlength="120" autocomplete="name" required></div>
    <div class="field"><label class="label" for="username">Username</label><input class="input" id="username" name="username" maxlength="190" autocomplete="username" required></div>
    <div class="field"><label class="label" for="password">Password</label><input class="input" id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required><p class="hint">At least 10 characters. Values over 72 bytes are rejected to avoid bcrypt truncation.</p></div>
    <div class="field"><label class="label" for="confirm_password">Confirm password</label><input class="input" id="confirm_password" name="confirm_password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required></div>
    <div class="actions"><button class="btn btn-primary" type="submit">Create seller account</button><a class="btn btn-ghost" href="/login.php">Back to sign in</a></div>
  </form><?php endif; ?>
</div></section>
