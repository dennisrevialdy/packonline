<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);

$in    = body();
$name  = trim((string)($in['name'] ?? ''));
$email = strtolower(trim((string)($in['email'] ?? '')));
$pass  = (string)($in['password'] ?? '');

$nameLen = preg_match_all('/./us', $name); // characters, works without the mbstring extension
if ($nameLen < 2 || $nameLen > 40) json_out(['ok' => false, 'error' => 'Name must be 2-40 characters'], 400);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) json_out(['ok' => false, 'error' => 'Invalid email'], 400);
if (strlen($pass) < 8 || strlen($pass) > 72) json_out(['ok' => false, 'error' => 'Password must be 8-72 characters'], 400);

try {
    $pdo->prepare('INSERT INTO users (name, email, password_hash, balance) VALUES (?, ?, ?, 0)')
        ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') json_out(['ok' => false, 'error' => 'Email already registered'], 409);
    error_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'server error'], 500);
}
$id = (int)$pdo->lastInsertId();
session_regenerate_id(true);
$_SESSION['uid'] = $id;
json_out(['ok' => true, 'user' => ['id' => $id, 'name' => $name, 'balance' => 0]]);
