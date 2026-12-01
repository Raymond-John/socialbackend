<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_installed();
require_admin();

$posts = db()->query('SELECT p.*, u.username FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC')->fetchAll();
$comments = db()->query('SELECT c.*, u.username, p.id AS post_id FROM comments c JOIN users u ON u.id = c.user_id JOIN posts p ON p.id = c.post_id WHERE c.removed = 0 ORDER BY c.id DESC')->fetchAll();

function post_kind(array $post): string
{
    if ((int) $post['is_seed'] === 0) {
        return 'Member';
    }
    if ((int) $post['show_reel'] === 1 && (int) $post['show_feed'] !== 1 && (int) $post['show_explore'] !== 1) {
        return 'Reels';
    }
    if ((int) $post['show_explore'] === 1 && (int) $post['show_feed'] !== 1) {
        return 'Explore';
    }
    if ((int) $post['show_feed'] === 1) {
        return 'Feed';
    }
    if ((int) $post['show_reel'] === 1) {
        return 'Reels';
    }
    return 'Profile';
}

admin_start('content', 'Content', 'Posts, reels, explore tiles, and comments.');
?>
      <section class="panel">
        <div class="toolbar">
          <div class="chips" id="contentFilters">
            <button class="chip is-active" type="button" data-filter="all">All</button>
            <button class="chip" type="button" data-filter="Feed">Feed</button>
            <button class="chip" type="button" data-filter="Reels">Reels</button>
            <button class="chip" type="button" data-filter="Explore">Explore</button>
            <button class="chip" type="button" data-filter="Profile">Profile</button>
            <button class="chip" type="button" data-filter="Member">Member</button>
            <button class="chip" type="button" data-filter="Comments">Comments</button>
          </div>
        </div>
        <div class="table-wrap" id="postTable">
          <table class="mgmt">
            <thead><tr><th>Item</th><th>Type</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($posts as $post):
                  $kind = post_kind($post);
                  $thumb = $post['media_type'] === 'video' ? ($post['poster'] ?: $post['media']) : $post['media'];
                  if ($thumb && !preg_match('#^(https?:|data:)#', $thumb)) {
                      $thumb = '../' . $thumb;
                  }
              ?>
                <tr data-kind="<?= e($kind) ?>">
                  <td><div class="who"><img class="thumb" src="<?= e($thumb) ?>" alt=""><div><strong><?= e($post['username']) ?></strong><p><?= e($post['caption']) ?></p></div></div></td>
                  <td><span class="pill"><?= e($kind) ?></span></td>
                  <td>
                    <span class="pill <?= (int) $post['hidden'] === 1 ? 'is-warn' : 'is-live' ?>"><?= (int) $post['hidden'] === 1 ? 'Hidden' : 'Live' ?></span>
                    <?php if ((int) $post['featured'] === 1): ?> <span class="pill is-on">Featured</span><?php endif; ?>
                  </td>
                  <td>
                    <form method="post" action="action.php" class="row-actions">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                      <button class="button button-muted" name="action" value="hide" type="submit"><?= (int) $post['hidden'] === 1 ? 'Restore' : 'Hide' ?></button>
                      <?php if ((int) $post['show_feed'] === 1 || (int) $post['is_seed'] === 0): ?>
                        <button class="button button-muted" name="action" value="feature" type="submit"><?= (int) $post['featured'] === 1 ? 'Unfeature' : 'Feature' ?></button>
                      <?php endif; ?>
                      <button class="button button-muted" name="action" value="delete-post" type="submit" onclick="return confirm('Delete this post?')">Delete</button>
                    </form>
                    <form method="post" action="action.php" class="row-actions" style="margin-top:8px">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="caption">
                      <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
                      <input class="form-control" name="caption" value="<?= e($post['caption']) ?>" aria-label="Caption">
                      <button class="button button-muted" type="submit">Save caption</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="table-wrap" id="commentTable" hidden>
          <table class="mgmt">
            <thead><tr><th>Author</th><th>On</th><th>Comment</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($comments as $comment): ?>
                <tr>
                  <td><?= e($comment['username']) ?></td>
                  <td><span class="pill"><?= (int) $comment['post_id'] ?></span></td>
                  <td><?= e($comment['body']) ?></td>
                  <td>
                    <form method="post" action="action.php">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="remove-comment">
                      <input type="hidden" name="id" value="<?= (int) $comment['id'] ?>">
                      <button class="button button-muted" type="submit">Remove</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
      <script>
        document.querySelectorAll('#contentFilters .chip').forEach(function (chip) {
          chip.addEventListener('click', function () {
            document.querySelectorAll('#contentFilters .chip').forEach(function (item) { item.classList.remove('is-active'); });
            chip.classList.add('is-active');
            var filter = chip.dataset.filter;
            document.getElementById('commentTable').hidden = filter !== 'Comments';
            document.getElementById('postTable').hidden = filter === 'Comments';
            document.querySelectorAll('#postTable tbody tr').forEach(function (row) {
              row.hidden = filter !== 'all' && filter !== 'Comments' && row.dataset.kind !== filter;
            });
          });
        });
      </script>
<?php admin_end(); ?>
