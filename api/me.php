<?php
require __DIR__ . '/config.php';
if (empty($_SESSION['uid'])) json_out(['user' => null]);
$st = $pdo->prepare('SELECT id, name, balance FROM users WHERE id = ?');
$st->execute([$_SESSION['uid']]);
$u = $st->fetch();
if (!$u) { $_SESSION = []; json_out(['user' => null]); }
json_out(['user' => ['id' => (int)$u['id'], 'name' => $u['name'], 'balance' => (int)$u['balance']]]);
