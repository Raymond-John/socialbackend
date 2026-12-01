<?php

function render_thumb(array $post, string $alt = '', string $class = ''): void
{
    $classAttr = $class !== '' ? ' class="' . e($class) . '"' : '';
    $poster = trim((string) ($post['poster'] ?? ''));
    if (($post['media_type'] ?? '') === 'video' && $poster === '') {
        $src = (string) $post['media'];
        if (strpos($src, '#') === false) {
            $src .= '#t=0.1';
        }
        echo '<video' . $classAttr . ' src="' . e($src) . '" muted playsinline preload="metadata" data-preview="1" tabindex="-1"></video>';
        return;
    }
    $src = ($post['media_type'] ?? '') === 'video' ? $poster : (string) ($post['media'] ?? '');
    echo '<img' . $classAttr . ' src="' . e($src) . '" alt="' . e($alt) . '">';
}

function post_slides(array $post): array
{
    if (!empty($post['slides']) && is_array($post['slides'])) {
        return array_values($post['slides']);
    }
    return [[
        'media' => $post['media'] ?? '',
        'poster' => $post['poster'] ?? '',
        'media_type' => $post['media_type'] ?? 'image',
    ]];
}

function slide_payload(array $slides): string
{
    $items = [];
    foreach ($slides as $slide) {
        $items[] = [
            'type' => $slide['media_type'] ?? 'image',
            'src' => $slide['media'] ?? '',
            'poster' => $slide['poster'] ?? '',
        ];
    }
    return e(json_encode($items, JSON_UNESCAPED_SLASHES));
}

function render_slide(array $slide, string $alt, bool $controls): void
{
    $poster = trim((string) ($slide['poster'] ?? ''));
    if (($slide['media_type'] ?? '') === 'video') {
        $src = (string) ($slide['media'] ?? '');
        echo '<video src="' . e($src . ($poster === '' ? '#t=0.1' : '')) . '"' . ($poster !== '' ? ' poster="' . e($poster) . '"' : '') . ' playsinline loop muted preload="metadata"></video>';
        if ($controls) {
            echo '<button class="media-btn play-toggle" type="button" aria-label="Play video"><i class="bi bi-play-fill"></i></button>';
            echo '<button class="media-btn sound-toggle" type="button" aria-label="Unmute"><i class="bi bi-volume-mute-fill"></i></button>';
        }
        return;
    }
    echo '<img src="' . e((string) ($slide['media'] ?? '')) . '" alt="' . e($alt) . '">';
}

