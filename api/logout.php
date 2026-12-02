<?php
require __DIR__ . '/config.php';
$_SESSION = [];
$c = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
session_destroy();
json_out(['ok' => true]);
