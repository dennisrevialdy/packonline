<?php
require __DIR__ . '/config.php';
$st = $pdo->prepare("SELECT id, tier_name, name, image_url, value, created_at FROM inventory
                     WHERE user_id = ? AND status = 'owned' ORDER BY value DESC, id DESC");
$st->execute([uid()]);
$items = $st->fetchAll();
foreach ($items as $i => $c) $items[$i]['sell_price'] = intdiv((int)$c['value'] * SELLBACK_PERCENT, 100);
json_out(['ok' => true, 'sellback_percent' => SELLBACK_PERCENT, 'items' => $items]);
