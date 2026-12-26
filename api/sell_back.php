<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);

$userId = uid();
$ids = array_values(array_unique(array_filter(array_map('intval', (array)(body()['ids'] ?? [])))));
if (!$ids || count($ids) > 100) json_out(['ok' => false, 'error' => 'No cards selected'], 400);

try {
    $pdo->beginTransaction();

    // lock wallet first, then the cards, so two requests can never sell the same card twice
    $st = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
    $st->execute([$userId]);
    $bal = (int)$st->fetchColumn();

    $marks = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT id, value FROM inventory WHERE user_id = ? AND status = 'owned' AND id IN ($marks) FOR UPDATE");
    $st->execute(array_merge([$userId], $ids));
    $cards = $st->fetchAll();
    if (count($cards) !== count($ids)) throw new RuntimeException('This card is no longer available to sell');

    $upd = $pdo->prepare("UPDATE inventory SET status = 'sold_back', sell_price = ?, sold_at = NOW() WHERE id = ?");
    $total = 0;
    foreach ($cards as $c) {
        $price = intdiv((int)$c['value'] * SELLBACK_PERCENT, 100);
        $upd->execute([$price, $c['id']]);
        $total += $price;
    }
    $newBal = $bal + $total;
    $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?')->execute([$newBal, $userId]);
    $pdo->prepare("INSERT INTO wallet_ledger (user_id, amount, type, ref_id, balance_after) VALUES (?, ?, 'sell_back', ?, ?)")
        ->execute([$userId, $total, count($cards) === 1 ? $cards[0]['id'] : null, $newBal]);

    $pdo->commit();
    json_out(['ok' => true, 'credited' => $total, 'count' => count($cards), 'balance' => $newBal]);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['ok' => false, 'error' => $e->getMessage()], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'server error'], 500);
}
