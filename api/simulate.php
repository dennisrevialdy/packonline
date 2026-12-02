<?php
// Run: php api/simulate.php 100000
// RTP and win rate per pack. Uses your real cards when a tier has some, otherwise the tier range.
require __DIR__ . '/config.php';
$n  = (int)($argv[1] ?? 100000);
$ts = $pdo->prepare('SELECT tier_name, prob_ppm, value_min, value_max FROM pack_tiers WHERE pack_id = ? ORDER BY sort_order');
$cs = $pdo->prepare('SELECT value FROM cards WHERE pack_id = ? AND tier_name = ? AND active = 1');
foreach ($pdo->query('SELECT id, name, price FROM packs ORDER BY id')->fetchAll() as $p) {
    $ts->execute([$p['id']]);
    $tiers = $ts->fetchAll();
    foreach ($tiers as $i => $t) {
        $cs->execute([$p['id'], $t['tier_name']]);
        $tiers[$i]['cards'] = array_map('intval', $cs->fetchAll(PDO::FETCH_COLUMN));
    }
    $tot = 0; $win = 0;
    for ($i = 0; $i < $n; $i++) {
        $r = random_int(0, 999999); $acc = 0; $h = end($tiers);
        foreach ($tiers as $t) { $acc += $t['prob_ppm']; if ($r < $acc) { $h = $t; break; } }
        $v = $h['cards'] ? $h['cards'][random_int(0, count($h['cards']) - 1)] : random_int((int)$h['value_min'], (int)$h['value_max']);
        $tot += $v;
        if ($v >= $p['price']) $win++;
    }
    printf("%-28s RTP %5.1f%%   win rate %5.1f%%\n", $p['name'], $tot / ($n * $p['price']) * 100, $win / $n * 100);
}
