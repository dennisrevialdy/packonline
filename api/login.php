<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);

$in    = body();
$email = strtolower(trim((string)($in['email'] ?? '')));
$pass  = (string)($in['password'] ?? '');

$st = $pdo->prepare('SELECT id, name, balance, password_hash FROM users WHERE email = ?');
$st->execute([$email]);
$u = $st->fetch();

if (!$u || !$u['password_hash'] || !password_verify($pass, $u['password_hash'])) {
    usleep(300000); // slows down guessing a bit. Real rate limiting comes later.
    json_out(['ok' => false, 'error' => 'Invalid email or password'], 401);
}
session_regenerate_id(true);
$_SESSION['uid'] = (int)$u['id'];
json_out(['ok' => true, 'user' => ['id' => (int)$u['id'], 'name' => $u['name'], 'balance' => (int)$u['balance']]]);
