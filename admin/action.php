<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_installed();
$me = require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) {
    flash('The form expired. Try that again.');
    admin_back();
}

$action = $_POST['action'] ?? '';
$id = (int) ($_POST['id'] ?? 0);

switch ($action) {
    case 'hide':
        db()->prepare('UPDATE posts SET hidden = IF(hidden = 1, 0, 1) WHERE id = ?')->execute([$id]);
        audit((int) $me['id'], 'Toggled visibility for post ' . $id);
        flash('Post visibility updated.');
        break;
    case 'feature':
        db()->prepare('UPDATE posts SET featured = IF(featured = 1, 0, 1) WHERE id = ?')->execute([$id]);
        audit((int) $me['id'], 'Toggled feature for post ' . $id);
        flash('Featured posts updated.');
        break;
    case 'caption':
        $caption = trim($_POST['caption'] ?? '');
        db()->prepare('UPDATE posts SET caption = ? WHERE id = ?')->execute([mb_substr($caption, 0, 2000), $id]);
        audit((int) $me['id'], 'Edited the caption on post ' . $id);
        flash('Caption saved.');
        break;
    case 'delete-post':
        foreach (['likes', 'saves', 'comments', 'post_tags', 'post_media', 'notifications'] as $table) {
            db()->prepare("DELETE FROM {$table} WHERE post_id = ?")->execute([$id]);
        }
        db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
        audit((int) $me['id'], 'Deleted post ' . $id);
        flash('Post deleted.');
        break;
    case 'remove-comment':
        db()->prepare('UPDATE comments SET removed = 1 WHERE id = ?')->execute([$id]);
        audit((int) $me['id'], 'Removed comment ' . $id);
        flash('Comment removed.');
        break;
    case 'verify':
        db()->prepare('UPDATE users SET verified = IF(verified = 1, 0, 1) WHERE id = ? AND is_admin = 0')->execute([$id]);
        audit((int) $me['id'], 'Toggled verification for user ' . $id);
        flash('Account badge updated.');
        break;
    case 'suspend':
        if ($id === (int) $me['id']) {
            flash('You cannot pause your own studio account.');
            break;
        }
        db()->prepare('UPDATE users SET suspended = IF(suspended = 1, 0, 1) WHERE id = ? AND is_admin = 0')->execute([$id]);
        audit((int) $me['id'], 'Toggled pause for user ' . $id);
        flash('Account standing updated.');
        break;
    case 'report':
        $status = $_POST['status'] ?? 'open';
        if (!in_array($status, ['open', 'resolved', 'dismissed'], true)) {
            $status = 'open';
        }
        db()->prepare('UPDATE reports SET status = ? WHERE id = ?')->execute([$status, $id]);
        audit((int) $me['id'], 'Marked report ' . $id . ' ' . $status);
        flash('Report updated.');
        break;
    case 'announcement':
        $text = mb_substr(trim($_POST['announcement'] ?? ''), 0, 140);
        db()->prepare('UPDATE site_settings SET announcement = ? WHERE id = 1')->execute([$text]);
        audit((int) $me['id'], $text === '' ? 'Cleared the announcement' : 'Saved an announcement');
        flash('Announcement saved.');
        break;
    case 'maintenance':
        db()->prepare('UPDATE site_settings SET maintenance = IF(maintenance = 1, 0, 1) WHERE id = 1')->execute();
        audit((int) $me['id'], 'Toggled site pause');
        flash('Site status updated.');
        break;
    case 'signups':
        db()->prepare('UPDATE site_settings SET signups = IF(signups = 1, 0, 1) WHERE id = 1')->execute();
        audit((int) $me['id'], 'Toggled new accounts');
        flash('Signup setting updated.');
        break;
    case 'reset':
        db()->exec("UPDATE site_settings SET announcement = '', maintenance = 0, signups = 1 WHERE id = 1");
        db()->exec('UPDATE posts SET hidden = 0, featured = 0');
        db()->exec('UPDATE users SET suspended = 0 WHERE is_admin = 0');
        db()->exec('UPDATE comments SET removed = 0');
        db()->exec("UPDATE reports SET status = 'open' WHERE is_seed = 1");
        db()->exec('DELETE FROM audit_log');
        audit((int) $me['id'], 'Reset studio controls');
        flash('Studio controls were reset.');
        break;
    case 'clear':
        db()->exec('DELETE FROM likes');
        db()->exec('DELETE FROM saves');
        db()->exec('DELETE FROM comments WHERE is_seed = 0');
        db()->exec('DELETE FROM messages WHERE is_seed = 0');
        db()->exec('DELETE FROM follows WHERE is_seed = 0');
        db()->exec('DELETE FROM notifications WHERE is_seed = 0');
        db()->exec('DELETE FROM story_slides WHERE story_id IN (SELECT id FROM (SELECT id FROM stories WHERE is_seed = 0) seed_stories)');
        db()->exec('DELETE FROM stories WHERE is_seed = 0');
        $ids = db()->query('SELECT id FROM posts WHERE is_seed = 0')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $postId) {
            foreach (['likes', 'saves', 'comments', 'post_tags', 'post_media', 'notifications'] as $table) {
                db()->prepare("DELETE FROM {$table} WHERE post_id = ?")->execute([(int) $postId]);
            }
        }
        db()->exec('DELETE FROM posts WHERE is_seed = 0');
        audit((int) $me['id'], 'Cleared member activity');
        flash('Member activity was cleared. Starter posts and messages remain.');
        break;
    default:
        flash('That action is not available.');
}

admin_back();
