<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();

$error = '';
$identity = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!csrf_ok()) {
        $error = 'The form expired. Refresh the page and try again.';
    } elseif ($identity === '' || $password === '') {
        $error = 'Enter your email or username and your password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$identity, $identity]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Those details do not match an account.';
        } elseif ((int) $user['is_admin'] === 1) {
            $error = 'This account signs in through Studio.';
        } elseif ((int) $user['suspended'] === 1) {
            $error = 'This account is paused. The studio can restore it.';
        } else {
            login_user($user, !empty($_POST['remember']));
            redirect(safe_next($_POST['next'] ?? $_GET['next'] ?? 'index.php'));
        }
    }
}

$remembered = $_COOKIE['social_login'] ?? $identity;
$next = safe_next($_GET['next'] ?? 'index.php');
auth_head('SOCIAL — Log in', 'Log in to SOCIAL.');
?>
<body class="auth-body" data-page="login">
  <main class="auth-shell">
    <section class="showcase">
      <div class="showcase-frame">
        <div class="showcase-brand"><img src="assets/icons/logo.svg" alt=""><span>SOCIAL</span></div>
        <div class="collage">
          <img src="assets/images/post-01.jpg" alt="Coast at dusk">
          <img src="assets/images/post-03.jpg" alt="Coffee on a table">
          <img src="assets/images/post-10.jpg" alt="A quiet white room">
        </div>
        <div>
          <h1>Share what you notice.</h1>
          <p class="lede">Photos, short films, and the people you actually want to hear from.</p>
        </div>
      </div>
    </section>
    <section class="auth-card">
      <a class="auth-logo" href="index.php"><img src="assets/icons/logo.svg" alt=""> SOCIAL</a>
      <h2>Log in</h2>
      <p class="sub">Use your username or email.</p>
      <form class="auth-form" id="loginForm" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="form-row">
          <label for="loginUser">Email or username</label>
          <input class="form-control" id="loginUser" name="username" autocomplete="username" value="<?= e($remembered) ?>" required>
          <p class="field-error" id="loginUserError" hidden></p>
        </div>
        <div class="form-row">
          <label for="loginPassword">Password</label>
          <div class="pass-wrap">
            <input class="form-control" id="loginPassword" name="password" type="password" autocomplete="current-password" required>
            <button class="icon-button js-reveal" type="button" data-target="loginPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
          </div>
          <p class="field-error" id="loginPasswordError"<?= $error === '' ? ' hidden' : '' ?>><?= e($error) ?></p>
        </div>
        <div class="auth-row">
          <label class="check"><input id="rememberMe" name="remember" type="checkbox" value="1"> Remember me</label>
          <a href="forgot-password.php">Forgot password</a>
        </div>
        <button class="button button-primary button-block" type="submit">Log in</button>
      </form>
      <p class="auth-switch">New here? <a href="register.php">Create an account</a></p>
      <p class="auth-switch"><a href="admin/login.php">Studio</a></p>
    </section>
  </main>
<?php auth_scripts(); ?>
