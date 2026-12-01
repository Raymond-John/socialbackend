<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';

if (!db_installed()) {
    json_out(['ok' => false, 'error' => 'The database is not installed yet.'], 500);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) {
    json_out(['ok' => false, 'error' => 'The request could not be verified.'], 400);
}

$action = $_POST['action'] ?? '';
$me = current_user();

function require_api_user(): array
{
    $user = current_user();
    if (!$user) {
        json_out(['ok' => false, 'error' => 'Log in to do that.'], 401);
    }
    return $user;
}

function post_or_404(int $id): array
{
    $stmt = db()->prepare('SELECT p.*, u.username, u.suspended FROM posts p JOIN users u ON u.id = p.user_id WHERE p.id = ?');
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    if (!$post || (int) $post['hidden'] === 1) {
        json_out(['ok' => false, 'error' => 'That post is not available.'], 404);
    }
    return $post;
}

switch ($action) {
    case 'like':
        $me = require_api_user();
        $post = post_or_404((int) ($_POST['post_id'] ?? 0));
        $on = ($_POST['on'] ?? '1') === '1';
        if ($on) {
            $insert = db()->prepare('INSERT IGNORE INTO likes (user_id, post_id, created_at) VALUES (?, ?, NOW())');
            $insert->execute([(int) $me['id'], (int) $post['id']]);
            if ($insert->rowCount() > 0) {
                notify((int) $post['user_id'], (int) $me['id'], 'like', (int) $post['id'], 'liked your photo.');
            }
        } else {
            db()->prepare('DELETE FROM likes WHERE user_id = ? AND post_id = ?')
                ->execute([(int) $me['id'], (int) $post['id']]);
        }
        $count = db()->prepare('SELECT COUNT(*) FROM likes WHERE post_id = ?');
        $count->execute([(int) $post['id']]);
        json_out(['ok' => true, 'on' => $on, 'base' => (int) $post['like_base'] + (int) $count->fetchColumn() - ($on ? 1 : 0)]);
        break;

    case 'post_likes':
        $me = require_api_user();
        $post = post_or_404((int) ($_POST['post_id'] ?? 0));
        if ((int) $post['user_id'] !== (int) $me['id']) {
            json_out(['ok' => false, 'error' => 'Only the owner can see who liked this.'], 403);
        }
        $stmt = db()->prepare('SELECT u.username, u.full_name, u.avatar
            FROM likes l
            JOIN users u ON u.id = l.user_id
            WHERE l.post_id = ? AND u.suspended = 0 AND u.is_admin = 0
            ORDER BY l.created_at DESC
            LIMIT 100');
        $stmt->execute([(int) $post['id']]);
        $people = [];
        foreach ($stmt->fetchAll() as $row) {
            $people[] = [
                'username' => $row['username'],
                'name' => $row['full_name'],
                'avatar' => $row['avatar'],
            ];
        }
        json_out(['ok' => true, 'people' => $people]);
        break;

    case 'save':
        $me = require_api_user();
        $post = post_or_404((int) ($_POST['post_id'] ?? 0));
        $on = ($_POST['on'] ?? '1') === '1';
        if ($on) {
            db()->prepare('INSERT IGNORE INTO saves (user_id, post_id, created_at) VALUES (?, ?, NOW())')
                ->execute([(int) $me['id'], (int) $post['id']]);
        } else {
            db()->prepare('DELETE FROM saves WHERE user_id = ? AND post_id = ?')
                ->execute([(int) $me['id'], (int) $post['id']]);
        }
        $src = $post['media_type'] === 'video' ? ($post['poster'] ?: $post['media']) : $post['media'];
        json_out(['ok' => true, 'on' => $on, 'item' => [
            'id' => (string) $post['id'],
            'src' => $src,
            'user' => $post['username'],
            'caption' => $post['caption'],
        ]]);
        break;

    case 'follow':
        $me = require_api_user();
        $target = find_user(trim($_POST['username'] ?? ''));
        if (!$target || (int) $target['is_admin'] === 1) {
            json_out(['ok' => false, 'error' => 'That account was not found.'], 404);
        }
        if ((int) $target['id'] === (int) $me['id']) {
            json_out(['ok' => false, 'error' => 'You cannot follow yourself.']);
        }
        if ((int) $target['suspended'] === 1) {
            json_out(['ok' => false, 'error' => 'This account is paused.']);
        }
        if (is_blocked((int) $me['id'], (int) $target['id'])) {
            json_out(['ok' => false, 'error' => 'You cannot follow this account.']);
        }
        $on = ($_POST['on'] ?? '1') === '1';
        if (!$on) {
            db()->prepare('DELETE FROM follows WHERE follower_id = ? AND following_id = ?')
                ->execute([(int) $me['id'], (int) $target['id']]);
            json_out(['ok' => true, 'state' => 'none', 'message' => 'Unfollowed @' . $target['username']]);
        }
        $existing = db()->prepare('SELECT status FROM follows WHERE follower_id = ? AND following_id = ?');
        $existing->execute([(int) $me['id'], (int) $target['id']]);
        $status = $existing->fetchColumn();
        if ($status === 'accepted') {
            json_out(['ok' => true, 'state' => 'following', 'message' => 'Following @' . $target['username']]);
        }
        if ($status === 'pending') {
            json_out(['ok' => true, 'state' => 'requested', 'message' => 'Request already sent']);
        }
        $next = (int) $target['is_private'] === 1 ? 'pending' : 'accepted';
        db()->prepare('INSERT INTO follows (follower_id, following_id, status, is_seed, created_at) VALUES (?, ?, ?, 0, NOW())')
            ->execute([(int) $me['id'], (int) $target['id'], $next]);
        if ($next === 'accepted') {
            notify((int) $target['id'], (int) $me['id'], 'follow', null, 'started following you.');
            json_out(['ok' => true, 'state' => 'following', 'message' => 'Following @' . $target['username']]);
        }
        json_out(['ok' => true, 'state' => 'requested', 'message' => 'Follow request sent']);
        break;

    case 'follow_request':
        $me = require_api_user();
        $id = (int) ($_POST['id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $row = db()->prepare("SELECT * FROM follows WHERE follower_id = ? AND following_id = ? AND status = 'pending'");
        $row->execute([$id, (int) $me['id']]);
        $follow = $row->fetch();
        if (!$follow) {
            json_out(['ok' => false, 'error' => 'That request is no longer waiting.'], 404);
        }
        if ($decision === 'accepted') {
            db()->prepare("UPDATE follows SET status = 'accepted' WHERE follower_id = ? AND following_id = ?")
                ->execute([$id, (int) $me['id']]);
            notify($id, (int) $me['id'], 'follow', null, 'accepted your follow request.');
            json_out(['ok' => true]);
        }
        db()->prepare('DELETE FROM follows WHERE follower_id = ? AND following_id = ?')
            ->execute([$id, (int) $me['id']]);
        json_out(['ok' => true]);
        break;

    case 'comments':
        require_api_user();
        $post = post_or_404((int) ($_POST['post_id'] ?? 0));
        $stmt = db()->prepare('SELECT c.id, c.parent_id, c.body, c.created_at, u.username, u.avatar FROM comments c JOIN users u ON u.id = c.user_id WHERE c.post_id = ? AND c.removed = 0 ORDER BY c.id');
        $stmt->execute([(int) $post['id']]);
        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'parent' => (int) $row['parent_id'],
                'user' => $row['username'],
                'avatar' => $row['avatar'],
                'text' => $row['body'],
                'time' => time_ago($row['created_at']),
            ];
        }
        json_out(['ok' => true, 'comments' => $list]);
        break;

    case 'comment':
        $me = require_api_user();
        $post = post_or_404((int) ($_POST['post_id'] ?? 0));
        $text = trim($_POST['text'] ?? '');
        if ($text === '' || strlen($text) > 500) {
            json_out(['ok' => false, 'error' => 'Write a comment under 500 characters.']);
        }
        $parentId = (int) ($_POST['parent_id'] ?? 0);
        $parentUser = 0;
        if ($parentId > 0) {
            $parent = db()->prepare('SELECT id, parent_id, user_id FROM comments WHERE id = ? AND post_id = ? AND removed = 0');
            $parent->execute([$parentId, (int) $post['id']]);
            $parentRow = $parent->fetch();
            if (!$parentRow) {
                json_out(['ok' => false, 'error' => 'That comment is no longer there.']);
            }
            if ((int) $parentRow['parent_id'] > 0) {
                $parentId = (int) $parentRow['parent_id'];
            }
            $parentUser = (int) $parentRow['user_id'];
        }
        db()->prepare('INSERT INTO comments (post_id, user_id, parent_id, body, is_seed, created_at) VALUES (?, ?, ?, ?, 0, NOW())')
            ->execute([(int) $post['id'], (int) $me['id'], $parentId > 0 ? $parentId : null, $text]);
        $commentId = (int) db()->lastInsertId();
        if ($parentUser > 0) {
            notify($parentUser, (int) $me['id'], 'comment', (int) $post['id'], 'replied: "' . mb_substr($text, 0, 140) . '"');
        }
        if ((int) $post['user_id'] !== $parentUser) {
            notify((int) $post['user_id'], (int) $me['id'], 'comment', (int) $post['id'], 'commented: "' . mb_substr($text, 0, 140) . '"');
        }
        if (preg_match_all('/@([a-z0-9._]{3,30})/i', $text, $mentions)) {
            foreach (array_unique($mentions[1]) as $name) {
                $mentioned = find_user(strtolower($name));
                if ($mentioned) {
                    notify((int) $mentioned['id'], (int) $me['id'], 'mention', (int) $post['id'], 'mentioned you in a comment.');
                }
            }
        }
        json_out(['ok' => true, 'comment' => [
            'id' => $commentId,
            'parent' => $parentId,
            'user' => $me['username'],
            'avatar' => $me['avatar'],
            'text' => $text,
            'time' => 'Just now',
        ]]);
        break;

    case 'create_post':
        $me = require_api_user();
        $files = uploaded_files('files');
        if (!$files) {
            $files = uploaded_files('file');
        }
        if (!$files) {
            json_out(['ok' => false, 'error' => 'Choose a photo or video.']);
        }
        if (count($files) > 10) {
            json_out(['ok' => false, 'error' => 'You can add up to 10 photos and videos.']);
        }
        $saved = [];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        foreach ($files as $file) {
            $mime = $finfo->file($file['tmp_name'] ?? '') ?: '';
            $max = str_starts_with($mime, 'video/') ? MAX_VIDEO_BYTES : MAX_IMAGE_BYTES;
            [$path, $error] = save_upload($file, media_mimes(), $max);
            if ($error) {
                json_out(['ok' => false, 'error' => $error]);
            }
            $saved[] = ['path' => $path, 'type' => str_starts_with($mime, 'video/') ? 'video' : 'image'];
        }
        $caption = trim($_POST['caption'] ?? '');
        $tags = trim($_POST['tags'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $type = $saved[0]['type'];
        $tagText = '';
        if ($tags !== '') {
            $bits = preg_split('/[\s,]+/', $tags, -1, PREG_SPLIT_NO_EMPTY);
            $clean = [];
            foreach ($bits as $bit) {
                $bit = ltrim($bit, '#');
                if ($bit !== '') {
                    $clean[] = '#' . $bit;
                }
            }
            $tagText = implode(' ', $clean);
        }
        $onlyVideo = count($saved) === 1 && $type === 'video';
        db()->prepare('INSERT INTO posts (user_id, caption, location, media, poster, media_type, category, show_feed, show_reel, show_grid, is_seed, tags, created_at) VALUES (?, ?, ?, ?, ?, ?, "design", 1, ?, 1, 0, ?, NOW())')
            ->execute([
                (int) $me['id'],
                $caption,
                $location,
                $saved[0]['path'],
                $type === 'video' ? '' : null,
                $type,
                $onlyVideo ? 1 : 0,
                $tagText,
            ]);
        $id = (int) db()->lastInsertId();
        $slideInsert = db()->prepare('INSERT INTO post_media (post_id, media, poster, media_type, sort_order) VALUES (?, ?, ?, ?, ?)');
        $slides = [];
        foreach ($saved as $index => $item) {
            $slideInsert->execute([$id, $item['path'], $item['type'] === 'video' ? '' : null, $item['type'], $index]);
            $slides[] = ['type' => $item['type'], 'src' => $item['path'], 'poster' => ''];
        }
        $full = trim($caption . ($tagText !== '' ? ' ' . $tagText : ''));
        json_out(['ok' => true, 'post' => [
            'id' => (string) $id,
            'user' => $me['username'],
            'name' => $me['full_name'],
            'avatar' => $me['avatar'],
            'location' => $location,
            'caption' => $full,
            'type' => $type,
            'src' => $saved[0]['path'],
            'slides' => $slides,
            'time' => 'Just now',
            'owner' => true,
        ]]);
        break;

    case 'delete_post':
        $me = require_api_user();
        $id = (int) ($_POST['post_id'] ?? 0);
        $stmt = db()->prepare('SELECT * FROM posts WHERE id = ?');
        $stmt->execute([$id]);
        $post = $stmt->fetch();
        if (!$post || ((int) $post['user_id'] !== (int) $me['id'] && (int) $me['is_admin'] !== 1)) {
            json_out(['ok' => false, 'error' => 'You cannot delete that post.'], 403);
        }
        foreach (['likes', 'saves', 'comments', 'post_tags', 'post_media', 'notifications'] as $table) {
            $column = $table === 'notifications' ? 'post_id' : 'post_id';
            db()->prepare("DELETE FROM {$table} WHERE {$column} = ?")->execute([$id]);
        }
        db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
        json_out(['ok' => true]);
        break;

    case 'share':
        $me = require_api_user();
        $post = post_or_404((int) ($_POST['post_id'] ?? 0));
        $target = find_user(trim($_POST['username'] ?? ''));
        if (!$target) {
            json_out(['ok' => false, 'error' => 'That account was not found.'], 404);
        }
        $blocked = can_message($me, $target);
        if ($blocked) {
            json_out(['ok' => false, 'error' => $blocked]);
        }
        $conversation = conversation_between((int) $me['id'], (int) $target['id'], true);
        $link = 'post.php?id=' . (int) $post['id'];
        db()->prepare('INSERT INTO messages (conversation_id, sender_id, body, is_seed, created_at) VALUES (?, ?, ?, 0, NOW())')
            ->execute([(int) $conversation['id'], (int) $me['id'], 'Shared a post with you: ' . $link]);
        db()->prepare('UPDATE conversations SET updated_at = NOW() WHERE id = ?')->execute([(int) $conversation['id']]);
        notify((int) $target['id'], (int) $me['id'], 'message', (int) $post['id'], 'sent you a post.');
        json_out(['ok' => true]);
        break;

    case 'update_profile':
        $me = require_api_user();
        $name = trim($_POST['name'] ?? '');
        $username = strtolower(trim($_POST['username'] ?? ''));
        $email = trim($_POST['email'] ?? '');
        $website = trim($_POST['website'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        if ($name === '' || strlen($name) > 100) {
            json_out(['ok' => false, 'error' => 'Enter your name.']);
        }
        if (!preg_match('/^[a-z0-9._]{3,30}$/', $username)) {
            json_out(['ok' => false, 'error' => 'Usernames use 3 to 30 letters, numbers, dots, or underscores.']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_out(['ok' => false, 'error' => 'Enter a valid email address.']);
        }
        if (strlen($bio) > 150) {
            json_out(['ok' => false, 'error' => 'Keep the bio under 150 characters.']);
        }
        $taken = db()->prepare('SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ?');
        $taken->execute([$username, $email, (int) $me['id']]);
        if ($taken->fetch()) {
            json_out(['ok' => false, 'error' => 'That username or email is already in use.']);
        }
        $avatar = $me['avatar'];
        if (!empty($_FILES['avatar']['name'])) {
            [$path, $error] = save_upload($_FILES['avatar'], image_mimes(), MAX_IMAGE_BYTES);
            if ($error) {
                json_out(['ok' => false, 'error' => $error]);
            }
            $avatar = $path;
        }
        db()->prepare('UPDATE users SET full_name = ?, username = ?, email = ?, website = ?, bio = ?, avatar = ? WHERE id = ?')
            ->execute([$name, $username, $email, $website, $bio, $avatar, (int) $me['id']]);
        json_out(['ok' => true]);
        break;

    case 'change_password':
        $me = require_api_user();
        $current = $_POST['current'] ?? '';
        $next = $_POST['next'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        if (!password_verify($current, $me['password_hash'])) {
            json_out(['ok' => false, 'error' => 'The current password does not match.']);
        }
        if (strlen($next) < 8) {
            json_out(['ok' => false, 'error' => 'Use a new password with at least 8 characters.']);
        }
        if ($next !== $confirm) {
            json_out(['ok' => false, 'error' => 'The new passwords do not match.']);
        }
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($next, PASSWORD_DEFAULT), (int) $me['id']]);
        json_out(['ok' => true]);
        break;

    case 'prefs':
        $me = require_api_user();
        $key = $_POST['key'] ?? '';
        $value = $_POST['value'] ?? '0';
        $on = $value === '1' || $value === 'true' ? 1 : 0;
        $map = [
            'activity' => 'activity_status',
            'likes' => 'notify_likes',
            'comments' => 'notify_comments',
            'follows' => 'notify_follows',
            'messages' => 'notify_messages',
        ];
        if ($key === 'private') {
            db()->prepare('UPDATE users SET is_private = ? WHERE id = ?')->execute([$on, (int) $me['id']]);
            json_out(['ok' => true]);
        }
        if ($key === 'language') {
            $lang = $_POST['value'] ?? 'en';
            if (!in_array($lang, ['en', 'es', 'fr', 'pt'], true)) {
                $lang = 'en';
            }
            db()->prepare('UPDATE user_prefs SET language = ? WHERE user_id = ?')->execute([$lang, (int) $me['id']]);
            json_out(['ok' => true]);
        }
        if ($key === 'message_pref') {
            $pref = $_POST['value'] ?? 'following';
            if (!in_array($pref, ['following', 'everyone', 'none'], true)) {
                $pref = 'following';
            }
            db()->prepare('UPDATE user_prefs SET message_pref = ? WHERE user_id = ?')->execute([$pref, (int) $me['id']]);
            json_out(['ok' => true]);
        }
        if (!isset($map[$key])) {
            json_out(['ok' => false, 'error' => 'Unknown preference.']);
        }
        db()->prepare('UPDATE user_prefs SET ' . $map[$key] . ' = ? WHERE user_id = ?')->execute([$on, (int) $me['id']]);
        json_out(['ok' => true]);
        break;

    case 'unblock':
        $me = require_api_user();
        $target = find_user(trim($_POST['username'] ?? ''));
        if (!$target) {
            json_out(['ok' => false, 'error' => 'That account was not found.']);
        }
        db()->prepare('DELETE FROM blocks WHERE blocker_id = ? AND blocked_id = ?')
            ->execute([(int) $me['id'], (int) $target['id']]);
        json_out(['ok' => true]);
        break;

    case 'story':
        $me = require_api_user();
        if (empty($_FILES['file']['name'])) {
            json_out(['ok' => false, 'error' => 'Choose a photo.']);
        }
        [$path, $error] = save_upload($_FILES['file'], image_mimes(), MAX_IMAGE_BYTES);
        if ($error) {
            json_out(['ok' => false, 'error' => $error]);
        }
        $existing = db()->prepare('SELECT id FROM stories WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY) ORDER BY id DESC LIMIT 1');
        $existing->execute([(int) $me['id']]);
        $storyId = (int) $existing->fetchColumn();
        if (!$storyId) {
            db()->prepare('INSERT INTO stories (user_id, is_seed, created_at) VALUES (?, 0, NOW())')->execute([(int) $me['id']]);
            $storyId = (int) db()->lastInsertId();
        }
        $sort = db()->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM story_slides WHERE story_id = ?');
        $sort->execute([$storyId]);
        db()->prepare('INSERT INTO story_slides (story_id, media, caption, sort_order) VALUES (?, ?, ?, ?)')
            ->execute([$storyId, $path, 'Your story', (int) $sort->fetchColumn()]);
        json_out(['ok' => true, 'src' => $path]);
        break;

    case 'message_send':
        $me = require_api_user();
        $target = find_user(trim($_POST['username'] ?? ''));
        if (!$target) {
            json_out(['ok' => false, 'error' => 'That account was not found.'], 404);
        }
        $reason = can_message($me, $target);
        if ($reason) {
            json_out(['ok' => false, 'error' => $reason]);
        }
        $text = trim($_POST['text'] ?? '');
        $image = null;
        if (!empty($_FILES['image']['name'])) {
            [$image, $error] = save_upload($_FILES['image'], image_mimes(), MAX_IMAGE_BYTES);
            if ($error) {
                json_out(['ok' => false, 'error' => $error]);
            }
        }
        if ($text === '' && !$image) {
            json_out(['ok' => false, 'error' => 'Write a message first.']);
        }
        $conversation = conversation_between((int) $me['id'], (int) $target['id'], true);
        if ($conversation['request_status'] === 'pending' && (int) $conversation['user_low'] !== (int) $me['id'] && (int) $conversation['user_high'] !== (int) $me['id']) {
            json_out(['ok' => false, 'error' => 'Accept the request before you reply.']);
        }
        if ($conversation['request_status'] === 'declined') {
            json_out(['ok' => false, 'error' => 'This request was deleted.']);
        }
        db()->prepare('INSERT INTO messages (conversation_id, sender_id, body, image, is_seed, created_at) VALUES (?, ?, ?, ?, 0, NOW())')
            ->execute([(int) $conversation['id'], (int) $me['id'], $text, $image]);
        db()->prepare('UPDATE conversations SET updated_at = NOW(), request_status = IF(request_status = "pending", "pending", "accepted") WHERE id = ?')
            ->execute([(int) $conversation['id']]);
        notify((int) $target['id'], (int) $me['id'], 'message', null, 'sent you a message.');
        json_out(['ok' => true, 'message' => [
            'from' => 'me',
            'text' => $text,
            'image' => $image,
            'time' => message_stamp(date('Y-m-d H:i:s')),
        ]]);
        break;

    case 'message_read':
        $me = require_api_user();
        $target = find_user(trim($_POST['username'] ?? ''));
        if (!$target) {
            json_out(['ok' => true]);
        }
        $conversation = conversation_between((int) $me['id'], (int) $target['id'], false);
        if ($conversation) {
            db()->prepare('UPDATE messages SET read_at = NOW() WHERE conversation_id = ? AND sender_id <> ? AND read_at IS NULL')
                ->execute([(int) $conversation['id'], (int) $me['id']]);
        }
        json_out(['ok' => true]);
        break;

    case 'message_clear':
        $me = require_api_user();
        $target = find_user(trim($_POST['username'] ?? ''));
        if (!$target) {
            json_out(['ok' => false, 'error' => 'That account was not found.']);
        }
        $conversation = conversation_between((int) $me['id'], (int) $target['id'], false);
        if ($conversation) {
            db()->prepare('DELETE FROM messages WHERE conversation_id = ?')->execute([(int) $conversation['id']]);
        }
        json_out(['ok' => true]);
        break;

    case 'message_request':
        $me = require_api_user();
        $target = find_user(trim($_POST['username'] ?? ''));
        if (!$target) {
            json_out(['ok' => false, 'error' => 'That account was not found.']);
        }
        $conversation = conversation_between((int) $me['id'], (int) $target['id'], false);
        if (!$conversation) {
            json_out(['ok' => false, 'error' => 'That request is gone.']);
        }
        if (($_POST['decision'] ?? '') === 'accepted') {
            db()->prepare("UPDATE conversations SET is_request = 0, request_status = 'accepted', updated_at = NOW() WHERE id = ?")
                ->execute([(int) $conversation['id']]);
            json_out(['ok' => true]);
        }
        db()->prepare('DELETE FROM messages WHERE conversation_id = ?')->execute([(int) $conversation['id']]);
        db()->prepare('DELETE FROM conversations WHERE id = ?')->execute([(int) $conversation['id']]);
        json_out(['ok' => true]);
        break;

    case 'highlight':
        $me = require_api_user();
        $title = trim($_POST['title'] ?? '');
        $title = preg_replace('/\s+/', ' ', $title);
        if ($title === '' || mb_strlen($title) > 24) {
            json_out(['ok' => false, 'error' => 'Name the highlight in 24 characters or fewer.']);
        }
        $count = db()->prepare('SELECT COUNT(*) FROM highlights WHERE user_id = ?');
        $count->execute([(int) $me['id']]);
        if ((int) $count->fetchColumn() >= 12) {
            json_out(['ok' => false, 'error' => 'You can keep up to 12 highlights.']);
        }
        [$path, $error] = save_upload($_FILES['file'] ?? [], image_mimes(), MAX_IMAGE_BYTES);
        if ($error) {
            json_out(['ok' => false, 'error' => $error]);
        }
        db()->prepare('INSERT INTO highlights (user_id, title, media, created_at) VALUES (?, ?, ?, NOW())')
            ->execute([(int) $me['id'], $title, $path]);
        json_out(['ok' => true, 'highlight' => [
            'id' => (int) db()->lastInsertId(),
            'title' => $title,
            'src' => $path,
        ]]);
        break;

    case 'highlight_delete':
        $me = require_api_user();
        $id = (int) ($_POST['id'] ?? 0);
        $row = db()->prepare('SELECT id FROM highlights WHERE id = ? AND user_id = ?');
        $row->execute([$id, (int) $me['id']]);
        if (!$row->fetch()) {
            json_out(['ok' => false, 'error' => 'That highlight is not yours.'], 404);
        }
        db()->prepare('DELETE FROM highlights WHERE id = ? AND user_id = ?')->execute([$id, (int) $me['id']]);
        json_out(['ok' => true]);
        break;

    case 'read_notification':
        $me = require_api_user();
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')
            ->execute([(int) ($_POST['id'] ?? 0), (int) $me['id']]);
        json_out(['ok' => true]);
        break;

    default:
        json_out(['ok' => false, 'error' => 'Unknown action.'], 404);
}
