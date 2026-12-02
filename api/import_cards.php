<?php
// Run: php api/import_cards.php db/cards.csv [--replace]
// CSV columns: pack_slug,tier,name,value,image_url
// --replace switches off all current cards first (they stay in the table so old history still makes sense).
if (PHP_SAPI !== 'cli') exit('CLI only');
require __DIR__ . '/config.php';

$file    = $argv[1] ?? '';
$replace = in_array('--replace', $argv, true);
if (!is_file($file)) exit("Usage: php api/import_cards.php db/cards.csv [--replace]\n");

$packs = [];
foreach ($pdo->query('SELECT id, slug FROM packs') as $p) $packs[$p['slug']] = (int)$p['id'];
$ranges = [];
foreach ($pdo->query('SELECT pack_id, tier_name, value_min, value_max FROM pack_tiers') as $t) {
    $ranges[$t['pack_id'] . '|' . $t['tier_name']] = [(int)$t['value_min'], (int)$t['value_max']];
}

$pdo->beginTransaction();
if ($replace) $pdo->exec('UPDATE cards SET active = 0');
$ins = $pdo->prepare('INSERT INTO cards (pack_id, tier_name, name, value, image_url) VALUES (?, ?, ?, ?, ?)');
$fh = fopen($file, 'r');
fgetcsv($fh); // header row
$ok = $bad = 0;
while (($r = fgetcsv($fh)) !== false) {
    if (count($r) < 4 || trim($r[0]) === '') continue;
    $slug = trim($r[0]); $tier = trim($r[1]); $name = trim($r[2]); $value = (int)$r[3];
    $img  = trim($r[4] ?? '') ?: null;
    $pid  = $packs[$slug] ?? null;
    $rg   = $pid ? ($ranges[$pid . '|' . $tier] ?? null) : null;
    if (!$rg || $value < $rg[0] || $value > $rg[1]) {
        echo "SKIPPED: $slug / $tier / $name / $value (unknown pack or tier, or value outside the tier range)\n";
        $bad++;
        continue;
    }
    $ins->execute([$pid, $tier, $name, $value, $img]);
    $ok++;
}
$pdo->commit();
echo "Imported $ok cards, skipped $bad.\n";
