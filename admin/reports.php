<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_installed();
require_admin();
$reports = db()->query('SELECT * FROM reports ORDER BY FIELD(status, "open", "resolved", "dismissed"), id DESC')->fetchAll();

admin_start('reports', 'Reports', 'Open items waiting for a decision.');
?>
      <section class="panel">
        <div class="table-wrap">
          <table class="mgmt">
            <thead><tr><th>Kind</th><th>Target</th><th>Reason</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php if (!$reports): ?><tr><td colspan="5">No reports.</td></tr><?php endif; ?>
              <?php foreach ($reports as $report): ?>
                <tr>
                  <td><span class="pill"><?= e($report['kind']) ?></span></td>
                  <td><strong><?= e($report['user_label']) ?></strong><p><?= e($report['target']) ?></p></td>
                  <td><?= e($report['reason']) ?></td>
                  <td><span class="pill <?= $report['status'] === 'open' ? 'is-warn' : 'is-live' ?>"><?= e($report['status']) ?></span></td>
                  <td>
                    <form method="post" action="action.php" class="row-actions">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="report">
                      <input type="hidden" name="id" value="<?= (int) $report['id'] ?>">
                      <button class="button button-muted" name="status" value="resolved" type="submit">Resolve</button>
                      <button class="button button-muted" name="status" value="dismissed" type="submit">Dismiss</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
<?php admin_end(); ?>
