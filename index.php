<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();
$me = require_login();

$feed = fetch_posts('p.show_feed = 1 AND p.hidden = 0 AND p.archived = 0');
$trends = array_slice(fetch_posts("p.trend_title IS NOT NULL AND p.trend_title <> '' AND p.hidden = 0 AND p.archived = 0"), 0, 3);
$suggest = db()->prepare("SELECT * FROM users
    WHERE is_admin = 0 AND suspended = 0 AND id <> :me
      AND id NOT IN (SELECT following_id FROM follows WHERE follower_id = :follow AND status = 'accepted')
      AND id NOT IN (SELECT blocked_id FROM blocks WHERE blocker_id = :block)
      AND id NOT IN (SELECT blocker_id FROM blocks WHERE blocked_id = :blocked)
    ORDER BY follower_base DESC
    LIMIT 5");
$suggest->execute(['me' => (int) $me['id'], 'follow' => (int) $me['id'], 'block' => (int) $me['id'], 'blocked' => (int) $me['id']]);
$people = $suggest->fetchAll();

$storyStmt = db()->prepare('SELECT COUNT(*) FROM stories WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)');
$storyStmt->execute([(int) $me['id']]);
$hasStory = (int) $storyStmt->fetchColumn() > 0;
$stories = stories_payload();

layout_start([
    'title' => 'SOCIAL — Home',
    'description' => 'The SOCIAL home feed.',
    'page' => 'home',
]);
?>
      <main id="main" class="page">
        <section class="stories" aria-label="Stories">
          <div class="story story-self<?= $hasStory ? ' has-story' : '' ?>" id="yourStory">
            <span class="story-ring">
              <img data-me="avatar" src="<?= e($me['avatar']) ?>" alt="">
              <button class="plus" id="addStory" type="button" aria-label="Add to your story"><i class="bi bi-plus"></i></button>
            </span>
            <span class="story-name">Your story</span>
          </div>
          <?php foreach ($stories as $index => $story): ?>
            <button class="story" type="button" data-story="<?= e($story['id']) ?>" data-index="<?= (int) $index ?>">
              <span class="story-ring"><img src="<?= e($story['avatar']) ?>" alt=""></span>
              <span class="story-name"><?= e($story['username']) ?></span>
            </button>
          <?php endforeach; ?>
          <input id="storyFile" type="file" accept="image/*" hidden>
        </section>
        <div id="feed">
          <?php foreach ($feed as $post) { render_post($post); } ?>
          <?php if (!$feed): ?><p class="empty-state">The feed is quiet. Follow someone or create a post.</p><?php endif; ?>
        </div>
      </main>
      <aside class="rightbar">
        <div class="me-card">
          <a href="profile.php"><img class="avatar-lg" data-me="avatar" src="<?= e($me['avatar']) ?>" alt=""></a>
          <div>
            <a class="username" data-me="username" href="profile.php"><?= e($me['username']) ?></a>
            <span class="sub" data-me="name"><?= e($me['full_name']) ?></span>
          </div>
          <a class="text-button" href="logout.php">Switch</a>
        </div>
        <div class="side-head"><span>Suggested for you</span><a href="explore.php">See all</a></div>
        <?php foreach ($people as $person): ?>
          <div class="person-row">
            <a href="profile.php?u=<?= e(urlencode($person['username'])) ?>"><img class="avatar-sm" src="<?= e($person['avatar']) ?>" alt=""></a>
            <div>
              <a class="username" href="profile.php?u=<?= e(urlencode($person['username'])) ?>"><?= e($person['username']) ?></a>
              <span class="sub"><?= e($person['note'] ?: 'Suggested for you') ?></span>
            </div>
            <button class="text-button btn-follow" type="button" data-user="<?= e($person['username']) ?>">Follow</button>
          </div>
        <?php endforeach; ?>
        <?php if ($trends): ?>
          <div class="side-head"><span>Trending</span></div>
          <?php foreach ($trends as $trend): ?>
            <a class="trend-row" href="explore.php?q=<?= e(urlencode($trend['category'] ?: '')) ?>">
              <img src="<?= e($trend['media_type'] === 'video' ? ($trend['poster'] ?: $trend['media']) : $trend['media']) ?>" alt="">
              <span><strong><?= e($trend['trend_title']) ?></strong><span><?= e($trend['username']) ?></span></span>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
        <footer class="fine-print">
          <button type="button" data-about="about">About</button>
          <button type="button" data-about="help">Help</button>
          <button type="button" data-about="privacy">Privacy</button>
          <button type="button" data-about="terms">Terms</button>
          <button type="button" data-about="locations">Locations</button>
          <button type="button" data-about="language">Language</button>
          <div>© <?= date('Y') ?> SOCIAL</div>
        </footer>
      </aside>
      <script type="application/json" id="storiesData"><?= json_encode($stories, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?php
layout_end(['assets/js/app.js', 'assets/js/feed.js', 'assets/js/stories.js']);
