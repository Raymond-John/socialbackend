<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_installed();
require_admin();
$people = db()->query('SELECT * FROM users WHERE is_admin = 0 ORDER BY username')->fetchAll();

admin_start('people', 'People', 'Verify an account or pause it.');
?>
      <section class="panel">
        <div class="toolbar">
          <div class="search-field"><i class="bi bi-search"></i><input id="peopleSearch" type="search" placeholder="Search accounts" aria-label="Search accounts"></div>
        </div>
        <div class="table-wrap">
          <table class="mgmt">
            <thead><tr><th>Account</th><th>Followers</th><th>Standing</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($people as $person): ?>
                <tr data-search="<?= e(strtolower($person['username'] . ' ' . $person['full_name'])) ?>">
                  <td><div class="who"><img class="thumb" src="../<?= e($person['avatar']) ?>" alt=""><div><strong><?= e($person['username']) ?></strong><p><?= e($person['full_name']) ?></p></div></div></td>
                  <td><?= e(format_count(follower_count((int) $person['id']))) ?></td>
                  <td>
                    <?php if ((int) $person['suspended'] === 1): ?><span class="pill is-warn">Paused</span><?php else: ?><span class="pill is-live">Active</span><?php endif; ?>
                    <?php if ((int) $person['verified'] === 1): ?> <span class="pill is-on">Notable</span><?php endif; ?>
                  </td>
                  <td>
                    <form method="post" action="action.php" class="row-actions">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int) $person['id'] ?>">
                      <button class="button button-muted" name="action" value="verify" type="submit"><?= (int) $person['verified'] === 1 ? 'Unverify' : 'Verify' ?></button>
                      <button class="button button-muted" name="action" value="suspend" type="submit"><?= (int) $person['suspended'] === 1 ? 'Restore' : 'Pause' ?></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
      <script>
        document.getElementById('peopleSearch').addEventListener('input', function () {
          var q = this.value.trim().toLowerCase();
          document.querySelectorAll('tbody tr').forEach(function (row) {
            row.hidden = q !== '' && row.dataset.search.indexOf(q) === -1;
          });
        });
      </script>
<?php admin_end(); ?>