function render_post(array $post): void
{
    $id = (int) $post['id'];
    $slides = post_slides($post);
    $video = ($slides[0]['media_type'] ?? '') === 'video';
    $own = (int) $post['user_id'] === (int) (current_user()['id'] ?? 0);
    $many = count($slides) > 1;
    $mediaClass = 'post-media' . ((int) $post['portrait'] === 1 ? ' portrait' : '') . ($many ? ' has-carousel' : '');
    ?>
    <article class="post" id="post-<?= $id ?>" data-id="<?= $id ?>" data-user="<?= e($post['username']) ?>" data-avatar="<?= e($post['avatar']) ?>" data-caption="<?= e($post['caption']) ?>" data-slides="<?= slide_payload($slides) ?>"<?= $video ? ' data-type="video" data-video="' . e($slides[0]['media']) . '"' : '' ?><?= $own ? ' data-owner="1"' : '' ?>>
      <header class="post-head">
        <a class="post-user" href="profile.php?u=<?= e(urlencode($post['username'])) ?>">
          <img class="avatar" src="<?= e($post['avatar']) ?>" alt="">
          <span class="post-user-text">
            <strong class="username"><?= e($post['username']) ?><?= verified_html($post['verified']) ?></strong>
            <?php if ($post['location']): ?><span class="location"><?= e($post['location']) ?></span><?php endif; ?>
          </span>
        </a>
        <button class="menu-btn js-more" type="button" aria-label="More"><i class="bi bi-three-dots"></i></button>
      </header>
      <div class="<?= e($mediaClass) ?>" data-slide="0">
        <?php foreach ($slides as $index => $slide): ?>
          <div class="carousel-slide"<?= $index === 0 ? '' : ' hidden' ?>><?php render_slide($slide, $post['caption'], true); ?></div>
        <?php endforeach; ?>
        <?php if ($many): ?>
          <button class="carousel-btn prev" type="button" aria-label="Previous" hidden><i class="bi bi-chevron-left"></i></button>
          <button class="carousel-btn next" type="button" aria-label="Next"><i class="bi bi-chevron-right"></i></button>
          <div class="carousel-dots"><?php foreach ($slides as $index => $slide): ?><button class="carousel-dot<?= $index === 0 ? ' is-on' : '' ?>" type="button" aria-label="Item <?= $index + 1 ?>"></button><?php endforeach; ?></div>
        <?php endif; ?>
      </div>
      <div class="post-actions">
        <div class="post-actions-left">
          <button class="action-btn like-btn" type="button" aria-label="Like" aria-pressed="false"><i class="bi bi-heart"></i></button>
          <button class="action-btn js-comment" type="button" aria-label="Comment"><i class="bi bi-chat"></i></button>
          <button class="action-btn js-share" type="button" aria-label="Share"><i class="bi bi-send"></i></button>
        </div>
        <button class="action-btn save-btn" type="button" aria-label="Save" aria-pressed="false"><i class="bi bi-bookmark"></i></button>
      </div>
      <div class="post-body">
        <?php if ($own): ?>
        <button class="like-count" type="button"><span class="js-like-count" data-base="<?= (int) $post['base_likes'] ?>"><?= e(format_count((int) $post['base_likes'] + ((int) $post['viewer_liked'] ? 1 : 0))) ?></span> likes</button>
        <?php else: ?>
        <p class="like-count"><span class="js-like-count" data-base="<?= (int) $post['base_likes'] ?>"><?= e(format_count((int) $post['base_likes'] + ((int) $post['viewer_liked'] ? 1 : 0))) ?></span> likes</p>
        <?php endif; ?>
        <p class="caption"><a href="profile.php?u=<?= e(urlencode($post['username'])) ?>"><strong><?= e($post['username']) ?></strong></a> <span class="caption-text"><?= linkify($post['caption']) ?></span><?= tags_html($post['tags']) ?></p>
        <?php if ($post['preview_user']): ?>
          <p class="comment-preview"><a href="profile.php?u=<?= e(urlencode($post['preview_user'])) ?>"><strong><?= e($post['preview_user']) ?></strong></a> <?= e($post['preview_text']) ?></p>
        <?php endif; ?>
        <button class="view-comments js-comment" type="button">View all <span class="js-comment-count"><?= (int) $post['comment_count'] ?></span> comments</button>
        <time class="post-time" datetime="<?= e(date('c', strtotime($post['created_at']))) ?>"><?= e(time_ago($post['created_at'])) ?></time>
      </div>
    </article>
    <?php
}

function render_reel(array $post): void
{
    $id = (int) $post['id'];
    ?>
    <section class="reel" data-id="<?= $id ?>" data-user="<?= e($post['username']) ?>" data-avatar="<?= e($post['avatar']) ?>" data-type="video" data-video="<?= e($post['media']) ?>" data-caption="<?= e($post['caption']) ?>"<?= (int) $post['user_id'] === (int) (current_user()['id'] ?? 0) ? ' data-owner="1"' : '' ?>>
      <div class="reel-frame">
        <video src="<?= e($post['media']) ?><?= trim((string) $post['poster']) === '' ? '#t=0.1' : '' ?>"<?= trim((string) $post['poster']) !== '' ? ' poster="' . e($post['poster']) . '"' : '' ?> playsinline loop muted preload="metadata"></video>
        <div class="reel-shade"></div>
        <div class="reel-meta">
          <div class="reel-user">
            <img src="<?= e($post['avatar']) ?>" alt="">
            <a href="profile.php?u=<?= e(urlencode($post['username'])) ?>"><?= e($post['username']) ?></a>
            <?php if (!current_user() || current_user()['username'] !== $post['username']): ?>
            <button class="button button-light btn-follow" type="button" data-user="<?= e($post['username']) ?>">Follow</button>
            <?php endif; ?>
          </div>
          <p class="reel-caption"><?= e($post['caption']) ?></p>
          <?php if ($post['tags']): ?><p class="reel-tags"><?= tags_html($post['tags']) ?></p><?php endif; ?>
        </div>
        <div class="reel-actions">
          <button class="action-btn like-btn" type="button" aria-label="Like"><i class="bi bi-heart"></i><span class="reel-stat js-like-count" data-base="<?= (int) $post['base_likes'] ?>"><?= e(format_count((int) $post['base_likes'])) ?></span></button>
          <button class="action-btn js-comment" type="button" aria-label="Comment"><i class="bi bi-chat"></i><span class="reel-stat js-comment-count"><?= e(format_count((int) $post['comment_count'])) ?></span></button>
          <button class="action-btn js-share" type="button" aria-label="Share"><i class="bi bi-send"></i><span class="reel-stat">Share</span></button>
          <button class="media-btn sound-toggle" type="button" aria-label="Unmute"><i class="bi bi-volume-mute-fill"></i></button>
        </div>
      </div>
    </section>
    <?php
}

