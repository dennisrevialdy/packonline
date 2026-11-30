<?php
// Run in a terminal: php simulate.php 100000
// Checks RTP and win rate of every pack using the odds currently in the database.
require __DIR__ . '/config.php';
$n  = (int)($argv[1] ?? 100000);
$st = $pdo->prepare('SELECT prob_ppm, value_min, value_max FROM pack_tiers WHERE pack_id = ? ORDER BY sort_order');
foreach ($pdo->query('SELECT id, name, price FROM packs ORDER BY id')->fetchAll() as $p) {
    $st->execute([$p['id']]);
    $tiers = $st->fetchAll();
    $tot = 0; $win = 0;
    for ($i = 0; $i < $n; $i++) {
        $r = random_int(0, 999999); $acc = 0; $h = end($tiers);
        foreach ($tiers as $t) { $acc += $t['prob_ppm']; if ($r < $acc) { $h = $t; break; } }
        $v = random_int((int)$h['value_min'], (int)$h['value_max']);
        $tot += $v;
        if ($v >= $p['price']) $win++;
    }
    printf("%-28s RTP %5.1f%%   win rate %5.1f%%\n", $p['name'], $tot / ($n * $p['price']) * 100, $win / $n * 100);
}
