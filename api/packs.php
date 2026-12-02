<?php
require __DIR__ . '/config.php';
$packs = $pdo->query('SELECT id, slug, name, price, variant FROM packs WHERE active = 1 ORDER BY id')->fetchAll();
$st = $pdo->prepare('SELECT tier_name, prob_ppm, value_min, value_max FROM pack_tiers WHERE pack_id = ? ORDER BY sort_order');
foreach ($packs as $i => $p) {
    $st->execute([$p['id']]);
    $packs[$i]['tiers'] = $st->fetchAll();
}
json_out(['packs' => $packs]);
