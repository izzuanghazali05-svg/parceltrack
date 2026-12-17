<div class="page-header"><div><h1>Sign in</h1><p class="subtitle">Access your ParcelTrack Lite account.</p></div></div>
<section class="card"><div class="card-body">
  <?php if (($lockSeconds ?? 0) > 0): ?>
    <div class="alert alert-error" role="alert">Too many failed sign-in attempts. Please try again in <strong data-countdown="<?= (int) $lockSeconds ?>"><?= (int) floor($lockSeconds / 60) ?>:<?= str_pad((string) ($lockSeconds % 60), 2, '0', STR_PAD_LEFT) ?></strong>.</div>
  <?php elseif ($error !== ''): ?><div class="alert alert-error" role="alert"><?= escape_html($error) ?></div><?php endif; ?>
  <form method="post" action="/login.php" autocomplete="on">
    <?= csrf_field() ?>
    <div class="field"><label class="label" for="username">Username</label><input class="input" id="username" name="username" maxlength="190" autocomplete="username" required></div>
    <div class="field"><label class="label" for="password">Password</label><input class="input" id="password" name="password" type="password" autocomplete="current-password" required></div>
    <div class="actions"><button class="btn btn-primary" type="submit">Sign in</button><a class="btn btn-ghost" href="/register.php">Create seller account</a></div>
  </form>
</div></section>
