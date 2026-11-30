<?php
require __DIR__ . '/config.php';
$userId = 1; // demo user. Later: from the login session.
$st = $pdo->prepare('SELECT id, name, balance FROM users WHERE id = ?');
$st->execute([$userId]);
json_out(['user' => $st->fetch()]);
