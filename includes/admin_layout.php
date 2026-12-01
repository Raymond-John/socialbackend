<?php

function admin_start(string $page, string $title, string $lede): void
{
    $me = current_user();
    $nav = [
        'overview' => ['index.php', 'bi-grid', 'Overview'],
        'content' => ['content.php', 'bi-images', 'Content'],
        'people' => ['people.php', 'bi-people', 'People'],
        'reports' => ['reports.php', 'bi-flag', 'Reports'],
        'settings' => ['settings.php', 'bi-sliders', 'Controls'],
    ];
    $notice = flash();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SOCIAL — <?= e($title) ?></title>
  <link rel="icon" href="../assets/icons/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body" data-page="<?= e($page) ?>">
  <div class="admin-shell">
    <aside class="admin-side">
      <a class="admin-brand" href="../index.php"><img src="../assets/icons/logo.svg" alt=""><span><strong>STUDIO</strong><small>Management</small></span></a>
      <nav class="admin-nav" aria-label="Studio">
        <?php foreach ($nav as $key => $item): ?>
          <a class="<?= $key === $page ? 'is-active' : '' ?>" href="<?= e($item[0]) ?>"><i class="bi <?= e($item[1]) ?>"></i> <?= e($item[2]) ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="side-foot">
        <div class="operator"><span class="operator-mark"><?= e(strtoupper(substr($me['full_name'] ?? 'A', 0, 1))) ?></span><span><strong><?= e($me['full_name'] ?? 'Studio') ?></strong><small><?= e($me['username'] ?? 'admin') ?></small></span></div>
        <a class="signout" href="../logout.php"><i class="bi bi-box-arrow-right"></i> Sign out</a>
      </div>
    </aside>
    <main class="admin-main" id="main">
      <header class="admin-top">
        <div>
          <p class="eyebrow">SOCIAL</p>
          <h1><?= e($title) ?></h1>
          <p class="page-lede"><?= e($lede) ?></p>
        </div>
        <a class="button button-muted" href="../index.php">View site</a>
      </header>
      <?php if ($notice !== ''): ?><p class="demo-note"><?= e($notice) ?></p><?php endif; ?>
    <?php
}

function admin_end(): void
{
    echo '</main></div></body></html>';
}

function admin_back(): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    if (strpos($ref, '/admin/') === false) {
        $ref = 'index.php';
    }
    redirect($ref);
}
