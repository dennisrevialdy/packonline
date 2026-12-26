<?php
require __DIR__ . '/config.php';
$packs = $pdo->query('SELECT id, slug, name, price, variant FROM packs WHERE active = 1 ORDER BY id')->fetchAll();
// card_avg = average value of the active cards in that tier (null while the tier has no cards)
$st = $pdo->prepare('SELECT t.tier_name, t.prob_ppm, t.value_min, t.value_max,
    (SELECT AVG(c.value) FROM cards c WHERE c.pack_id = t.pack_id AND c.tier_name = t.tier_name AND c.active = 1) AS card_avg
    FROM pack_tiers t WHERE t.pack_id = ? ORDER BY t.sort_order');
foreach ($packs as $i => $p) {
    $st->execute([$p['id']]);
    $packs[$i]['tiers'] = $st->fetchAll();
}
json_out(['packs' => $packs]);
