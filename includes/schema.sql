CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  avatar VARCHAR(255) NOT NULL,
  bio TEXT NULL,
  website VARCHAR(255) NULL,
  note VARCHAR(120) NULL,
  verified TINYINT NOT NULL DEFAULT 0,
  suspended TINYINT NOT NULL DEFAULT 0,
  is_admin TINYINT NOT NULL DEFAULT 0,
  is_private TINYINT NOT NULL DEFAULT 0,
  follower_base INT NOT NULL DEFAULT 0,
  following_base INT NOT NULL DEFAULT 0,
  posts_base INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_prefs (
  user_id INT PRIMARY KEY,
  activity_status TINYINT NOT NULL DEFAULT 1,
  notify_likes TINYINT NOT NULL DEFAULT 1,
  notify_comments TINYINT NOT NULL DEFAULT 1,
  notify_follows TINYINT NOT NULL DEFAULT 1,
  notify_messages TINYINT NOT NULL DEFAULT 1,
  message_pref ENUM('following','everyone','none') NOT NULL DEFAULT 'following',
  language VARCHAR(8) NOT NULL DEFAULT 'en'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  caption TEXT NOT NULL,
  location VARCHAR(120) NULL,
  media VARCHAR(255) NOT NULL,
  poster VARCHAR(255) NULL,
  media_type ENUM('image','video') NOT NULL DEFAULT 'image',
  category VARCHAR(32) NULL,
  show_feed TINYINT NOT NULL DEFAULT 0,
  show_reel TINYINT NOT NULL DEFAULT 0,
  show_explore TINYINT NOT NULL DEFAULT 0,
  show_grid TINYINT NOT NULL DEFAULT 0,
  archived TINYINT NOT NULL DEFAULT 0,
  hidden TINYINT NOT NULL DEFAULT 0,
  featured TINYINT NOT NULL DEFAULT 0,
  portrait TINYINT NOT NULL DEFAULT 0,
  is_seed TINYINT NOT NULL DEFAULT 1,
  like_base INT NOT NULL DEFAULT 0,
  tags VARCHAR(255) NULL,
  trend_title VARCHAR(80) NULL,
  created_at DATETIME NOT NULL,
  KEY user_id (user_id),
  KEY created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE post_media (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  media VARCHAR(255) NOT NULL,
  poster VARCHAR(255) NULL,
  media_type ENUM('image','video') NOT NULL DEFAULT 'image',
  sort_order INT NOT NULL DEFAULT 0,
  KEY post_id (post_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE post_tags (
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  PRIMARY KEY (post_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  parent_id INT NULL,
  body VARCHAR(500) NOT NULL,
  removed TINYINT NOT NULL DEFAULT 0,
  is_seed TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  KEY post_id (post_id),
  KEY parent_id (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE likes (
  user_id INT NOT NULL,
  post_id INT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, post_id),
  KEY post_id (post_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE saves (
  user_id INT NOT NULL,
  post_id INT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (user_id, post_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE follows (
  follower_id INT NOT NULL,
  following_id INT NOT NULL,
  status ENUM('pending','accepted') NOT NULL DEFAULT 'accepted',
  is_seed TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (follower_id, following_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE blocks (
  blocker_id INT NOT NULL,
  blocked_id INT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (blocker_id, blocked_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  is_seed TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE story_slides (
  id INT AUTO_INCREMENT PRIMARY KEY,
  story_id INT NOT NULL,
  media VARCHAR(255) NOT NULL,
  caption VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  KEY story_id (story_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE highlights (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(24) NOT NULL,
  media VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE conversations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_low INT NOT NULL,
  user_high INT NOT NULL,
  is_request TINYINT NOT NULL DEFAULT 0,
  request_status ENUM('pending','accepted','declined') NOT NULL DEFAULT 'accepted',
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uniq_pair (user_low, user_high)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT NOT NULL,
  sender_id INT NOT NULL,
  body TEXT NULL,
  image VARCHAR(255) NULL,
  read_at DATETIME NULL,
  is_seed TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  KEY conversation_id (conversation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  actor_id INT NOT NULL,
  type VARCHAR(20) NOT NULL,
  post_id INT NULL,
  body VARCHAR(255) NOT NULL,
  is_read TINYINT NOT NULL DEFAULT 0,
  is_seed TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kind VARCHAR(40) NOT NULL,
  target VARCHAR(80) NOT NULL,
  user_label VARCHAR(80) NOT NULL,
  reason VARCHAR(255) NOT NULL,
  status ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
  is_seed TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE remember_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  selector VARCHAR(32) NOT NULL UNIQUE,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE site_settings (
  id TINYINT PRIMARY KEY,
  announcement VARCHAR(140) NOT NULL DEFAULT '',
  maintenance TINYINT NOT NULL DEFAULT 0,
  signups TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NOT NULL,
  action VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