function render_tile(array $post, bool $trend = false): void
{
    $id = (int) $post['id'];
    $video = $post['media_type'] === 'video';
    if ($trend) {
        ?>
        <a class="trend-card js-preview" href="post.php?id=<?= $id ?>" data-id="<?= $id ?>" data-category="<?= e($post['category']) ?>" data-user="<?= e($post['username']) ?>" data-avatar="<?= e($post['avatar']) ?>" data-caption="<?= e($post['caption']) ?>" data-slides="<?= slide_payload(post_slides($post)) ?>"<?= $video ? ' data-type="video" data-video="' . e($post['media']) . '"' : '' ?>>
          <?php render_thumb($post, $post['caption']); ?>
          <strong><?= e($post['trend_title'] ?: $post['username']) ?></strong>
          <span><?= e($post['username']) ?></span>
        </a>
        <?php
        return;
    }
    ?>
    <a class="tile js-preview" href="post.php?id=<?= $id ?>" data-id="<?= $id ?>" data-category="<?= e($post['category']) ?>" data-user="<?= e($post['username']) ?>" data-avatar="<?= e($post['avatar']) ?>" data-caption="<?= e($post['caption']) ?>" data-slides="<?= slide_payload(post_slides($post)) ?>"<?= $video ? ' data-type="video" data-video="' . e($post['media']) . '"' : '' ?>>
      <?php render_thumb($post, $post['caption']); ?>
      <?php if (count(post_slides($post)) > 1): ?><span class="tile-badge" aria-hidden="true"><i class="bi bi-images"></i></span><?php elseif ($video): ?><span class="tile-badge" aria-hidden="true"><i class="bi bi-play-fill"></i></span><?php endif; ?>
      <span class="tile-overlay"><i class="bi bi-heart-fill"></i> <?= e(format_count((int) $post['base_likes'] + ((int) $post['viewer_liked'] ? 1 : 0))) ?> <i class="bi bi-chat-fill"></i> <?= (int) $post['comment_count'] ?></span>
    </a>
    <?php
}

function render_grid_tile(array $post): void
{
    $id = (int) $post['id'];
    $video = $post['media_type'] === 'video';
    ?>
    <a class="js-preview" href="post.php?id=<?= $id ?>" data-id="<?= $id ?>" data-user="<?= e($post['username']) ?>" data-avatar="<?= e($post['avatar']) ?>" data-caption="<?= e($post['caption']) ?>" data-slides="<?= slide_payload(post_slides($post)) ?>"<?= $video ? ' data-type="video" data-video="' . e($post['media']) . '"' : '' ?>>
      <?php render_thumb($post, $post['caption']); ?>
      <?php if (count(post_slides($post)) > 1): ?><span class="tile-badge"><i class="bi bi-images"></i></span><?php elseif ($video): ?><span class="tile-badge"><i class="bi bi-play-fill"></i></span><?php endif; ?>
      <span class="tile-overlay"><i class="bi bi-heart-fill"></i> <?= e(format_count((int) $post['base_likes'] + ((int) $post['viewer_liked'] ? 1 : 0))) ?> <i class="bi bi-chat-fill"></i> <?= (int) $post['comment_count'] ?></span>
    </a>
    <?php
}

