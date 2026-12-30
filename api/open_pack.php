<?php
require __DIR__ . '/config.php';
require __DIR__ . '/lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);

$in     = body();
$packId = (int)($in['pack_id'] ?? 0);
$count  = (int)($in['count'] ?? 1);
if ($count !== 1 && $count !== BUNDLE_SIZE) json_out(['ok' => false, 'error' => 'Invalid pull count'], 400);
$userId = uid(); // from the login session, never from the browser

try {
    $pdo->beginTransaction();

    // lock the wallet row so two requests can't spend the same money
    $st = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
    $st->execute([$userId]);
    $user = $st->fetch();
    if (!$user) throw new RuntimeException('user not found');

    $st = $pdo->prepare('SELECT id, price FROM packs WHERE id = ? AND active = 1');
    $st->execute([$packId]);
    $pack = $st->fetch();
    if (!$pack) throw new RuntimeException('pack not found');
    $price = (int)$pack['price'];
    $cost  = $price * $count;
    if ((int)$user['balance'] < $cost) throw new RuntimeException('insufficient balance');

    $st = $pdo->prepare('SELECT tier_name, prob_ppm, value_min, value_max FROM pack_tiers WHERE pack_id = ? ORDER BY sort_order');
    $st->execute([$packId]);
    $tiers = $st->fetchAll();
    if (array_sum(array_column($tiers, 'prob_ppm')) !== 1000000) throw new RuntimeException('odds do not add up to 100%');

    // roll every pull (random_int is cryptographically secure), then apply the 10x guarantee
    $picks = [];
    for ($i = 0; $i < $count; $i++) {
        $roll    = random_int(0, 999999);
        $picks[] = ['tier' => pick_tier($tiers, $roll), 'roll' => $roll, 'guaranteed' => 0];
    }
    if ($count === BUNDLE_SIZE) $picks = apply_guarantee($picks, $tiers);

    $bundleId = $count > 1 ? bin2hex(random_bytes(8)) : null;
    $newBal   = (int)$user['balance'] - $cost;
    $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?')->execute([$newBal, $userId]);

    $insLog = $pdo->prepare('INSERT INTO gacha_log (user_id, pack_id, tier_name, card_id, value, price, roll_ppm, balance_after, guaranteed, bundle_id) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $insInv = $pdo->prepare('INSERT INTO inventory (user_id, pack_id, card_id, gacha_log_id, tier_name, name, image_url, value) VALUES (?,?,?,?,?,?,?,?)');
    $results = [];
    $firstLog = null;
    $running = (int)$user['balance'];
    foreach ($picks as $p) {
        $card = pick_card($pdo, $packId, $p['tier']);
        $running -= $price;
        $insLog->execute([$userId, $packId, $p['tier']['tier_name'], $card['id'], $card['value'], $price, $p['roll'], $running, $p['guaranteed'], $bundleId]);
        $logId = (int)$pdo->lastInsertId();
        if ($firstLog === null) $firstLog = $logId;
        $insInv->execute([$userId, $packId, $card['id'], $logId, $p['tier']['tier_name'], $card['name'], $card['image_url'], $card['value']]);
        $results[] = [
            'tier' => $p['tier']['tier_name'], 'card' => $card, 'value' => $card['value'],
            'inventory_id' => (int)$pdo->lastInsertId(), 'sell_price' => intdiv($card['value'] * SELLBACK_PERCENT, 100),
            'guaranteed' => (bool)$p['guaranteed'],
        ];
    }
    $pdo->prepare("INSERT INTO wallet_ledger (user_id, amount, type, ref_id, balance_after) VALUES (?, ?, 'open_pack', ?, ?)")
        ->execute([$userId, -$cost, $firstLog, $newBal]);

    $pdo->commit();
    json_out(['ok' => true, 'count' => $count, 'balance' => $newBal, 'sellback_percent' => SELLBACK_PERCENT, 'results' => $results]);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'server error'], 500);
}
