<?php

function seed_database(PDO $db): void
{
    $db->exec("INSERT INTO site_settings (id, announcement, maintenance, signups) VALUES (1, '', 0, 1)");
    $db->prepare('INSERT INTO users (username, full_name, email, password_hash, avatar, bio, website, note, is_admin, created_at) VALUES (?, ?, ?, ?, ?, "", "", "Studio", 1, NOW())')
        ->execute(['admin', 'Studio', 'admin@social.app', password_hash('studio', PASSWORD_DEFAULT), 'assets/images/avatar-default.svg']);
    $db->prepare('INSERT INTO user_prefs (user_id) VALUES (?)')->execute([(int) $db->lastInsertId()]);
}
