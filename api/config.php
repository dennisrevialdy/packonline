<?php
// DB login. Real credentials go in api/config.local.php (git-ignored), never in this file.
$db = ['host' => '127.0.0.1', 'name' => 'packonline', 'user' => 'root', 'pass' => ''];
if (is_file(__DIR__ . '/config.local.php')) $db = array_merge($db, require __DIR__ . '/config.local.php');

// Share of a card's value paid back to the balance when a user sells it back
const SELLBACK_PERCENT = 80;

// 10x pull: at least BUNDLE_MIN_SMALL_HITS of the BUNDLE_SIZE cards are SMALL_HIT_TIER or better
const BUNDLE_SIZE = 10;
const BUNDLE_MIN_SMALL_HITS = 5;
const SMALL_HIT_TIER = 'Uncommon';

define('GOOGLE_CLIENT_ID', (string)($db['google_client_id'] ?? '')); // public value, set in config.local.php

$pdo = new PDO("mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);

function json_out(array $d, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($d);
    exit;
}

function body(): array {
    return json_decode(file_get_contents('php://input'), true) ?: [];
}

if (PHP_SAPI !== 'cli') {
    session_set_cookie_params([
        'lifetime' => 14 * 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// id of the logged-in user, or a 401 response
function uid(): int {
    if (empty($_SESSION['uid'])) json_out(['ok' => false, 'error' => 'login required'], 401);
    return (int)$_SESSION['uid'];
}
