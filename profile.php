<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();
$me = require_login();

$username = trim($_GET['u'] ?? $me['username']);
if ((int) $me['is_admin'] === 1 && ($username === '' || strcasecmp($username, $me['username']) === 0)) {
    redirect('admin/index.php');
}
$person = find_user($username);
if (!$person || (int) $person['is_admin'] === 1) {
    $person = $me;
}
$isOwn = (int) $person['id'] === (int) $me['id'];
$canSee = can_view_posts($me, $person);
$public = public_user($person);

$posts = $reels = $tagged = $archive = $highlights = [];
if ($canSee && (int) $person['suspended'] !== 1) {
    $highlightStmt = db()->prepare('SELECT id, title, media FROM highlights WHERE user_id = ? ORDER BY id DESC');
    $highlightStmt->execute([(int) $person['id']]);
    $highlights = $highlightStmt->fetchAll();
    $posts = fetch_posts('p.user_id = :owner AND p.show_grid = 1 AND p.archived = 0 AND p.hidden = 0', ['owner' => (int) $person['id']]);
    $reels = fetch_posts('p.user_id = :owner_reels AND p.show_reel = 1 AND p.archived = 0 AND p.hidden = 0', ['owner_reels' => (int) $person['id']]);
    $tagged = fetch_posts('p.id IN (SELECT post_id FROM post_tags WHERE user_id = :tagged) AND p.archived = 0 AND p.hidden = 0', ['tagged' => (int) $person['id']]);
    if ($isOwn) {
        $archive = fetch_posts('p.user_id = :owner_archive AND p.archived = 1', ['owner_archive' => (int) $person['id']]);
    }
}

function people_cards(int $userId, string $side): array
{
    if ($side === 'followers') {
        $sql = "SELECT u.username, u.full_name, u.avatar FROM follows f JOIN users u ON u.id = f.follower_id WHERE f.following_id = ? AND f.status = 'accepted' ORDER BY f.created_at DESC";
    } else {
        $sql = "SELECT u.username, u.full_name, u.avatar FROM follows f JOIN users u ON u.id = f.following_id WHERE f.follower_id = ? AND f.status = 'accepted' ORDER BY f.created_at DESC";
    }
    $stmt = db()->prepare($sql);
    $stmt->execute([$userId]);
    $list = [];
    foreach ($stmt->fetchAll() as $row) {
        $list[] = ['username' => $row['username'], 'name' => $row['full_name'], 'avatar' => $row['avatar']];
    }
    return $list;
}

