<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();
require_login();
$reels = fetch_posts('p.show_reel = 1 AND p.hidden = 0 AND p.archived = 0');

layout_start([
    'title' => 'SOCIAL — Reels',
    'description' => 'Short films from people on SOCIAL.',
    'page' => 'reels',
]);
?>
      <main id="main" class="page">
        <div class="reels-stage" id="reelsStage">
          <?php foreach ($reels as $post) { render_reel($post); } ?>
        </div>
        <div class="reel-pager">
          <button type="button" id="reelPrev" aria-label="Previous reel"><i class="bi bi-chevron-up"></i></button>
          <button type="button" id="reelNext" aria-label="Next reel"><i class="bi bi-chevron-down"></i></button>
        </div>
      </main>
<?php layout_end(['assets/js/app.js']); ?>
