<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();

$settings = site_settings();
$open = (int) $settings['signups'] === 1;
$errors = [];
$old = ['name' => '', 'username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name'] = trim($_POST['name'] ?? '');
    $old['username'] = strtolower(trim($_POST['username'] ?? ''));
    $old['email'] = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    if (!csrf_ok()) {
        $errors['name'] = 'The form expired. Refresh the page and try again.';
    }
    if (!$open) {
        $errors['name'] = 'New accounts are closed right now.';
    }
    if (strlen($old['name']) < 2) {
        $errors['name'] = 'Enter your name.';
    }
    if (!preg_match('/^[a-z0-9._]{3,30}$/', $old['username'])) {
        $errors['username'] = 'Use 3 to 30 letters, numbers, dots, or underscores.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Use at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors['confirm'] = 'Passwords do not match.';
    }
    if (!$errors) {
        $taken = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $taken->execute([$old['username'], $old['email']]);
        if ($taken->fetch()) {
            $errors['username'] = 'That username or email is already in use.';
        } elseif ($old['username'] === 'admin') {
            $errors['username'] = 'That username is reserved.';
        } else {
            db()->prepare('INSERT INTO users (username, full_name, email, password_hash, avatar, bio, website, note, is_admin, created_at) VALUES (?, ?, ?, ?, ?, "", "", "", 0, NOW())')
                ->execute([$old['username'], $old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT), 'assets/images/avatar-default.svg']);
            $id = (int) db()->lastInsertId();
            db()->prepare('INSERT INTO user_prefs (user_id) VALUES (?)')->execute([$id]);
            $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$id]);
            login_user($stmt->fetch(), false);
            redirect('index.php');
        }
    }
}

function field_error(array $errors, string $key): string
{
    if (empty($errors[$key])) {
        return '';
    }
    return '<p class="field-error" id="' . e($key) . 'Error">' . e($errors[$key]) . '</p>';
}

auth_head('SOCIAL — Create account', 'Create a SOCIAL account.');
?>
<body class="auth-body" data-page="register">
  <main class="auth-shell">
    <section class="showcase">
      <div class="showcase-frame">
        <div class="showcase-brand"><img src="assets/icons/logo.svg" alt=""><span>SOCIAL</span></div>
        <div class="collage">
          <img src="assets/images/post-05.jpg" alt="A tailored coat">
          <img src="assets/images/post-08.jpg" alt="A lake">
          <img src="assets/images/post-24.jpg" alt="Flowers">
        </div>
        <div>
          <h1>Start with a name.</h1>
          <p class="lede">Your profile, posts, and messages are saved to your account.</p>
        </div>
      </div>
    </section>
    <section class="auth-card">
      <a class="auth-logo" href="index.php"><img src="assets/icons/logo.svg" alt=""> SOCIAL</a>
      <h2>Create account</h2>
      <p class="sub">A few details, then you are on the feed.</p>
      <form class="auth-form" id="registerForm" method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-row">
          <label for="regName">Full name</label>
          <input class="form-control" id="regName" name="name" autocomplete="name" value="<?= e($old['name']) ?>" required>
          <p class="field-error" id="regNameError"<?= empty($errors['name']) ? ' hidden' : '' ?>><?= e($errors['name'] ?? '') ?></p>
        </div>
        <div class="form-row">
          <label for="regUser">Username</label>
          <input class="form-control" id="regUser" name="username" autocomplete="username" value="<?= e($old['username']) ?>" required>
          <p class="field-error" id="regUserError"<?= empty($errors['username']) ? ' hidden' : '' ?>><?= e($errors['username'] ?? '') ?></p>
        </div>
        <div class="form-row">
          <label for="regEmail">Email</label>
          <input class="form-control" id="regEmail" name="email" type="email" autocomplete="email" value="<?= e($old['email']) ?>" required>
          <p class="field-error" id="regEmailError"<?= empty($errors['email']) ? ' hidden' : '' ?>><?= e($errors['email'] ?? '') ?></p>
        </div>
        <div class="form-row">
          <label for="regPassword">Password</label>
          <div class="pass-wrap">
            <input class="form-control" id="regPassword" name="password" type="password" autocomplete="new-password" required>
            <button class="icon-button js-reveal" type="button" data-target="regPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
          </div>
          <p class="field-error" id="regPasswordError"<?= empty($errors['password']) ? ' hidden' : '' ?>><?= e($errors['password'] ?? '') ?></p>
        </div>
        <div class="form-row">
          <label for="regConfirm">Confirm password</label>
          <input class="form-control" id="regConfirm" name="confirm" type="password" autocomplete="new-password" required>
          <p class="field-error" id="regConfirmError"<?= empty($errors['confirm']) ? ' hidden' : '' ?>><?= e($errors['confirm'] ?? '') ?></p>
        </div>
        <button class="button button-primary button-block" type="submit"<?= $open ? '' : ' disabled' ?>>Create account</button>
        <p class="demo-note" id="signupClosed"<?= $open ? ' hidden' : '' ?>>New accounts are closed. The studio can open them again.</p>
      </form>
      <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
    </section>
  </main>
<?php auth_scripts(); ?>
