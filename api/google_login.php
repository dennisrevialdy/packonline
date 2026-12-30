<?php
require __DIR__ . '/config.php';
require __DIR__ . '/google.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'POST only'], 405);
if (GOOGLE_CLIENT_ID === '') json_out(['ok' => false, 'error' => 'Google login is not set up yet'], 503);

$credential = (string)(body()['credential'] ?? '');
try {
    $claims = google_verify_id_token($credential, GOOGLE_CLIENT_ID, google_certs());
    $u = google_user($pdo, $claims);
} catch (RuntimeException $e) {
    usleep(300000);
    json_out(['ok' => false, 'error' => 'Google login failed: ' . $e->getMessage()], 401);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_out(['ok' => false, 'error' => 'server error'], 500);
}
session_regenerate_id(true);
$_SESSION['uid'] = $u['id'];
json_out(['ok' => true, 'linked' => $u['linked'], 'user' => ['id' => $u['id'], 'name' => $u['name'], 'balance' => $u['balance']]]);
