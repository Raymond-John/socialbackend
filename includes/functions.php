<?php

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function in_admin(): bool
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return strpos($script, '/admin/') !== false;
}

function prefix(): string
{
    return in_admin() ? '../' : '';
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function safe_next(?string $next, string $fallback = 'index.php'): string
{
    $next = trim((string) $next);
    if ($next === '' || preg_match('#^(https?:)?//#i', $next) || strpos($next, '..') !== false || strpos($next, "\n") !== false) {
        return $fallback;
    }
    if (!preg_match('#^[A-Za-z0-9_./?=&%+-]+$#', $next)) {
        return $fallback;
    }
    return $next;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ?? '';
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

function flash(?string $message = null): string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return $message;
    }
    $saved = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    return $saved;
}

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $id = $_SESSION['user_id'] ?? null;
    if (!$id || !db_installed()) {
        return $user = null;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([(int) $id]);
    $row = $stmt->fetch();
    if (!$row || (int) $row['suspended'] === 1) {
        unset($_SESSION['user_id']);
        return $user = null;
    }
    return $user = $row;
}

function refresh_user(): ?array
{
    // current_user caches; bump the session id read by logging in again.
    return current_user();
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        $self = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        $next = $self . ($qs !== '' ? '?' . $qs : '');
        redirect(prefix() . 'login.php?next=' . urlencode($next));
    }
    guard_maintenance($user);
    return $user;
}

function require_admin(): array
{
    $user = current_user();
    if (!$user || (int) $user['is_admin'] !== 1) {
        redirect('login.php');
    }
    return $user;
}

function require_installed(): void
{
    if (!db_installed()) {
        $target = prefix() . 'install.php';
        redirect($target);
    }
}

function site_settings(): array
{
    $row = db()->query('SELECT * FROM site_settings WHERE id = 1')->fetch();
    if (!$row) {
        return ['announcement' => '', 'maintenance' => 0, 'signups' => 1];
    }
    return $row;
}

function guard_maintenance(array $user): void
{
    $settings = site_settings();
    if ((int) $settings['maintenance'] === 1 && (int) $user['is_admin'] !== 1) {
        $studio = prefix() . 'admin/login.php';
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>SOCIAL is paused</title>';
        echo '<link rel="stylesheet" href="' . e(prefix()) . 'assets/css/style.css"></head><body>';
        echo '<div class="maintenance"><div class="maintenance-card"><img src="' . e(prefix()) . 'assets/icons/logo.svg" alt="" width="32" height="32">';
        echo '<h1>SOCIAL is paused</h1><p>The studio has taken the site offline for a moment.</p>';
        echo '<a href="' . e($studio) . '">Open the studio</a></div></div></body></html>';
        exit;
    }
}

function format_count($n): string
{
    $n = (int) $n;
    if ($n >= 1000000) {
        return rtrim(rtrim(number_format($n / 1000000, 1), '0'), '.') . 'm';
    }
    if ($n >= 10000) {
        return rtrim(rtrim(number_format($n / 1000, 1), '0'), '.') . 'k';
    }
    return number_format($n);
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $then = strtotime($datetime);
    if (!$then) {
        return '';
    }
    $diff = time() - $then;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $m = (int) floor($diff / 60);
        return $m . ' minute' . ($m === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 86400) {
        $h = (int) floor($diff / 3600);
        return $h . ' hour' . ($h === 1 ? '' : 's') . ' ago';
    }
    if ($diff < 604800) {
        $d = (int) floor($diff / 86400);
        return $d . ' day' . ($d === 1 ? '' : 's') . ' ago';
    }
    return date('M j', $then);
}

function message_stamp(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $then = strtotime($datetime);
    if (!$then) {
        return '';
    }
    if (date('Y-m-d', $then) === date('Y-m-d')) {
        return date('g:i A', $then);
    }
    if ($then > strtotime('-6 days')) {
        return date('D', $then);
    }
    return date('M j', $then);
}

