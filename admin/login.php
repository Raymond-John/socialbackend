<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_installed();

if (current_user() && (int) current_user()['is_admin'] === 1) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    if (!csrf_ok()) {
        $error = 'The form expired. Refresh and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Enter the studio username and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? AND is_admin = 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'That studio sign-in does not match.';
        } else {
            login_user($user, false);
            redirect('index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SOCIAL — Studio sign in</title>
  <link rel="icon" href="../assets/icons/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/auth.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="auth-body admin-body">
  <main class="gate">
    <section class="gate-copy">
      <a class="admin-brand" href="../index.php"><img src="../assets/icons/logo.svg" alt=""><span><strong>STUDIO</strong><small>Management</small></span></a>
      <h1>Run the site from one desk.</h1>
      <p>Content, accounts, reports, and site controls are stored in MySQL.</p>
    </section>
    <section class="gate-card">
      <h2>Sign in</h2>
      <p class="sub">Studio operator only.</p>
      <form class="auth-form" method="post">
        <?= csrf_field() ?>
        <div class="form-row">
          <label for="adminUser">Username</label>
          <input class="form-control" id="adminUser" name="username" autocomplete="username" required>
        </div>
        <div class="form-row">
          <label for="adminPass">Password</label>
          <input class="form-control" id="adminPass" name="password" type="password" autocomplete="current-password" required>
          <?php if ($error !== ''): ?><p class="field-error"><?= e($error) ?></p><?php endif; ?>
        </div>
        <button class="button button-primary button-block" type="submit">Enter studio</button>
        <p class="demo-note">Studio account: admin / studio.</p>
      </form>
      <p class="auth-switch"><a href="../login.php">Member log in</a></p>
    </section>
  </main>
</body>
</html>
