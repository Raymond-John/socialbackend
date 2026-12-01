<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_installed();
require_admin();

$accounts = (int) db()->query('SELECT COUNT(*) FROM users WHERE is_admin = 0')->fetchColumn();
$live = (int) db()->query('SELECT COUNT(*) FROM posts WHERE hidden = 0')->fetchColumn();
$open = (int) db()->query("SELECT COUNT(*) FROM reports WHERE status = 'open'")->fetchColumn();
$likes = (int) db()->query('SELECT COUNT(*) FROM likes')->fetchColumn();
$settings = site_settings();
$audit = db()->query('SELECT action, created_at FROM audit_log ORDER BY id DESC LIMIT 8')->fetchAll();

admin_start('overview', 'Overview', 'What is stored in the database right now.');
?>
      <div class="stat-grid">
        <article class="stat-card"><span>Accounts</span><strong><?= $accounts ?></strong><em>Members in the directory</em></article>
        <article class="stat-card"><span>Live posts</span><strong><?= $live ?></strong><em>Not hidden by the studio</em></article>
        <article class="stat-card"><span>Open reports</span><strong><?= $open ?></strong><em>Waiting for a decision</em></article>
        <article class="stat-card"><span>Likes</span><strong><?= $likes ?></strong><em>Saved in MySQL</em></article>
      </div>
      <div class="admin-grid">
        <article class="admin-card">
          <h2>Recent studio activity</h2>
          <ul class="audit">
            <?php if (!$audit): ?><li><span>No studio actions yet.</span></li><?php endif; ?>
            <?php foreach ($audit as $item): ?>
              <li><span><?= e($item['action']) ?></span><time><?= e(time_ago($item['created_at'])) ?></time></li>
            <?php endforeach; ?>
          </ul>
        </article>
        <article class="admin-card">
          <h2>Site status</h2>
          <ul class="status-list">
            <li><span>Site</span><span class="pill <?= (int) $settings['maintenance'] === 1 ? 'is-warn' : 'is-on' ?>"><?= (int) $settings['maintenance'] === 1 ? 'Paused' : 'Live' ?></span></li>
            <li><span>New accounts</span><span class="pill <?= (int) $settings['signups'] === 1 ? 'is-on' : '' ?>"><?= (int) $settings['signups'] === 1 ? 'Open' : 'Closed' ?></span></li>
            <li><span>Announcement</span><span class="pill <?= $settings['announcement'] !== '' ? 'is-on' : '' ?>"><?= $settings['announcement'] !== '' ? 'Showing' : 'Off' ?></span></li>
          </ul>
          <div class="quick-row">
            <a class="button button-muted" href="content.php">Content</a>
            <a class="button button-muted" href="people.php">People</a>
            <a class="button button-muted" href="reports.php">Reports</a>
          </div>
        </article>
      </div>
<?php admin_end(); ?>