function follower_count(int $userId): int
{
    $stmt = db()->prepare('SELECT follower_base FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $base = (int) $stmt->fetchColumn();
    $live = db()->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ? AND status = 'accepted'");
    $live->execute([$userId]);
    return $base + (int) $live->fetchColumn();
}

function following_count(int $userId): int
{
    $stmt = db()->prepare('SELECT following_base FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $base = (int) $stmt->fetchColumn();
    $live = db()->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ? AND status = 'accepted'");
    $live->execute([$userId]);
    return $base + (int) $live->fetchColumn();
}

function like_count(int $userId): int
{
    $base = db()->prepare('SELECT COALESCE(SUM(like_base), 0) FROM posts WHERE user_id = ? AND hidden = 0 AND archived = 0');
    $base->execute([$userId]);
    $live = db()->prepare('SELECT COUNT(*) FROM likes l JOIN posts p ON p.id = l.post_id WHERE p.user_id = ? AND p.hidden = 0 AND p.archived = 0');
    $live->execute([$userId]);
    return (int) $base->fetchColumn() + (int) $live->fetchColumn();
}

function post_count(int $userId): int
{
    $stmt = db()->prepare('SELECT posts_base FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $base = (int) $stmt->fetchColumn();
    $live = db()->prepare('SELECT COUNT(*) FROM posts WHERE user_id = ? AND archived = 0 AND hidden = 0');
    $live->execute([$userId]);
    return $base + (int) $live->fetchColumn();
}

function public_user(array $row): array
{
    $id = (int) $row['id'];
    return [
        'id' => $id,
        'username' => $row['username'],
        'name' => $row['full_name'],
        'avatar' => $row['avatar'],
        'note' => $row['note'] ?? '',
        'bio' => $row['bio'] ?? '',
        'website' => $row['website'] ?? '',
        'email' => $row['email'] ?? '',
        'followers' => format_count(follower_count($id)),
        'following' => format_count(following_count($id)),
        'posts' => format_count(post_count($id)),
        'likes' => format_count(like_count($id)),
        'verified' => (int) $row['verified'] === 1,
        'suspended' => (int) $row['suspended'] === 1,
    ];
}

function find_user(string $username): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function prefs_for(int $userId): array
{
    $stmt = db()->prepare('SELECT * FROM user_prefs WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        db()->prepare('INSERT INTO user_prefs (user_id) VALUES (?)')->execute([$userId]);
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
    }
    return $row;
}

function is_blocked(int $a, int $b): bool
{
    $stmt = db()->prepare('SELECT 1 FROM blocks WHERE (blocker_id = ? AND blocked_id = ?) OR (blocker_id = ? AND blocked_id = ?) LIMIT 1');
    $stmt->execute([$a, $b, $b, $a]);
    return (bool) $stmt->fetchColumn();
}

function follows(int $follower, int $following): bool
{
    $stmt = db()->prepare("SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ? AND status = 'accepted'");
    $stmt->execute([$follower, $following]);
    return (bool) $stmt->fetchColumn();
}

function can_view_posts(array $viewer, array $owner): bool
{
    if ((int) $owner['id'] === (int) $viewer['id']) {
        return true;
    }
    if ((int) $owner['suspended'] === 1) {
        return false;
    }
    if (is_blocked((int) $viewer['id'], (int) $owner['id'])) {
        return false;
    }
    if ((int) $owner['is_private'] !== 1) {
        return true;
    }
    return follows((int) $viewer['id'], (int) $owner['id']);
}

function can_message(array $sender, array $recipient): ?string
{
    if ((int) $sender['id'] === (int) $recipient['id']) {
        return 'You cannot message yourself.';
    }
    if ((int) $recipient['suspended'] === 1 || (int) $sender['suspended'] === 1) {
        return 'This account is paused.';
    }
    if (is_blocked((int) $sender['id'], (int) $recipient['id'])) {
        return 'You cannot message this account.';
    }
    $prefs = prefs_for((int) $recipient['id']);
    $who = $prefs['message_pref'] ?? 'following';
    if ($who === 'none') {
        return 'This account is not accepting messages.';
    }
    if ($who === 'following' && !follows((int) $recipient['id'], (int) $sender['id'])) {
        return 'This account only hears from people they follow.';
    }
    return null;
}

function notify(int $userId, int $actorId, string $type, ?int $postId, string $body): void
{
    if ($userId === $actorId) {
        return;
    }
    $prefs = prefs_for($userId);
    $map = [
        'like' => 'notify_likes',
        'comment' => 'notify_comments',
        'follow' => 'notify_follows',
        'mention' => 'notify_comments',
        'message' => 'notify_messages',
    ];
    $column = $map[$type] ?? null;
    if ($column && isset($prefs[$column]) && (int) $prefs[$column] !== 1) {
        return;
    }
    $stmt = db()->prepare('INSERT INTO notifications (user_id, actor_id, type, post_id, body, is_read, is_seed, created_at) VALUES (?, ?, ?, ?, ?, 0, 0, NOW())');
    $stmt->execute([$userId, $actorId, $type, $postId, $body]);
}

function audit(int $adminId, string $action): void
{
    $stmt = db()->prepare('INSERT INTO audit_log (admin_id, action, created_at) VALUES (?, ?, NOW())');
    $stmt->execute([$adminId, $action]);
}

function unread_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    $notes = (int) $stmt->fetchColumn();
    $reqs = db()->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ? AND status = 'pending'");
    $reqs->execute([$userId]);
    return $notes + (int) $reqs->fetchColumn();
}

function conversation_between(int $a, int $b, bool $create = false): ?array
{
    $low = min($a, $b);
    $high = max($a, $b);
    $stmt = db()->prepare('SELECT * FROM conversations WHERE user_low = ? AND user_high = ?');
    $stmt->execute([$low, $high]);
    $row = $stmt->fetch();
    if ($row || !$create) {
        return $row ?: null;
    }
    db()->prepare("INSERT INTO conversations (user_low, user_high, is_request, request_status, updated_at) VALUES (?, ?, 0, 'accepted', NOW())")
        ->execute([$low, $high]);
    $stmt->execute([$low, $high]);
    return $stmt->fetch() ?: null;
}

function uploaded_files(string $key): array
{
    if (!isset($_FILES[$key]) || !is_array($_FILES[$key])) {
        return [];
    }
    $file = $_FILES[$key];
    if (!is_array($file['name'])) {
        return ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$file];
    }
    $list = [];
    foreach ($file['name'] as $index => $name) {
        if (($file['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $list[] = [
            'name' => $name,
            'type' => $file['type'][$index] ?? '',
            'tmp_name' => $file['tmp_name'][$index] ?? '',
            'error' => $file['error'][$index] ?? UPLOAD_ERR_NO_FILE,
            'size' => $file['size'][$index] ?? 0,
        ];
    }
    return $list;
}

function save_upload(array $file, array $allowed, int $maxBytes): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return [null, 'The file could not be uploaded.'];
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        return [null, 'That file is too large.'];
    }
    $tmp = $file['tmp_name'] ?? '';
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp) ?: '';
    if (!isset($allowed[$mime])) {
        return [null, 'Use a JPG, PNG, WEBP, GIF, or MP4 file.'];
    }
    $ext = $allowed[$mime];
    $folder = date('Y/m');
    $dir = UPLOAD_DIR . '/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        return [null, 'The upload folder is not writable.'];
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        return [null, 'The file could not be saved.'];
    }
    return ['uploads/' . $folder . '/' . $name, null];
}

