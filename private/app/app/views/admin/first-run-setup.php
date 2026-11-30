<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow,noarchive">
  <title><?= e($title) ?> | Sentra Admin</title>
  <link rel="icon" href="<?= asset('images/favicon.png') ?>" type="image/png">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="login-body">
  <main class="login-card">
    <a class="admin-brand" href="/"><img src="<?= asset('images/sentra-logo.png') ?>" width="60" height="52" alt="Sentra"><span>Sentra <strong>LASIK Admin</strong></span></a>
    <h1>Set up the owner account</h1>
    <p>This one-time form works only before the first administrator is created. Use it over HTTPS.</p>
    <?php if ($error !== ''): ?><div class="admin-flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="/admin/first-run">
      <?= Csrf::field() ?>
      <label for="setup_key">Private setup key</label>
      <input id="setup_key" name="setup_key" type="password" required minlength="40" maxlength="255" autocomplete="off">
      <label for="username">Admin username</label>
      <input id="username" name="username" required minlength="3" maxlength="80" pattern="[A-Za-z0-9_.-]+" autocomplete="username">
      <label for="email">Admin email</label>
      <input id="email" name="email" type="email" required maxlength="190" autocomplete="email">
      <label for="password">Create password</label>
      <input id="password" name="password" type="password" required minlength="12" maxlength="1024" autocomplete="new-password">
      <label for="password_confirmation">Confirm password</label>
      <input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" maxlength="1024" autocomplete="new-password">
      <button class="admin-button" type="submit">Create owner account</button>
    </form>
    <p class="login-note">After success, remove the setup key from the private config file. There is no preset username or password in the ZIP.</p>
    <a href="/">← Return to website</a>
  </main>
</body>
</html>