function layout_start(array $opts): void
{
    $title = $opts['title'] ?? 'SOCIAL';
    $description = $opts['description'] ?? 'SOCIAL';
    $page = $opts['page'] ?? '';
    $top = $opts['top'] ?? 'default';
    $css = $opts['css'] ?? ['assets/css/style.css', 'assets/css/responsive.css'];
    $me = current_user();
    $avatar = $me['avatar'] ?? 'assets/images/avatar-alex.jpg';
    $dot = $me && unread_count((int) $me['id']) > 0;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?></title>
  <meta name="description" content="<?= e($description) ?>">
  <link rel="icon" href="assets/icons/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <?php foreach ($css as $href): ?><link rel="stylesheet" href="<?= e($href) ?>"><?php endforeach; ?>
</head>
<body data-page="<?= e($page) ?>">
  <a class="skip-link" href="#main">Skip to content</a>
  <aside class="sidebar">
    <div class="sidebar-inner">
      <a class="brand" href="index.php"><img class="brand-mark" src="assets/icons/logo.svg" alt=""><span class="brand-word">SOCIAL</span></a>
      <nav class="side-nav" aria-label="Primary">
        <a class="side-link" data-nav="home" data-label="Home" href="index.php"><span class="nav-icon"><i class="bi bi-house-door icon-line"></i><i class="bi bi-house-door-fill icon-fill"></i></span><span class="label">Home</span></a>
        <button class="side-link js-open-search" type="button" data-nav="search" data-label="Search"><span class="nav-icon"><i class="bi bi-search"></i></span><span class="label">Search</span></button>
        <a class="side-link" data-nav="explore" data-label="Explore" href="explore.php"><span class="nav-icon"><i class="bi bi-compass icon-line"></i><i class="bi bi-compass-fill icon-fill"></i></span><span class="label">Explore</span></a>
        <a class="side-link" data-nav="reels" data-label="Reels" href="reels.php"><span class="nav-icon"><i class="bi bi-camera-reels icon-line"></i><i class="bi bi-camera-reels-fill icon-fill"></i></span><span class="label">Reels</span></a>
        <a class="side-link" data-nav="messages" data-label="Messages" href="messages.php"><span class="nav-icon"><i class="bi bi-chat-dots icon-line"></i><i class="bi bi-chat-dots-fill icon-fill"></i></span><span class="label">Messages</span></a>
        <a class="side-link" data-nav="notifications" data-label="Notifications" href="notifications.php"><span class="nav-icon"><i class="bi bi-heart icon-line"></i><i class="bi bi-heart-fill icon-fill"></i><?php if ($dot): ?><span class="dot"></span><?php endif; ?></span><span class="label">Notifications</span></a>
        <button class="side-link js-open-create" type="button" data-label="Create"><span class="nav-icon"><i class="bi bi-plus-square icon-line"></i><i class="bi bi-plus-square-fill icon-fill"></i></span><span class="label">Create</span></button>
        <a class="side-link" data-nav="profile" data-label="Profile" href="profile.php"><span class="nav-icon"><img class="nav-avatar" data-me="avatar" src="<?= e($avatar) ?>" alt=""></span><span class="label">Profile</span></a>
      </nav>
      <div class="side-foot">
        <div class="menu" id="moreMenu" hidden>
          <a href="settings.php"><i class="bi bi-gear"></i> Settings</a>
          <?php if ($me && (int) $me['is_admin'] === 1): ?><a href="admin/index.php"><i class="bi bi-sliders"></i> Studio</a><?php endif; ?>
          <button type="button" id="openSaved"><i class="bi bi-bookmark"></i> Saved</button>
          <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Log out</a>
        </div>
        <button class="side-link" type="button" id="moreButton" data-label="More" aria-expanded="false"><span class="nav-icon"><i class="bi bi-list"></i></span><span class="label">More</span></button>
        <button class="side-link" type="button" id="collapseNav" data-label="Collapse menu"><span class="nav-icon"><i class="bi bi-layout-sidebar"></i></span><span class="label">Collapse</span></button>
      </div>
    </div>
  </aside>
  <div class="app">
    <header class="mobile-top">
      <a class="brand" href="index.php"><img class="brand-mark" src="assets/icons/logo.svg" alt=""><span class="brand-word">SOCIAL</span></a>
      <div class="mobile-actions">
        <?php if ($top === 'profile'): ?>
          <button class="icon-button js-open-create" type="button" aria-label="Create"><i class="bi bi-plus-square"></i></button>
          <a class="icon-button" href="settings.php" aria-label="Settings"><i class="bi bi-gear"></i></a>
        <?php elseif ($top === 'messages'): ?>
          <button class="icon-button js-new-message" type="button" aria-label="New message"><i class="bi bi-pencil-square"></i></button>
        <?php elseif ($top === 'settings'): ?>
          <a class="icon-button" href="profile.php" aria-label="Profile"><i class="bi bi-person"></i></a>
        <?php elseif ($top === 'notifications'): ?>
          <button class="icon-button js-open-search" type="button" aria-label="Search"><i class="bi bi-search"></i></button>
          <a class="icon-button" href="messages.php" aria-label="Messages"><i class="bi bi-chat-dots"></i></a>
        <?php else: ?>
          <button class="icon-button js-open-search" type="button" aria-label="Search"><i class="bi bi-search"></i></button>
          <a class="icon-button" href="notifications.php" aria-label="Notifications"><i class="bi bi-heart"></i></a>
          <a class="icon-button" href="messages.php" aria-label="Messages"><i class="bi bi-chat-dots"></i></a>
        <?php endif; ?>
      </div>
    </header>
    <div class="stage">
    <?php
}