function image_mimes(): array
{
    return [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
}

function media_mimes(): array
{
    return image_mimes() + ['video/mp4' => 'mp4', 'video/webm' => 'webm'];
}

function issue_remember(int $userId, string $username): void
{
    $selector = bin2hex(random_bytes(9));
    $token = bin2hex(random_bytes(24));
    $hash = hash('sha256', $token);
    $expires = date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 30);
    db()->prepare('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)')
        ->execute([$userId, $selector, $hash, $expires]);
    setcookie('social_remember', $selector . ':' . $token, [
        'expires' => time() + 60 * 60 * 24 * 30,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    setcookie('social_login', $username, [
        'expires' => time() + 60 * 60 * 24 * 30,
        'path' => '/',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
}

function clear_remember(): void
{
    $cookie = $_COOKIE['social_remember'] ?? '';
    if (strpos($cookie, ':') !== false && db_installed()) {
        [$selector] = explode(':', $cookie, 2);
        db()->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$selector]);
    }
    setcookie('social_remember', '', ['expires' => time() - 3600, 'path' => '/']);
    setcookie('social_login', '', ['expires' => time() - 3600, 'path' => '/']);
}

function restore_remembered_login(): void
{
    if (!empty($_SESSION['user_id'])) {
        return;
    }
    $cookie = $_COOKIE['social_remember'] ?? '';
    if (strpos($cookie, ':') === false) {
        return;
    }
    [$selector, $token] = explode(':', $cookie, 2);
    $stmt = db()->prepare('SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW()');
    $stmt->execute([$selector]);
    $row = $stmt->fetch();
    if (!$row || !hash_equals($row['token_hash'], hash('sha256', $token))) {
        return;
    }
    $user = db()->prepare('SELECT * FROM users WHERE id = ? AND suspended = 0');
    $user->execute([(int) $row['user_id']]);
    if ($user->fetch()) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['user_id'];
    }
}

function login_user(array $user, bool $remember): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    if ($remember) {
        issue_remember((int) $user['id'], $user['username']);
    } else {
        clear_remember();
    }
}

