<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();
require_login();

$id = (int) ($_GET['id'] ?? 0);
$rows = fetch_posts('p.id = :post_id AND p.hidden = 0 AND p.archived = 0', ['post_id' => $id]);
$post = $rows[0] ?? null;

layout_start([
    'title' => $post ? 'SOCIAL — Post' : 'SOCIAL — Missing post',
    'description' => 'A post on SOCIAL.',
    'page' => 'home',
]);
?>
      <main id="main" class="page">
        <?php if ($post): ?>
          <?php render_post($post); ?>
        <?php else: ?>
          <p class="empty-state">That post is not available.</p>
        <?php endif; ?>
      </main>
<?php layout_end(['assets/js/app.js', 'assets/js/feed.js']); ?>
