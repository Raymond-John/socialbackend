<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_installed();
require_admin();
$settings = site_settings();

admin_start('settings', 'Controls', 'Announcements, access, and the data stored in MySQL.');
?>
      <div class="settings-grid">
        <article class="admin-card">
          <form class="admin-form" method="post" action="action.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="announcement">
            <h2>Announcement</h2>
            <p class="muted">Shown on a bar across the public site. Leave it blank to remove the bar.</p>
            <label class="visually-hidden" for="announceText">Announcement</label>
            <textarea id="announceText" name="announcement" maxlength="140"><?= e($settings['announcement']) ?></textarea>
            <button class="button button-primary" type="submit">Save announcement</button>
          </form>
          <form method="post" action="action.php" class="setting-row">
            <?= csrf_field() ?>
            <div>
              <h3>Pause the site</h3>
              <p>Visitors see a holding screen until you turn this off. Studio sign-in stays available.</p>
            </div>
            <button class="switch" name="action" value="maintenance" type="submit" role="switch" aria-checked="<?= (int) $settings['maintenance'] === 1 ? 'true' : 'false' ?>" aria-label="Pause the site"></button>
          </form>
          <form method="post" action="action.php" class="setting-row">
            <?= csrf_field() ?>
            <div>
              <h3>New accounts</h3>
              <p>When this is off, the register page stops accepting people.</p>
            </div>
            <button class="switch" name="action" value="signups" type="submit" role="switch" aria-checked="<?= (int) $settings['signups'] === 1 ? 'true' : 'false' ?>" aria-label="Allow new accounts"></button>
          </form>
        </article>
        <article class="admin-card">
          <h2>Database</h2>
          <p class="muted" style="margin-bottom:14px">Reset puts site controls back to their starter state. Clear removes likes, comments, messages, and posts created after install.</p>
          <form method="post" action="action.php" class="row-actions">
            <?= csrf_field() ?>
            <button class="button button-muted" name="action" value="reset" type="submit">Reset studio controls</button>
            <button class="button button-muted" name="action" value="clear" type="submit" onclick="return confirm('Clear likes, comments, messages, and posts created after install?')">Clear member activity</button>
          </form>
        </article>
      </div>
<?php admin_end(); ?>
