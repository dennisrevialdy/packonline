<?php
// Settings the website may know. Nothing secret in here.
require __DIR__ . '/config.php';
json_out([
    'google_client_id' => GOOGLE_CLIENT_ID,
    'sellback_percent' => SELLBACK_PERCENT,
    'bundle' => ['size' => BUNDLE_SIZE, 'min_small_hits' => BUNDLE_MIN_SMALL_HITS, 'tier' => SMALL_HIT_TIER],
]);
