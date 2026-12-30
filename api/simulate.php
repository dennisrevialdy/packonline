<?php
// Run: php api/simulate.php 100000
// RTP of every pack for single pulls and for 10x pulls (with the small-hit guarantee).
// Uses your real cards when a tier has some, otherwise the tier range.
require __DIR__ . '/config.php';
require __DIR__ . '/lib.php';
$n  = (int)($argv[1] ?? 100000);
$ts = $pdo->prepare('SELECT tier_name, prob_ppm, value_min, value_max FROM pack_tiers WHERE pack_id = ? ORDER BY sort_order');
$cs = $pdo->prepare('SELECT value FROM cards WHERE pack_id = ? AND tier_name = ? AND active = 1');

printf("%-28s %10s %10s %10s\n", 'Pack', 'RTP 1x', 'win 1x', 'RTP 10x');
foreach ($pdo->query('SELECT id, name, price FROM packs ORDER BY id')->fetchAll() as $p) {
    $ts->execute([$p['id']]);
    $tiers = $ts->fetchAll();
    foreach ($tiers as $i => $t) {
        $cs->execute([$p['id'], $t['tier_name']]);
        $tiers[$i]['cards'] = array_map('intval', $cs->fetchAll(PDO::FETCH_COLUMN));
    }
    $value = fn(array $t) => $t['cards'] ? $t['cards'][random_int(0, count($t['cards']) - 1)] : random_int((int)$t['value_min'], (int)$t['value_max']);

    $tot = 0; $win = 0;
    for ($i = 0; $i < $n; $i++) {
        $v = $value(pick_tier($tiers, random_int(0, 999999)));
        $tot += $v;
        if ($v >= $p['price']) $win++;
    }
    $tot10 = 0; $bundles = max(1, intdiv($n, BUNDLE_SIZE));
    for ($b = 0; $b < $bundles; $b++) {
        $picks = [];
        for ($i = 0; $i < BUNDLE_SIZE; $i++) $picks[] = ['tier' => pick_tier($tiers, random_int(0, 999999)), 'guaranteed' => 0];
        foreach (apply_guarantee($picks, $tiers) as $pk) $tot10 += $value($pk['tier']);
    }
    printf("%-28s %9.1f%% %9.1f%% %9.1f%%\n", $p['name'], $tot / ($n * $p['price']) * 100, $win / $n * 100, $tot10 / ($bundles * BUNDLE_SIZE * $p['price']) * 100);
}