function like_cards(int $userId): array
{
    $stmt = db()->prepare('SELECT u.username, u.full_name, u.avatar, p.id AS post_id
        FROM likes l
        JOIN posts p ON p.id = l.post_id
        JOIN users u ON u.id = l.user_id
        WHERE p.user_id = ? AND p.hidden = 0 AND p.archived = 0 AND u.suspended = 0
        ORDER BY l.created_at DESC
        LIMIT 100');
    $stmt->execute([$userId]);
    $list = [];
    foreach ($stmt->fetchAll() as $row) {
        $list[] = [
            'username' => $row['username'],
            'name' => 'Liked a post',
            'avatar' => $row['avatar'],
            'post' => (int) $row['post_id'],
        ];
    }
    return $list;
}

layout_start([
    'title' => 'SOCIAL — ' . $person['username'],
    'description' => 'Profile on SOCIAL.',
    'page' => 'profile',
    'top' => 'profile',
]);
?>
      <main id="main" class="page">
        <header class="profile-head">
          <div class="profile-photo"><img class="avatar-xl" id="profileAvatar" src="<?= e($person['avatar']) ?>" alt="<?= e($person['full_name']) ?>"></div>
          <div class="profile-meta">
            <div class="profile-userrow">
              <h1 id="profileUsername"><?= e($person['username']) ?><?= verified_html($person['verified']) ?></h1>
              <div class="profile-actions" id="ownActions"<?= $isOwn ? '' : ' hidden' ?>>
                <a class="button button-muted" href="settings.php#edit">Edit profile</a>
                <button class="button button-muted" id="viewArchive" type="button">View archive</button>
                <a class="icon-button" href="settings.php" aria-label="Settings"><i class="bi bi-gear"></i></a>
              </div>
              <div class="profile-actions" id="otherActions"<?= $isOwn ? ' hidden' : '' ?>>
                <button class="button button-primary btn-follow" id="profileFollow" type="button" data-user="<?= e($person['username']) ?>">Follow</button>
                <a class="button button-muted" id="profileMessage" href="messages.php?with=<?= e(urlencode($person['username'])) ?>">Message</a>
              </div>
            </div>
            <ul class="profile-stats">
              <li><button type="button" id="openFollowers"><strong id="statFollowers"><?= e($public['followers']) ?></strong> followers</button></li>
              <li><button type="button" id="openFollowing"><strong id="statFollowing"><?= e($public['following']) ?></strong> following</button></li>
              <li><strong id="statLikes"><?= e($public['likes']) ?></strong> likes</li>
            </ul>
            <div class="profile-bio">
              <strong id="profileName"><?= e($person['full_name']) ?></strong>
              <p id="profileBio"><?= e($person['bio']) ?></p>
              <?php if ($person['website']): ?>
                <a id="profileSite" href="<?= e(preg_match('#^https?://#', $person['website']) ? $person['website'] : 'https://' . $person['website']) ?>" target="_blank" rel="noopener"><?= e($person['website']) ?></a>
              <?php else: ?>
                <a id="profileSite" href="#" hidden></a>
              <?php endif; ?>
              <?php if ((int) $person['suspended'] === 1): ?><p id="profilePaused" class="profile-paused">This account is paused by the studio.</p><?php endif; ?>
              <?php if (!$canSee && (int) $person['suspended'] !== 1): ?><p class="profile-paused">This account is private.</p><?php endif; ?>
            </div>
          </div>
        </header>
        <div class="highlights" id="highlights" aria-label="Highlights">
          <?php if ($isOwn && (int) $person['suspended'] !== 1): ?>
            <button class="highlight" id="addHighlight" type="button">
              <span class="highlight-ring highlight-new"><i class="bi bi-plus-lg"></i></span>
              <strong>New</strong>
            </button>
          <?php endif; ?>
          <?php foreach ($highlights as $highlight): ?>
            <button class="highlight" type="button" data-highlight="<?= (int) $highlight['id'] ?>" data-src="<?= e($highlight['media']) ?>" data-title="<?= e($highlight['title']) ?>"<?= $isOwn ? ' data-own="1"' : '' ?>>
              <span class="highlight-ring"><img src="<?= e($highlight['media']) ?>" alt=""></span>
              <strong><?= e($highlight['title']) ?></strong>
            </button>
          <?php endforeach; ?>
        </div>
        <div class="archive-bar" id="archiveBar" hidden>
          <p>Archive <span>Only you can see these.</span></p>
          <button class="text-button" id="closeArchive" type="button">Back to profile</button>
        </div>
        <div class="profile-tabs" role="tablist">
          <button type="button" class="is-active" data-tab="posts" role="tab" aria-selected="true"><i class="bi bi-grid-3x3"></i> Posts</button>
          <button type="button" data-tab="reels" role="tab" aria-selected="false"><i class="bi bi-camera-reels"></i> Reels</button>
          <button type="button" data-tab="tagged" role="tab" aria-selected="false"><i class="bi bi-person-square"></i> Tagged</button>
        </div>
        <div class="tab-panel" data-tab="posts"><div class="profile-grid"><?php foreach ($posts as $post) { render_grid_tile($post); } ?></div></div>
        <div class="tab-panel" data-tab="reels" hidden><div class="profile-grid"><?php foreach ($reels as $post) { render_grid_tile($post); } ?></div></div>
        <div class="tab-panel" data-tab="archive" hidden><div class="profile-grid"><?php foreach ($archive as $post) { render_grid_tile($post); } ?></div></div>
        <div class="tab-panel" data-tab="tagged" hidden><div class="profile-grid"><?php foreach ($tagged as $post) { render_grid_tile($post); } ?></div></div>
      </main>
<?php
$highlightModal = '';
if ($isOwn) {
    $highlightModal = <<<'HTML'
  <div class="overlay" id="highlightModal" hidden>
    <div class="dialog" role="dialog" aria-modal="true" aria-labelledby="highlightTitle">
      <header class="dialog-head"><span></span><h2 id="highlightTitle">New highlight</h2><button type="button" class="icon-button js-close" aria-label="Close"><i class="bi bi-x-lg"></i></button></header>
      <form class="compose-form" id="highlightForm" style="padding:16px">
        <label class="field-icon"><i class="bi bi-type"></i><input id="highlightName" type="text" maxlength="24" placeholder="Name" aria-label="Highlight name" required></label>
        <label class="field-icon"><i class="bi bi-image"></i><input id="highlightFile" type="file" accept="image/*" aria-label="Highlight photo" required></label>
        <p class="field-error" id="highlightError" hidden></p>
        <button class="button button-primary button-block" type="submit">Add highlight</button>
      </form>
    </div>
  </div>
  <div class="overlay" id="highlightView" hidden>
    <div class="dialog" role="dialog" aria-modal="true" aria-labelledby="highlightViewTitle">
      <header class="dialog-head"><span></span><h2 id="highlightViewTitle"></h2><button type="button" class="icon-button js-close" aria-label="Close"><i class="bi bi-x-lg"></i></button></header>
      <img id="highlightViewImage" alt="" style="width:100%;max-height:70vh;object-fit:cover">
      <div style="padding:12px 16px 16px"><button class="button button-muted" id="highlightDelete" type="button" hidden>Remove</button></div>
    </div>
  </div>
HTML;
}
layout_end(['assets/js/app.js'], [
    'profileLists' => [
        'followers' => people_cards((int) $person['id'], 'followers'),
        'following' => people_cards((int) $person['id'], 'following'),
        'likes' => $canSee ? like_cards((int) $person['id']) : [],
        'likesHidden' => !$canSee,
    ],
], $highlightModal);
