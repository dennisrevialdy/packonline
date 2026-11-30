<?php
require __DIR__ . '/config.php';
$packId = (int)($_GET['pack_id'] ?? 0);
$st = $pdo->prepare('SELECT id, tier_name, name, value, image_url FROM cards WHERE pack_id = ? AND active = 1 ORDER BY value DESC');
$st->execute([$packId]);
json_out(['cards' => $st->fetchAll()]);
