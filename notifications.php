<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();
$me = require_login();

$requests = db()->prepare("SELECT f.follower_id, u.username, u.avatar FROM follows f JOIN users u ON u.id = f.follower_id WHERE f.following_id = ? AND f.status = 'pending' ORDER BY f.created_at DESC");
$requests->execute([(int) $me['id']]);
$requests = $requests->fetchAll();

$notes = db()->prepare('SELECT n.*, a.username, a.avatar, p.media, p.poster, p.media_type
    FROM notifications n
    JOIN users a ON a.id = n.actor_id
    LEFT JOIN posts p ON p.id = n.post_id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC');
$notes->execute([(int) $me['id']]);
$groups = ['Today' => [], 'Yesterday' => [], 'Earlier' => []];
foreach ($notes->fetchAll() as $note) {
    $age = time() - strtotime($note['created_at']);
    if ($age < 86400) {
        $groups['Today'][] = $note;
    } elseif ($age < 172800) {
        $groups['Yesterday'][] = $note;
    } else {
        $groups['Earlier'][] = $note;
    }
}

layout_start([
    'title' => 'SOCIAL — Notifications',
    'description' => 'Likes, comments, and follows on SOCIAL.',
    'page' => 'notifications',
    'top' => 'notifications',
]);
?>
      <main id="main" class="page">
        <h1 class="page-title">Notifications</h1>
        <div class="chips" role="tablist" aria-label="Filter notifications">
          <button class="chip is-active" type="button" data-note-filter="all">All</button>
          <button class="chip" type="button" data-note-filter="like">Likes</button>
          <button class="chip" type="button" data-note-filter="comment">Comments</button>
          <button class="chip" type="button" data-note-filter="follow">Follows</button>
          <button class="chip" type="button" data-note-filter="request">Requests</button>
        </div>
        <section class="notif-group"<?= $requests ? '' : ' hidden' ?>>
          <h2>Requests</h2>
          <?php foreach ($requests as $request): ?>
            <article class="request-card" data-kind="request" data-note="<?= (int) $request['follower_id'] ?>">
              <img class="avatar" src="<?= e($request['avatar']) ?>" alt="">
              <div class="notif-copy"><strong><?= e($request['username']) ?></strong> requested to follow you.</div>
              <div class="request-actions">
                <button class="button button-primary js-accept" type="button">Accept</button>
                <button class="button button-muted js-decline" type="button">Decline</button>
              </div>
            </article>
          <?php endforeach; ?>
        </section>
        <?php foreach ($groups as $label => $items): if (!$items) continue; ?>
          <section class="notif-group">
            <h2><?= e($label) ?></h2>
            <?php foreach ($items as $note):
                $kind = $note['type'] === 'mention' ? 'comment' : $note['type'];
                $thumb = $note['media_type'] === 'video' ? ($note['poster'] ?: $note['media']) : $note['media'];
                $unread = (int) $note['is_read'] === 0;
            ?>
              <?php if ($note['type'] === 'follow'): ?>
                <div class="notif<?= $unread ? ' is-unread' : '' ?>" data-kind="follow" data-note="<?= (int) $note['id'] ?>">
                  <a href="profile.php?u=<?= e(urlencode($note['username'])) ?>"><img class="avatar" src="<?= e($note['avatar']) ?>" alt=""></a>
                  <span class="notif-copy"><a href="profile.php?u=<?= e(urlencode($note['username'])) ?>"><strong><?= e($note['username']) ?></strong></a> <?= e($note['body']) ?> <time><?= e(time_ago($note['created_at'])) ?></time></span>
                  <button class="button button-primary btn-follow" type="button" data-user="<?= e($note['username']) ?>">Follow</button>
                </div>
              <?php else: ?>
                <button class="notif<?= $unread ? ' is-unread' : '' ?>" type="button" data-kind="<?= e($kind) ?>" data-note="<?= (int) $note['id'] ?>" data-post="<?= (int) ($note['post_id'] ?? 0) ?>">
                  <img class="avatar" src="<?= e($note['avatar']) ?>" alt="">
                  <span class="notif-copy"><strong><?= e($note['username']) ?></strong> <?= e($note['body']) ?> <time><?= e(time_ago($note['created_at'])) ?></time></span>
                  <?php if ($thumb): ?><?php render_thumb($note, '', 'notif-thumb'); ?><?php endif; ?>
                </button>
              <?php endif; ?>
            <?php endforeach; ?>
          </section>
        <?php endforeach; ?>
        <?php if (!$requests && !array_filter($groups)): ?><p class="empty-state">No notifications yet.</p><?php endif; ?>
      </main>
<?php layout_end(['assets/js/app.js']); ?>
