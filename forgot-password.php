<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();

$error = '';
$link = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!csrf_ok()) {
        $error = 'The form expired. Refresh the page and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter the email on your account.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            $error = 'No account uses that email.';
        } else {
            $token = bin2hex(random_bytes(24));
            db()->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([(int) $user['id']]);
            db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                ->execute([(int) $user['id'], hash('sha256', $token)]);
            $link = 'reset.php?token=' . urlencode($token);
        }
    }
}

auth_head('SOCIAL — Reset password', 'Reset a SOCIAL password.');
?>
<body class="auth-body" data-page="forgot">
  <main class="auth-shell">
    <section class="showcase">
      <div class="showcase-frame">
        <div class="showcase-brand"><img src="assets/icons/logo.svg" alt=""><span>SOCIAL</span></div>
        <div class="collage">
          <img src="assets/images/post-14.jpg" alt="A foggy forest">
          <img src="assets/images/post-19.jpg" alt="City lights">
          <img src="assets/images/post-02.jpg" alt="Mountains">
        </div>
        <div>
          <h1>Choose a new password.</h1>
          <p class="lede">This server does not send mail, so the reset link is shown here.</p>
        </div>
      </div>
    </section>
    <section class="auth-card">
      <a class="auth-logo" href="index.php"><img src="assets/icons/logo.svg" alt=""> SOCIAL</a>
      <form class="auth-form" id="forgotForm" method="post"<?= $link !== '' ? ' hidden' : '' ?> novalidate>
        <?= csrf_field() ?>
        <h2>Reset password</h2>
        <p class="sub">Enter the email on the account.</p>
        <div class="form-row">
          <label for="forgotEmail">Email</label>
          <input class="form-control" id="forgotEmail" name="email" type="email" autocomplete="email" value="<?= e($email) ?>" required>
          <p class="field-error" id="forgotError"<?= $error === '' ? ' hidden' : '' ?>><?= e($error) ?></p>
        </div>
        <button class="button button-primary button-block" type="submit">Send reset link</button>
      </form>
      <div class="auth-success" id="forgotSuccess"<?= $link === '' ? ' hidden' : '' ?>>
        <i class="bi bi-envelope"></i>
        <h2>Reset link</h2>
        <p class="sub">Use this link within the hour to choose a new password for <strong id="forgotAddress"><?= e($email) ?></strong>.</p>
        <?php if ($link !== ''): ?><a class="button button-primary" href="<?= e($link) ?>">Choose a new password</a><?php endif; ?>
      </div>
      <p class="auth-switch"><a href="login.php">Back to log in</a></p>
    </section>
  </main>
<?php auth_scripts(); ?>
