<?php
require __DIR__ . '/config.php';
$userId = 1; // demo user. Later: from the login session.
$st = $pdo->prepare('SELECT g.id, p.name AS pack, g.tier_name, g.value, g.created_at
                     FROM gacha_log g JOIN packs p ON p.id = g.pack_id
                     WHERE g.user_id = ? ORDER BY g.id DESC LIMIT 15');
$st->execute([$userId]);
json_out(['history' => $st->fetchAll()]);