function json_out(array $payload, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function fetch_posts(string $where, array $params = []): array
{
    $viewer = (int) (current_user()['id'] ?? 0);
    $sql = "SELECT p.*, u.username, u.full_name, u.avatar, u.verified, u.suspended, u.is_private,
            (p.like_base + (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id AND l.user_id <> :viewer_like)) AS base_likes,
            (SELECT COUNT(*) FROM likes ml WHERE ml.post_id = p.id AND ml.user_id = :viewer_mine) AS viewer_liked,
            (SELECT COUNT(*) FROM saves sv WHERE sv.post_id = p.id AND sv.user_id = :viewer_save) AS viewer_saved,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.removed = 0) AS comment_count,
            (SELECT c2.body FROM comments c2 WHERE c2.post_id = p.id AND c2.removed = 0 ORDER BY c2.id DESC LIMIT 1) AS preview_text,
            (SELECT u2.username FROM comments c3 JOIN users u2 ON u2.id = c3.user_id WHERE c3.post_id = p.id AND c3.removed = 0 ORDER BY c3.id DESC LIMIT 1) AS preview_user
        FROM posts p
        JOIN users u ON u.id = p.user_id
        WHERE u.suspended = 0
          AND p.user_id NOT IN (SELECT blocked_id FROM blocks WHERE blocker_id = :block_a)
          AND p.user_id NOT IN (SELECT blocker_id FROM blocks WHERE blocked_id = :block_b)
          AND (
                u.is_private = 0
                OR u.id = :viewer_self
                OR EXISTS (
                    SELECT 1 FROM follows f
                    WHERE f.follower_id = :viewer_follow AND f.following_id = u.id AND f.status = 'accepted'
                )
          )
          AND ($where)
        ORDER BY p.featured DESC, p.created_at DESC";
    $stmt = db()->prepare($sql);
    $stmt->execute($params + [
        'viewer_like' => $viewer,
        'viewer_mine' => $viewer,
        'viewer_save' => $viewer,
        'block_a' => $viewer,
        'block_b' => $viewer,
        'viewer_self' => $viewer,
        'viewer_follow' => $viewer,
    ]);
    $rows = $stmt->fetchAll();
    if (!$rows) {
        return [];
    }
    $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $media = db()->prepare("SELECT post_id, media, poster, media_type, sort_order FROM post_media WHERE post_id IN ($marks) ORDER BY sort_order, id");
    $media->execute($ids);
    $grouped = [];
    foreach ($media->fetchAll() as $item) {
        $grouped[(int) $item['post_id']][] = $item;
    }
    foreach ($rows as &$row) {
        $slides = $grouped[(int) $row['id']] ?? [];
        if (!$slides) {
            $slides = [[
                'media' => $row['media'],
                'poster' => $row['poster'],
                'media_type' => $row['media_type'],
            ]];
        }
        $row['slides'] = $slides;
    }
    unset($row);
    return $rows;
}

