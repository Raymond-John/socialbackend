<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();

$token = $_POST['token'] ?? $_GET['token'] ?? '';
$error = '';
$valid = false;
$row = null;
if ($token !== '') {
    $stmt = db()->prepare('SELECT r.*, u.email FROM password_resets r JOIN users u ON u.id = r.user_id WHERE r.token_hash = ? AND r.used = 0 AND r.expires_at > NOW()');
    $stmt->execute([hash('sha256', $token)]);
    $row = $stmt->fetch();
    $valid = (bool) $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    $next = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    if (!csrf_ok()) {
        $error = 'The form expired. Refresh the page and try again.';
    } elseif (strlen($next) < 8) {
        $error = 'Use at least 8 characters.';
    } elseif ($next !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($next, PASSWORD_DEFAULT), (int) $row['user_id']]);
        db()->prepare('UPDATE password_resets SET used = 1 WHERE id = ?')->execute([(int) $row['id']]);
        db()->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([(int) $row['user_id']]);
        redirect('login.php?reset=1');
    }
}

auth_head('SOCIAL — New password', 'Choose a new SOCIAL password.');
?>
<body class="auth-body" data-page="reset">
  <main class="auth-shell">
    <section class="auth-card">
      <a class="auth-logo" href="index.php"><img src="assets/icons/logo.svg" alt=""> SOCIAL</a>
      <?php if (!$valid): ?>
        <h2>Link expired</h2>
        <p class="sub">Ask for a new reset link.</p>
        <p class="auth-switch"><a href="forgot-password.php">Reset password</a></p>
      <?php else: ?>
        <h2>New password</h2>
        <p class="sub">For <?= e($row['email']) ?>.</p>
        <form class="auth-form" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="form-row">
            <label for="newPassword">New password</label>
            <input class="form-control" id="newPassword" name="password" type="password" autocomplete="new-password" required>
          </div>
          <div class="form-row">
            <label for="confirmPassword">Confirm password</label>
            <input class="form-control" id="confirmPassword" name="confirm" type="password" autocomplete="new-password" required>
          </div>
          <?php if ($error !== ''): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
          <button class="button button-primary button-block" type="submit">Update password</button>
        </form>
      <?php endif; ?>
    </section>
  </main>
<?php auth_scripts(); ?>