function layout_end(array $scripts = [], array $extraBoot = [], string $after = ''): void
{
    $boot = boot_payload($extraBoot);
    $me = current_user();
    $avatar = $me['avatar'] ?? 'assets/images/avatar-alex.jpg';
    ?>
    </div>
  </div>
  <nav class="bottom-nav" aria-label="Mobile">
    <a data-nav="home" href="index.php" aria-label="Home"><i class="bi bi-house-door icon-line"></i><i class="bi bi-house-door-fill icon-fill"></i></a>
    <a data-nav="explore" href="explore.php" aria-label="Explore"><i class="bi bi-compass icon-line"></i><i class="bi bi-compass-fill icon-fill"></i></a>
    <button class="js-open-create" type="button" aria-label="Create"><i class="bi bi-plus-square"></i></button>
    <a data-nav="reels" href="reels.php" aria-label="Reels"><i class="bi bi-camera-reels icon-line"></i><i class="bi bi-camera-reels-fill icon-fill"></i></a>
    <a data-nav="profile" href="profile.php" aria-label="Profile"><img data-me="avatar" src="<?= e($avatar) ?>" alt=""></a>
  </nav>
  <?= $after ?>
  <script>window.SOCIAL_BOOT = <?= json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <?php foreach ($scripts as $src): ?><script src="<?= e($src) ?>"></script><?php endforeach; ?>
</body>
</html>
    <?php
}

function auth_head(string $title, string $description): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?></title>
  <meta name="description" content="<?= e($description) ?>">
  <link rel="icon" href="assets/icons/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/auth.css">
  <link rel="stylesheet" href="assets/css/responsive.css">
</head>
    <?php
}

function auth_scripts(): void
{
    $boot = [
        'api' => 'api.php',
        'csrf' => csrf_token(),
        'me' => null,
        'directory' => [],
        'likes' => [],
        'saves' => [],
        'follows' => [],
        'blocked' => [],
        'prefs' => [],
        'myStories' => [],
        'comments' => new stdClass(),
        'control' => [
            'announcement' => '',
            'maintenance' => false,
            'signups' => true,
            'hidden' => [],
            'featured' => [],
            'captions' => new stdClass(),
            'users' => new stdClass(),
            'removedComments' => [],
        ],
    ];
    if (db_installed()) {
        $settings = site_settings();
        $boot['control']['announcement'] = (string) $settings['announcement'];
        $boot['control']['maintenance'] = (int) $settings['maintenance'] === 1;
        $boot['control']['signups'] = (int) $settings['signups'] === 1;
        $flags = [];
        foreach (db()->query('SELECT username, verified, suspended FROM users')->fetchAll() as $row) {
            $flags[$row['username']] = [
                'verified' => (int) $row['verified'] === 1,
                'suspended' => (int) $row['suspended'] === 1,
            ];
        }
        $boot['control']['users'] = $flags;
    }
    ?>
  <script>window.SOCIAL_BOOT = <?= json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>
    <?php
}
