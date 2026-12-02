<?php
require __DIR__ . '/config.php';
$st = $pdo->prepare('SELECT g.id, p.name AS pack, g.tier_name, g.value, g.created_at
                     FROM gacha_log g JOIN packs p ON p.id = g.pack_id
                     WHERE g.user_id = ? ORDER BY g.id DESC LIMIT 15');
$st->execute([uid()]);
json_out(['history' => $st->fetchAll()]);
