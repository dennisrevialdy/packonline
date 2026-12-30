<?php
// "Sign in with Google": checks the ID token on our own server, then finds or creates the user.

const GOOGLE_CERTS_URL = 'https://www.googleapis.com/oauth2/v1/certs';

function b64url_decode(string $s): string {
    return base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true) ?: '';
}

// Google's current signing certificates (kid => PEM). Cached for an hour.
function google_certs(): array {
    $cache = sys_get_temp_dir() . '/packonline_google_certs.json';
    if (is_file($cache) && filemtime($cache) > time() - 3600) {
        $c = json_decode((string)file_get_contents($cache), true);
        if (is_array($c) && $c) return $c;
    }
    $raw = @file_get_contents(GOOGLE_CERTS_URL, false, stream_context_create(['http' => ['timeout' => 5]]));
    $c = $raw ? json_decode($raw, true) : null;
    if (is_array($c) && $c) { @file_put_contents($cache, $raw); return $c; }
    if (is_file($cache)) { // an old copy is better than nothing
        $c = json_decode((string)file_get_contents($cache), true);
        if (is_array($c) && $c) return $c;
    }
    throw new Exception('Could not load Google certificates');
}

// Returns the token claims, or throws RuntimeException when the token is not valid for this app.
function google_verify_id_token(string $jwt, string $clientId, array $certs, ?int $now = null): array {
    $now   = $now ?? time();
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) throw new RuntimeException('bad token');
    [$h64, $p64, $s64] = $parts;
    $header = json_decode(b64url_decode($h64), true);
    $claims = json_decode(b64url_decode($p64), true);
    $sig    = b64url_decode($s64);
    if (!is_array($header) || !is_array($claims) || $sig === '') throw new RuntimeException('bad token');

    $kid = (string)($header['kid'] ?? '');
    if (($header['alg'] ?? '') !== 'RS256' || $kid === '' || empty($certs[$kid])) throw new RuntimeException('unknown signing key');
    $key = openssl_pkey_get_public($certs[$kid]);
    if (!$key || openssl_verify("$h64.$p64", $sig, $key, OPENSSL_ALGO_SHA256) !== 1) throw new RuntimeException('bad signature');

    if (!in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)) throw new RuntimeException('wrong issuer');
    if ($clientId === '' || ($claims['aud'] ?? '') !== $clientId) throw new RuntimeException('wrong audience');
    if ((int)($claims['exp'] ?? 0) < $now - 60) throw new RuntimeException('token expired');
    if ((int)($claims['iat'] ?? $now) > $now + 300) throw new RuntimeException('token from the future');
    if (empty($claims['sub']) || empty($claims['email'])) throw new RuntimeException('missing account data');
    if (!in_array($claims['email_verified'] ?? false, [true, 'true'], true)) throw new RuntimeException('email not verified by Google');
    return $claims;
}

// Finds the user for a verified Google login, creating or linking the account when needed.
// Returns ['id', 'name', 'balance', 'linked' => bool].
function google_user(PDO $pdo, array $claims): array {
    $sub   = (string)$claims['sub'];
    $email = strtolower((string)$claims['email']);
    $name  = trim((string)($claims['name'] ?? ''));
    if (preg_match_all('/./us', $name) < 2) $name = strstr($email, '@', true) ?: 'Player';
    if (preg_match('/^.{1,40}/us', $name, $m)) $name = $m[0];

    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT id, name, balance FROM users WHERE google_sub = ? FOR UPDATE');
        $st->execute([$sub]);
        $u = $st->fetch();
        $linked = false;

        if (!$u) {
            $st = $pdo->prepare('SELECT id, name, balance, google_sub FROM users WHERE email = ? FOR UPDATE');
            $st->execute([$email]);
            $u = $st->fetch();
            if ($u) {
                if ($u['google_sub']) throw new RuntimeException('This email belongs to a different Google account');
                // Email ownership of a password signup was never verified, so the password is switched off.
                // Otherwise someone could pre-register your email and keep using the account after you link Google.
                $pdo->prepare('UPDATE users SET google_sub = ?, password_hash = NULL WHERE id = ?')->execute([$sub, $u['id']]);
                $linked = true;
            } else {
                $pdo->prepare('INSERT INTO users (name, email, google_sub, balance) VALUES (?, ?, ?, 0)')->execute([$name, $email, $sub]);
                $u = ['id' => (int)$pdo->lastInsertId(), 'name' => $name, 'balance' => 0];
            }
        }
        $pdo->commit();
        return ['id' => (int)$u['id'], 'name' => $u['name'], 'balance' => (int)$u['balance'], 'linked' => $linked];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e->getCode() === '23000') throw new RuntimeException('Please try again');
        throw $e;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