function linkify(string $text): string
{
    $safe = e($text);
    return preg_replace('/#(\w+)/', '<a class="hash" href="explore.php?q=$1">#$1</a>', $safe);
}

function tags_html(?string $tags): string
{
    $html = '';
    foreach (preg_split('/[\s,]+/', (string) $tags, -1, PREG_SPLIT_NO_EMPTY) as $tag) {
        $tag = ltrim($tag, '#');
        if ($tag === '') {
            continue;
        }
        $html .= ' <a class="hash" href="explore.php?q=' . e(urlencode($tag)) . '">#' . e($tag) . '</a>';
    }
    return $html;
}

function verified_html($on): string
{
    if (!(int) $on) {
        return '';
    }
    return ' <i class="bi bi-patch-check-fill verified" aria-label="Notable"></i>';
}

function boot_payload(array $extra = []): array
{
    $me = current_user();
    $settings = site_settings();
    $directory = [];
    $flags = [];
    $rows = db()->query('SELECT * FROM users WHERE is_admin = 0 ORDER BY username')->fetchAll();
    foreach ($rows as $row) {
        $public = public_user($row);
        unset($public['email']);
        if ($me && (int) $row['id'] === (int) $me['id']) {
            $public['email'] = $me['email'];
        }
        $directory[] = $public;
        $flags[$row['username']] = [
            'verified' => (int) $row['verified'] === 1,
            'suspended' => (int) $row['suspended'] === 1,
        ];
    }

    $likes = [];
    $saves = [];
    $follows = [];
    $blocked = [];
    $prefs = ['private' => false, 'activity' => true, 'likes' => true, 'comments' => true, 'follows' => true, 'messages' => true, 'language' => 'en', 'message_pref' => 'following'];
    $myStories = [];
    $hidden = [];
    $featured = [];

    if ($me) {
        $stmt = db()->prepare('SELECT post_id FROM likes WHERE user_id = ?');
        $stmt->execute([(int) $me['id']]);
        $likes = array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        $stmt = db()->prepare('SELECT p.id, p.media, p.poster, p.media_type, p.caption, u.username
            FROM saves s JOIN posts p ON p.id = s.post_id JOIN users u ON u.id = p.user_id
            WHERE s.user_id = ? ORDER BY s.created_at DESC');
        $stmt->execute([(int) $me['id']]);
        foreach ($stmt->fetchAll() as $saved) {
            $saves[] = [
                'id' => (string) $saved['id'],
                'src' => $saved['media_type'] === 'video' ? ($saved['poster'] ?: $saved['media']) : $saved['media'],
                'user' => $saved['username'],
                'caption' => $saved['caption'],
            ];
        }

        $stmt = db()->prepare("SELECT u.username FROM follows f JOIN users u ON u.id = f.following_id WHERE f.follower_id = ? AND f.status = 'accepted'");
        $stmt->execute([(int) $me['id']]);
        $follows = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $stmt = db()->prepare('SELECT u.username, u.full_name, u.avatar FROM blocks b JOIN users u ON u.id = b.blocked_id WHERE b.blocker_id = ?');
        $stmt->execute([(int) $me['id']]);
        foreach ($stmt->fetchAll() as $person) {
            $blocked[] = [
                'username' => $person['username'],
                'name' => $person['full_name'],
                'avatar' => $person['avatar'],
            ];
        }

        $pref = prefs_for((int) $me['id']);
        $prefs = [
            'private' => (int) $me['is_private'] === 1,
            'activity' => (int) $pref['activity_status'] === 1,
            'likes' => (int) $pref['notify_likes'] === 1,
            'comments' => (int) $pref['notify_comments'] === 1,
            'follows' => (int) $pref['notify_follows'] === 1,
            'messages' => (int) $pref['notify_messages'] === 1,
            'language' => $pref['language'] ?: 'en',
            'message_pref' => $pref['message_pref'] ?: 'following',
        ];

        $stmt = db()->prepare('SELECT sl.media FROM story_slides sl JOIN stories s ON s.id = sl.story_id WHERE s.user_id = ? AND s.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY) ORDER BY sl.id DESC LIMIT 5');
        $stmt->execute([(int) $me['id']]);
        $myStories = array_reverse($stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    $hiddenRows = db()->query('SELECT id FROM posts WHERE hidden = 1')->fetchAll(PDO::FETCH_COLUMN);
    $featuredRows = db()->query('SELECT id FROM posts WHERE featured = 1 AND show_feed = 1')->fetchAll(PDO::FETCH_COLUMN);
    $hidden = array_map('strval', $hiddenRows);
    $featured = array_map('strval', $featuredRows);

    $mePublic = null;
    if ($me) {
        $mePublic = public_user($me);
        $mePublic['email'] = $me['email'];
    }

    return array_merge([
        'api' => prefix() . 'api.php',
        'csrf' => csrf_token(),
        'me' => $mePublic,
        'directory' => $directory,
        'likes' => $likes,
        'saves' => $saves,
        'follows' => $follows,
        'blocked' => $blocked,
        'prefs' => $prefs,
        'myStories' => $myStories,
        'comments' => new stdClass(),
        'control' => [
            'announcement' => (string) ($settings['announcement'] ?? ''),
            'maintenance' => (int) ($settings['maintenance'] ?? 0) === 1,
            'signups' => (int) ($settings['signups'] ?? 1) === 1,
            'hidden' => $hidden,
            'featured' => $featured,
            'captions' => new stdClass(),
            'users' => $flags,
            'removedComments' => [],
        ],
    ], $extra);
}

function stories_payload(): array
{
    $rows = db()->query("SELECT s.id, s.created_at, u.username, u.full_name, u.avatar
        FROM stories s JOIN users u ON u.id = s.user_id
        WHERE s.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY) AND u.suspended = 0 AND u.is_admin = 0
        ORDER BY s.created_at DESC")->fetchAll();
    $me = current_user();
    $list = [];
    foreach ($rows as $row) {
        if ($me && $row['username'] === $me['username']) {
            continue;
        }
        $slides = db()->prepare('SELECT media, caption FROM story_slides WHERE story_id = ? ORDER BY sort_order, id');
        $slides->execute([(int) $row['id']]);
        $items = [];
        foreach ($slides->fetchAll() as $slide) {
            $items[] = ['src' => $slide['media'], 'caption' => $slide['caption']];
        }
        if (!$items) {
            continue;
        }
        $list[] = [
            'id' => $row['username'],
            'username' => $row['username'],
            'name' => $row['full_name'],
            'avatar' => $row['avatar'],
            'time' => time_ago($row['created_at']),
            'slides' => $items,
        ];
    }
    return $list;
}
