<?php
// Rules shared by open_pack.php and simulate.php, so the real game and the simulation can't drift apart.

// The tier a roll (0..999999) lands on. $tiers must be sorted from best to worst.
function pick_tier(array $tiers, int $roll): array {
    $acc = 0;
    foreach ($tiers as $t) {
        $acc += (int)$t['prob_ppm'];
        if ($roll < $acc) return $t;
    }
    return end($tiers);
}

// 10x pull rule: if fewer than BUNDLE_MIN_SMALL_HITS pulls are SMALL_HIT_TIER or better,
// random weaker pulls are upgraded to exactly SMALL_HIT_TIER. Pulls that already hit are never touched.
function apply_guarantee(array $picks, array $tiers): array {
    $rank = array_flip(array_column($tiers, 'tier_name'));
    if (!isset($rank[SMALL_HIT_TIER])) return $picks;
    $limit   = $rank[SMALL_HIT_TIER];
    $upgrade = $tiers[$limit];
    $have = 0;
    $weak = [];
    foreach ($picks as $i => $p) {
        if ($rank[$p['tier']['tier_name']] <= $limit) $have++; else $weak[] = $i;
    }
    for ($need = BUNDLE_MIN_SMALL_HITS - $have; $need > 0 && $weak; $need--) {
        $i = array_splice($weak, random_int(0, count($weak) - 1), 1)[0];
        $picks[$i]['tier'] = $upgrade;
        $picks[$i]['guaranteed'] = 1;
    }
    return $picks;
}

// A real card from the prize pool, or a placeholder with a random value inside the tier range while the pool is empty.
function pick_card(PDO $pdo, int $packId, array $tier): array {
    $st = $pdo->prepare('SELECT COUNT(*) FROM cards WHERE pack_id = ? AND tier_name = ? AND active = 1');
    $st->execute([$packId, $tier['tier_name']]);
    $n = (int)$st->fetchColumn();
    if ($n > 0) {
        $st = $pdo->prepare('SELECT id, name, value, image_url FROM cards WHERE pack_id = ? AND tier_name = ? AND active = 1 ORDER BY id LIMIT 1 OFFSET ' . random_int(0, $n - 1));
        $st->execute([$packId, $tier['tier_name']]);
        $c = $st->fetch();
        if ($c) return ['id' => (int)$c['id'], 'name' => $c['name'], 'value' => (int)$c['value'], 'image_url' => $c['image_url']];
    }
    $v = (int)(round(random_int((int)$tier['value_min'], (int)$tier['value_max']) / 500) * 500);
    return ['id' => null, 'name' => 'Placeholder card', 'value' => $v, 'image_url' => null];
}
