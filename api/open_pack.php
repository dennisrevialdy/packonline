<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'POST only'], 405);

$in     = body();
$packId = (int)($in['pack_id'] ?? 0);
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
    if ($user['balance'] < $pack['price']) throw new RuntimeException('insufficient balance');

    $st = $pdo->prepare('SELECT tier_name, prob_ppm, value_min, value_max FROM pack_tiers WHERE pack_id = ? ORDER BY sort_order');
    $st->execute([$packId]);
    $tiers = $st->fetchAll();
    if (array_sum(array_column($tiers, 'prob_ppm')) !== 1000000) throw new RuntimeException('odds do not add up to 100%');

    // roll (random_int is cryptographically secure)
    $roll = random_int(0, 999999);
    $acc  = 0;
    $hit  = end($tiers);
    foreach ($tiers as $t) {
        $acc += $t['prob_ppm'];
        if ($roll < $acc) { $hit = $t; break; }
    }

    // pick a real card from the prize pool; fall back to a placeholder while the pool is empty
    $st = $pdo->prepare('SELECT COUNT(*) FROM cards WHERE pack_id = ? AND tier_name = ? AND active = 1');
    $st->execute([$packId, $hit['tier_name']]);
    $n = (int)$st->fetchColumn();
    $card = null;
    if ($n > 0) {
        $off = random_int(0, $n - 1);
        $st = $pdo->prepare('SELECT id, name, value, image_url FROM cards WHERE pack_id = ? AND tier_name = ? AND active = 1 ORDER BY id LIMIT 1 OFFSET ' . $off);
        $st->execute([$packId, $hit['tier_name']]);
        $card = $st->fetch();
    }
    if ($card) {
        $value = (int)$card['value'];
    } else {
        $value = (int)(round(random_int((int)$hit['value_min'], (int)$hit['value_max']) / 500) * 500);
        $card  = ['id' => null, 'name' => 'Placeholder card', 'value' => $value, 'image_url' => null];
    }

    $newBal = $user['balance'] - $pack['price'];
    $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?')->execute([$newBal, $userId]);
    $pdo->prepare('INSERT INTO gacha_log (user_id, pack_id, tier_name, card_id, value, price, roll_ppm, balance_after) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$userId, $packId, $hit['tier_name'], $card['id'], $value, $pack['price'], $roll, $newBal]);
    $logId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO inventory (user_id, pack_id, card_id, gacha_log_id, tier_name, name, image_url, value) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([$userId, $packId, $card['id'], $logId, $hit['tier_name'], $card['name'], $card['image_url'], $value]);
    $invId = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO wallet_ledger (user_id, amount, type, ref_id, balance_after) VALUES (?, ?, 'open_pack', ?, ?)")
        ->execute([$userId, -$pack['price'], $logId, $newBal]);

    $pdo->commit();
    json_out([
        'ok' => true, 'tier' => $hit['tier_name'], 'card' => $card, 'value' => $value, 'balance' => $newBal,
        'inventory_id' => $invId, 'sell_price' => intdiv($value * SELLBACK_PERCENT, 100), 'sellback_percent' => SELLBACK_PERCENT,
    ]);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'server error'], 500);
}
