<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/seed.php';

$force = PHP_SAPI === 'cli' && in_array('--force', $argv ?? [], true);
$messages = [];
$ok = false;

try {
    $server = new PDO(
        'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    if ($force) {
        $server->exec('DROP DATABASE IF EXISTS `' . DB_NAME . '`');
        $messages[] = 'Dropped the existing database.';
    }

    $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $db = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $exists = false;
    try {
        $db->query('SELECT 1 FROM users LIMIT 1');
        $exists = true;
    } catch (Throwable $e) {
        $exists = false;
    }

    if ($exists && !$force) {
        $messages[] = 'SOCIAL is already installed.';
        $ok = true;
    } else {
        $schema = file_get_contents(__DIR__ . '/includes/schema.sql');
        $parts = preg_split('/;\s*\n/', $schema);
        foreach ($parts as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                $db->exec($statement);
            }
        }
        seed_database($db);
        if (!is_dir(__DIR__ . '/uploads')) {
            mkdir(__DIR__ . '/uploads', 0775, true);
        }
        $messages[] = 'Database created. Create the first account to begin.';
        $ok = true;
    }
} catch (Throwable $e) {
    $messages[] = 'Install failed: ' . $e->getMessage();
}

if (PHP_SAPI === 'cli') {
    foreach ($messages as $line) {
        echo $line . PHP_EOL;
    }
    exit($ok ? 0 : 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Install SOCIAL</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body class="auth-body">
  <main class="auth-shell">
    <section class="auth-card">
      <a class="auth-logo" href="login.php"><img src="assets/icons/logo.svg" alt=""> SOCIAL</a>
      <h2><?= $ok ? 'Ready' : 'Could not install' ?></h2>
      <?php foreach ($messages as $line): ?><p><?= htmlspecialchars($line, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>
      <?php if ($ok): ?>
        <p class="auth-switch"><a href="register.php">Create the first account</a></p>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
