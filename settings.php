<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();
$me = require_login();
$prefs = prefs_for((int) $me['id']);

layout_start([
    'title' => 'SOCIAL — Settings',
    'description' => 'Account settings for SOCIAL.',
    'page' => 'settings',
    'top' => 'settings',
]);
?>
      <main id="main" class="page">
        <h1 class="page-title">Settings</h1>
        <div class="settings-card">
          <nav class="settings-nav" aria-label="Settings">
            <button type="button" data-panel="edit" class="is-active"><i class="bi bi-person"></i> Edit profile</button>
            <button type="button" data-panel="password"><i class="bi bi-key"></i> Change password</button>
            <button type="button" data-panel="privacy"><i class="bi bi-lock"></i> Privacy</button>
            <button type="button" data-panel="notifications"><i class="bi bi-bell"></i> Notifications</button>
            <button type="button" data-panel="account"><i class="bi bi-sliders"></i> Account</button>
            <button type="button" data-panel="blocked"><i class="bi bi-person-x"></i> Blocked accounts</button>
            <button type="button" data-panel="logout"><i class="bi bi-box-arrow-right"></i> Log out</button>
          </nav>
          <div>
            <section class="settings-panel" data-panel="edit">
              <h2>Edit profile</h2>
              <p class="lead">Changes are saved to your account.</p>
              <form id="profileForm">
                <div class="edit-photo">
                  <img id="editAvatar" src="<?= e($me['avatar']) ?>" alt="">
                  <div>
                    <strong data-me="username"><?= e($me['username']) ?></strong>
                    <div><button class="text-button" id="changePhoto" type="button">Change photo</button></div>
                    <input id="photoInput" type="file" accept="image/*" hidden>
                  </div>
                </div>
                <div class="form-row">
                  <label for="editName">Name</label>
                  <input class="form-control" id="editName" name="name" autocomplete="name" value="<?= e($me['full_name']) ?>">
                </div>
                <div class="form-row">
                  <label for="editUser">Username</label>
                  <input class="form-control" id="editUser" name="username" autocomplete="username" value="<?= e($me['username']) ?>">
                  <p class="field-error" id="userError" hidden></p>
                </div>
                <div class="form-row">
                  <label for="editSite">Website</label>
                  <input class="form-control" id="editSite" name="website" placeholder="yoursite.com" value="<?= e($me['website']) ?>">
                </div>
                <div class="form-row">
                  <label for="editBio">Bio</label>
                  <textarea class="form-control" id="editBio" name="bio" maxlength="150"><?= e($me['bio']) ?></textarea>
                </div>
                <div class="form-row">
                  <label for="editEmail">Email</label>
                  <input class="form-control" id="editEmail" name="email" type="email" autocomplete="email" value="<?= e($me['email']) ?>">
                </div>
                <button class="button button-primary" type="submit">Save profile</button>
              </form>
            </section>
            <section class="settings-panel" data-panel="password" hidden>
              <h2>Change password</h2>
              <p class="lead">Use your current password, then choose a new one.</p>
              <form id="passwordForm">
                <div class="form-row">
                  <label for="currentPassword">Current password</label>
                  <div class="pass-wrap">
                    <input class="form-control" id="currentPassword" type="password" autocomplete="current-password">
                    <button class="icon-button js-reveal" type="button" data-target="currentPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                  </div>
                </div>
                <div class="form-row">
                  <label for="newPassword">New password</label>
                  <div class="pass-wrap">
                    <input class="form-control" id="newPassword" type="password" autocomplete="new-password">
                    <button class="icon-button js-reveal" type="button" data-target="newPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                  </div>
                </div>
                <div class="form-row">
                  <label for="confirmPassword">Confirm new password</label>
                  <input class="form-control" id="confirmPassword" type="password" autocomplete="new-password">
                </div>
                <p class="field-error" id="passwordError" hidden></p>
                <button class="button button-primary" type="submit">Update password</button>
              </form>
            </section>
            <section class="settings-panel" data-panel="privacy" hidden>
              <h2>Privacy</h2>
              <p class="lead">These choices are stored on your account.</p>
              <div class="pref-row"><div><strong>Private account</strong><p>Only approved followers can see your posts.</p></div><button class="switch" type="button" role="switch" aria-checked="<?= (int) $me['is_private'] === 1 ? 'true' : 'false' ?>" data-pref="private" aria-label="Private account"></button></div>
              <div class="pref-row"><div><strong>Activity status</strong><p>Show when you are active in messages.</p></div><button class="switch" type="button" role="switch" aria-checked="<?= (int) $prefs['activity_status'] === 1 ? 'true' : 'false' ?>" data-pref="activity" aria-label="Activity status"></button></div>
              <div class="form-row" style="margin-top:18px">
                <label for="messagePref">Who can message you</label>
                <select class="form-select" id="messagePref">
                  <option value="following"<?= $prefs['message_pref'] === 'following' ? ' selected' : '' ?>>People you follow</option>
                  <option value="everyone"<?= $prefs['message_pref'] === 'everyone' ? ' selected' : '' ?>>Everyone</option>
                  <option value="none"<?= $prefs['message_pref'] === 'none' ? ' selected' : '' ?>>No one</option>
                </select>
              </div>
            </section>
            <section class="settings-panel" data-panel="notifications" hidden>
              <h2>Notifications</h2>
              <p class="lead">Choose what gets saved to your notifications.</p>
              <div class="pref-row"><div><strong>Likes</strong><p>When someone likes a post.</p></div><button class="switch" type="button" role="switch" aria-checked="<?= (int) $prefs['notify_likes'] === 1 ? 'true' : 'false' ?>" data-pref="likes" aria-label="Like notifications"></button></div>
              <div class="pref-row"><div><strong>Comments</strong><p>When someone comments or mentions you.</p></div><button class="switch" type="button" role="switch" aria-checked="<?= (int) $prefs['notify_comments'] === 1 ? 'true' : 'false' ?>" data-pref="comments" aria-label="Comment notifications"></button></div>
              <div class="pref-row"><div><strong>New followers</strong><p>When someone follows you.</p></div><button class="switch" type="button" role="switch" aria-checked="<?= (int) $prefs['notify_follows'] === 1 ? 'true' : 'false' ?>" data-pref="follows" aria-label="Follower notifications"></button></div>
              <div class="pref-row"><div><strong>Messages</strong><p>When you receive a message.</p></div><button class="switch" type="button" role="switch" aria-checked="<?= (int) $prefs['notify_messages'] === 1 ? 'true' : 'false' ?>" data-pref="messages" aria-label="Message notifications"></button></div>
            </section>
            <section class="settings-panel" data-panel="account" hidden>
              <h2>Account preferences</h2>
              <p class="lead">The interface stays in English. Your language choice is saved with the account.</p>
              <div class="form-row">
                <label for="langPref">Language</label>
                <select class="form-select" id="langPref">
                  <?php foreach (['en' => 'English', 'es' => 'Español', 'fr' => 'Français', 'pt' => 'Português'] as $code => $label): ?>
                    <option value="<?= e($code) ?>"<?= $prefs['language'] === $code ? ' selected' : '' ?>><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-row">
                <label for="accountEmail">Email</label>
                <input class="form-control" id="accountEmail" value="<?= e($me['email']) ?>" readonly>
                <span class="hint">Change it from Edit profile.</span>
              </div>
            </section>
            <section class="settings-panel" data-panel="blocked" hidden>
              <h2>Blocked accounts</h2>
              <p class="lead">Unblock lets someone find you and message you again, if your privacy allows it.</p>
              <div id="blockedList"></div>
            </section>
            <section class="settings-panel" data-panel="logout" hidden>
              <h2>Log out</h2>
              <p class="lead">This ends the session on this browser.</p>
              <a class="button button-primary" href="logout.php">Log out</a>
            </section>
          </div>
        </div>
      </main>
<?php layout_end(['assets/js/app.js']); ?>
