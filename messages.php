<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/render.php';
require_installed();
$me = require_login();

$stmt = db()->prepare("SELECT c.*, 
        CASE WHEN c.user_low = :me THEN c.user_high ELSE c.user_low END AS other_id
    FROM conversations c
    WHERE c.user_low = :me_low OR c.user_high = :me_high
    ORDER BY c.updated_at DESC");
$stmt->execute(['me' => (int) $me['id'], 'me_low' => (int) $me['id'], 'me_high' => (int) $me['id']]);
$conversations = $stmt->fetchAll();

$threads = [];
$requests = [];
foreach ($conversations as $conversation) {
    $other = db()->prepare('SELECT * FROM users WHERE id = ?');
    $other->execute([(int) $conversation['other_id']]);
    $person = $other->fetch();
    if (!$person) {
        continue;
    }
    $lines = db()->prepare('SELECT * FROM messages WHERE conversation_id = ? ORDER BY id');
    $lines->execute([(int) $conversation['id']]);
    $messages = [];
    $unread = 0;
    foreach ($lines->fetchAll() as $line) {
        if ((int) $line['sender_id'] !== (int) $me['id'] && $line['read_at'] === null) {
            $unread++;
        }
        $messages[] = [
            'from' => (int) $line['sender_id'] === (int) $me['id'] ? 'me' : 'them',
            'text' => $line['body'] ?? '',
            'image' => $line['image'],
            'time' => message_stamp($line['created_at']),
        ];
    }
    $prefs = prefs_for((int) $person['id']);
    $entry = [
        'name' => $person['full_name'],
        'avatar' => $person['avatar'],
        'status' => (int) $prefs['activity_status'] === 1 ? 'Active now' : 'Social',
        'messages' => $messages,
        'unread' => $unread,
        'preview' => $messages ? ($messages[count($messages) - 1]['text'] ?: 'Photo') : 'No messages yet',
        'time' => $messages ? $messages[count($messages) - 1]['time'] : '',
    ];
    if ($conversation['request_status'] === 'pending' && (int) $conversation['is_request'] === 1) {
        $requests[] = $entry + ['username' => $person['username']];
        continue;
    }
    if ($conversation['request_status'] === 'declined') {
        continue;
    }
    $threads[$person['username']] = $entry;
}

layout_start([
    'title' => 'SOCIAL — Messages',
    'description' => 'Private messages on SOCIAL.',
    'page' => 'messages',
    'top' => 'messages',
]);
?>
      <main id="main" class="page">
        <section class="inbox">
          <div class="inbox-list">
            <header class="inbox-head">
              <h1 data-me="username"><?= e($me['username']) ?></h1>
              <button class="icon-button js-new-message" id="newMessageBtn" type="button" aria-label="New message"><i class="bi bi-pencil-square"></i></button>
            </header>
            <div class="inbox-tools">
              <div class="search-field"><i class="bi bi-search"></i><input id="threadSearch" type="search" placeholder="Search" aria-label="Search conversations"></div>
            </div>
            <button class="requests-link" id="requestsBtn" type="button"<?= $requests ? '' : ' hidden' ?>>Message requests <span class="count-pill"><?= count($requests) ?></span></button>
            <div id="requestPane" hidden>
              <?php foreach ($requests as $request): ?>
                <article class="request-card" data-user="<?= e($request['username']) ?>">
                  <img class="avatar" src="<?= e($request['avatar']) ?>" alt="">
                  <div>
                    <strong><?= e($request['username']) ?></strong>
                    <p class="muted"><?= e($request['preview']) ?></p>
                  </div>
                  <div class="request-actions">
                    <button class="button button-primary js-accept-request" type="button" data-user="<?= e($request['username']) ?>">Accept</button>
                    <button class="button button-muted js-decline-request" type="button" data-user="<?= e($request['username']) ?>">Delete</button>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
            <div class="thread-list" id="threadList">
              <?php foreach ($threads as $username => $thread): ?>
                <button class="thread<?= $thread['unread'] ? ' is-unread' : '' ?>" type="button" data-id="<?= e($username) ?>">
                  <img class="avatar" src="<?= e($thread['avatar']) ?>" alt="">
                  <span><strong><?= e($username) ?></strong><span class="preview"><span><?= e($thread['preview']) ?></span><time><?= $thread['time'] !== '' ? '· ' . e($thread['time']) : '' ?></time></span></span>
                  <?php if ($thread['unread']): ?><span class="unread-dot" aria-label="Unread"></span><?php endif; ?>
                </button>
              <?php endforeach; ?>
            </div>
            <p class="empty-state" id="threadEmpty" hidden>No conversations match that search.</p>
          </div>
          <section class="chat" id="chatPane">
            <header class="chat-head">
              <div class="chat-user">
                <button class="icon-button back-chat" id="backToInbox" type="button" aria-label="Back to conversations"><i class="bi bi-arrow-left"></i></button>
                <img class="avatar" id="chatAvatar" src="<?= e($me['avatar']) ?>" alt="">
                <div>
                  <strong id="chatName">Messages</strong>
                  <span id="chatStatus">Choose a conversation</span>
                  <a id="chatUser" class="visually-hidden" href="profile.php">profile</a>
                </div>
              </div>
              <button class="icon-button" id="infoBtn" type="button" aria-label="Conversation details"><i class="bi bi-info-circle"></i></button>
            </header>
            <div class="chat-empty" id="chatEmpty">
              <i class="bi bi-chat-dots"></i>
              <h2>Your messages</h2>
              <p>Send a private note to someone you follow.</p>
              <button class="button button-primary js-new-message" type="button">Send message</button>
            </div>
            <div class="chat-log" id="chatLog" hidden></div>
            <form class="composer" id="composer">
              <button class="icon-button" id="emojiBtn" type="button" aria-label="Emoji"><i class="bi bi-emoji-smile"></i></button>
              <input id="messageInput" type="text" placeholder="Message..." aria-label="Message" autocomplete="off">
              <button class="icon-button" id="attachBtn" type="button" aria-label="Attach image"><i class="bi bi-paperclip"></i></button>
              <button class="send" id="sendMessage" type="submit" disabled>Send</button>
              <input id="attachFile" type="file" accept="image/*" hidden>
              <div class="emoji-pop" id="emojiPop" hidden></div>
            </form>
            <div class="info-panel" id="infoPanel" hidden>
              <a id="chatProfile" href="profile.php">View profile</a>
              <button type="button" id="clearChat">Clear chat</button>
            </div>
          </section>
        </section>
      </main>
  <script type="application/json" id="threadsData"><?= json_encode($threads, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?php
$newMessage = <<<'HTML'
  <div class="overlay" id="newMessage" hidden>
    <div class="dialog" role="dialog" aria-modal="true" aria-labelledby="newTitle">
      <header class="dialog-head"><span></span><h2 id="newTitle">New message</h2><button class="icon-button" id="closeNewMessage" type="button" aria-label="Close"><i class="bi bi-x-lg"></i></button></header>
      <div class="dialog-body" style="padding:12px 16px 16px">
        <div class="search-field"><i class="bi bi-search"></i><input id="newMessageSearch" type="search" placeholder="Search accounts" aria-label="Search accounts"></div>
        <div id="newMessageList" class="search-block"></div>
      </div>
    </div>
  </div>
HTML;
layout_end(['assets/js/app.js', 'assets/js/messages.js'], [], $newMessage);
?>
