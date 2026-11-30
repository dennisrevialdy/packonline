<?php
// DEV ONLY. Delete this file before the site goes online.
// Real top-ups will come from the payment gateway.
require __DIR__ . '/config.php';
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)) json_out(['ok' => false, 'error' => 'local only'], 403);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);

$in     = json_decode(file_get_contents('php://input'), true) ?: [];
$amount = min(5000000, max(1000, (int)($in['amount'] ?? 500000)));
$userId = 1;

try {
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')->execute([$amount, $userId]);
    $st = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
    $st->execute([$userId]);
    $bal = (int)$st->fetchColumn();
    $pdo->prepare("INSERT INTO wallet_ledger (user_id, amount, type, balance_after) VALUES (?, ?, 'topup', ?)")
        ->execute([$userId, $amount, $bal]);
    $pdo->commit();
    json_out(['ok' => true, 'balance' => $bal]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'server error'], 500);
}
