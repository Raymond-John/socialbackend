<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();
require_login();

$trends = fetch_posts("p.trend_title IS NOT NULL AND p.trend_title <> '' AND p.hidden = 0 AND p.archived = 0");
$tiles = fetch_posts('p.show_explore = 1 AND p.hidden = 0 AND p.archived = 0 AND (p.trend_title IS NULL OR p.trend_title = "")');
$query = trim($_GET['q'] ?? '');

layout_start([
    'title' => 'SOCIAL — Explore',
    'description' => 'Discover photos and short films on SOCIAL.',
    'page' => 'explore',
]);
?>
      <main id="main" class="page">
        <header class="explore-head">
          <div class="search-field">
            <i class="bi bi-search"></i>
            <input id="exploreSearch" type="search" placeholder="Search" aria-label="Search explore" value="<?= e($query) ?>">
            <div class="suggest-panel" id="exploreSuggest" hidden></div>
          </div>
          <div class="chips" role="tablist" aria-label="Categories">
            <button class="chip is-active" type="button" data-filter="all">All</button>
            <button class="chip" type="button" data-filter="travel">Travel</button>
            <button class="chip" type="button" data-filter="food">Food</button>
            <button class="chip" type="button" data-filter="fashion">Fashion</button>
            <button class="chip" type="button" data-filter="design">Design</button>
            <button class="chip" type="button" data-filter="nature">Nature</button>
            <button class="chip" type="button" data-filter="music">Music</button>
          </div>
        </header>
        <h2 class="section-label">Trending now</h2>
        <section class="trending">
          <?php foreach ($trends as $post) { render_tile($post, true); } ?>
        </section>
        <h2 class="section-label">For you</h2>
        <div class="masonry" id="masonry">
          <?php foreach ($tiles as $post) { render_tile($post, false); } ?>
        </div>
        <p class="empty-state" id="exploreEmpty" hidden>No posts match that search.</p>
      </main>
<?php layout_end(['assets/js/app.js', 'assets/js/explore.js']); ?>
