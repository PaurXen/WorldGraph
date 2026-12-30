<?php

declare(strict_types=1);

use WorldGraph\Core\Database\MigrationRunner;
use WorldGraph\Core\Mail\SmtpConfig;
use WorldGraph\Repository\UserRepository;

require __DIR__ . '/AuthHttpTestSupport.php';

function resetInbox(string $path): array
{
    $response = requestHttp('http://mailpit:8025', 'GET', '/api/v1/' . $path);
    checkDatabaseResult($response['status'] === 200, 'local Mailpit API');
    return json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
}

function resetDeliveries(string $email): array
{
    return resetInbox('search?query=' . rawurlencode('to:' . $email))['messages'];
}

/** Read only new messages to this test's unique recipient. */
function nextResetMessage(string $email, string $subject, array &$seen): array
{
    $deadline = microtime(true) + 3;
    do {
        $ids = array_values(array_diff(array_column(resetDeliveries($email), 'ID'), $seen));
        if ($ids !== []) {
            break;
        }
        usleep(100000);
    } while (microtime(true) < $deadline);
    checkDatabaseResult(count($ids) === 1, 'one new message per operation');
    $seen[] = $ids[0];
    $message = resetInbox('message/' . rawurlencode($ids[0]));
    checkDatabaseResult(array_column($message['To'], 'Address') === [$email] && $message['Subject'] === $subject
        && trim($message['Text']) !== '' && trim($message['HTML']) !== '', 'recipient, subject and both message bodies');
    return $message;
}

inTestSchema('Password reset HTTP tests', static function (PDO $pdo, string $schema): void {
    $smtp = SmtpConfig::fromEnvironment();
    checkDatabaseResult($smtp->host === 'mailpit' && $smtp->port === 1025 && $smtp->username() === null,
        'requires local mailpit:1025 without credentials');
    $root = dirname(__DIR__, 2);
    $en = require $root . '/resources/lang/en.php';
    $pl = require $root . '/resources/lang/pl.php';
    (new MigrationRunner($pdo, $root . '/database/migrations'))->migrate();
    $tag = bin2hex(random_bytes(10));
    $email = "reset-$tag@example.invalid";
    $demo = "demo-$tag@example.invalid";
    $pending = "pending-$tag@example.invalid";
    $missing = "missing-$tag@example.invalid";
    $old = bin2hex(random_bytes(16));
    $new = ' Ż' . bin2hex(random_bytes(16)) . ' ';
    $users = new UserRepository($pdo);
    $user = $users->create($email, 'Ada', password_hash($old, PASSWORD_ARGON2ID));
    $demoUser = $users->create($demo, 'Demo', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT));
    $pdo->prepare("INSERT INTO demo_seed_records VALUES ('demo_users', 'demo', :id)")->execute(['id' => $demoUser->id]);
    // Even a demo record carrying a verification date must be excluded.
    $pdo->exec('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP');
    $users->create($pending, 'Pending', password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT));

    $before = $users->findCredentialsByEmail($email);
    withAuthServer($schema, static function (string $base, $log) use ($email, $old, $pl): void {
        [$guest, $csrf] = openAuthForm($base, '/forgot-password');
        $post = http_build_query(['csrf_token' => $csrf, 'email' => $email]);
        $result = requestHttp($base, 'POST', '/forgot-password', $post, [$guest]);
        $notice = requestHttp($base, 'GET', '/forgot-password', null, [$guest]);
        checkDatabaseResult($result['status'] === 303 && $result['headers']['location'] === ['/forgot-password']
            && str_contains($notice['body'], $pl['auth.forgot.sent']) && resetDeliveries($email) === [],
            'neutral feedback during an SMTP outage');
        rewind($log);
        $diagnostics = stream_get_contents($log);
        foreach ([$old, $email, $csrf, 'SMTP', 'token='] as $private) {
            checkDatabaseResult(!str_contains($diagnostics, $private), 'no sensitive diagnostics during SMTP failure');
        }
    });
    checkDatabaseResult($users->findCredentialsByEmail($email) == $before, 'SMTP failure preserved credentials and sessions');
    // Keep the link lifetime intact while advancing the cooldown for this fixture.
    $pdo->exec("UPDATE account_tokens SET created_at = created_at - interval '2 minutes',
        expires_at = expires_at - interval '2 minutes'");

    withAuthServer($schema, static function (string $base, $log) use (
        $pdo, $email, $pending, $demo, $missing, $old, $new, $user, $users, $before, $en
    ): void {
        $get = static fn (string $path, string $cookie): array => requestHttp($base, 'GET', $path, null, [$cookie]);
        $post = static function (string $path, string $cookie, array $fields, int|string $expected) use ($base): array {
            $response = requestHttp($base, 'POST', $path, http_build_query($fields), [$cookie, 'Host: other.example.invalid']);
            $status = is_int($expected) ? $expected : 303;
            checkDatabaseResult($response['status'] === $status, "POST $path expected $status, got " . $response['status']);
            if (is_string($expected)) {
                checkDatabaseResult($response['headers']['location'] === [$expected] && $response['body'] === '', 'safe redirect');
            }
            return $response;
        };
        $signIn = static function (string $password) use ($base, $post, $email): string {
            [$guest, $csrf] = openAuthForm($base, '/login');
            $result = $post('/login', $guest, ['csrf_token' => $csrf, 'email' => $email, 'password' => $password], '/library');
            return sessionCookie($result);
        };
        $firstDevice = $signIn($old);
        $secondDevice = $signIn($old);
        foreach (['/forgot-password', '/reset-password'] as $path) {
            $signedIn = $get($path, $firstDevice);
            checkDatabaseResult($signedIn['status'] === 303 && $signedIn['headers']['location'] === ['/library'],
                'recovery page redirects signed-in users');
            $post($path, $firstDevice, [], '/library');
        }

        [$guest, $csrf, $form] = openAuthForm($base, '/forgot-password?lang=en');
        [$other, $otherCsrf] = openAuthForm($base, '/login');
        checkDatabaseResult(str_contains($form, 'action="/forgot-password?lang=en"'), 'localized request form');
        foreach ([[], ['csrf_token' => $otherCsrf], ['csrf_token' => [$csrf]]] as $bad) {
            $post('/forgot-password', $guest, $bad + ['email' => $email], 403);
        }
        foreach (['', '<bad>', [$email]] as $bad) {
            $invalid = $post('/forgot-password', $guest, ['email' => $bad, 'csrf_token' => $csrf], 422);
            checkDatabaseResult(str_contains($invalid['body'], 'aria-invalid="true"')
                && !str_contains($invalid['body'], '<bad>'), 'invalid email handled safely');
        }
        $request = static function (string $address) use ($get, $post, $guest, $csrf, $en): string {
            $post('/forgot-password?lang=en', $guest, ['csrf_token' => $csrf, 'email' => $address], '/forgot-password?lang=en');
            $notice = $get('/forgot-password?lang=en', $guest);
            checkDatabaseResult($notice['status'] === 200 && str_contains($notice['body'], $en['auth.forgot.sent'])
                && !str_contains($notice['body'], $address), 'neutral request notice');
            return $notice['body'];
        };
        $notice = $request($missing);
        foreach ([$demo, $pending] as $ineligible) {
            checkDatabaseResult($request($ineligible) === $notice, 'same notice for ineligible account');
        }
        checkDatabaseResult($request(strtoupper($email)) === $notice && $request($email) === $notice, 'eligible and throttled notices');
        $post('/forgot-password', $other, ['email' => $email, 'csrf_token' => $otherCsrf], '/forgot-password');
        $seen = [];
        $mail = nextResetMessage($email, $en['auth.reset.subject'], $seen);
        foreach ([$missing, $demo, $pending] as $address) {
            checkDatabaseResult(resetDeliveries($address) === [], 'no mail to ineligible recipients');
        }
        $pattern = '~' . preg_quote($base, '~') . '/reset-password\?token=([0-9a-f]{64})&lang=en~';
        checkDatabaseResult(preg_match($pattern, $mail['Text'], $matches) === 1
            && str_contains(html_entity_decode($mail['HTML'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $matches[0]),
            'same trusted reset URL in text and HTML');
        $token = $matches[1];
        $open = static function (#[SensitiveParameter] string $value, string $cookie) use ($get): array {
            $entry = $get("/reset-password?token=$value&lang=en", $cookie);
            $path = $entry['headers']['location'][0] ?? '';
            checkDatabaseResult($entry['status'] === 303 && $entry['body'] === ''
                && $entry['headers']['referrer-policy'] === ['no-referrer']
                && in_array('no-store', $entry['headers']['cache-control'] ?? [], true)
                && preg_match('~^/reset-password\?reset=([0-9a-f]{32})&lang=en$~', $path, $match) === 1,
                'scrub the reset secret before rendering');
            $page = $get($path, $cookie);
            checkDatabaseResult($page['status'] === 200 && !str_contains($page['body'], $value)
                && in_array('no-store', $page['headers']['cache-control'] ?? [], true), 'uncached view without reset secret');
            return [$match[1], $page['body']];
        };
        [, $invalid] = $open(bin2hex(random_bytes(32)), $guest);
        checkDatabaseResult(str_contains($invalid, $en['auth.reset.invalid'])
            && !str_contains($invalid, 'name="new_password"'), 'invalid link cannot set a password');
        $expiredToken = bin2hex(random_bytes(32));
        $pdo->prepare("INSERT INTO account_tokens (user_id, purpose, token_hash, issued_session_version, created_at, expires_at)
            VALUES (:id, 'password_reset', :hash, :version, now() - interval '31 minutes', now() - interval '1 minute')")
            ->execute(['id' => $user->id, 'hash' => hash('sha256', $expiredToken), 'version' => $user->sessionVersion]);
        [, $expired] = $open($expiredToken, $guest);
        checkDatabaseResult(str_contains($expired, $en['auth.reset.expired'])
            && str_contains($expired, 'href="/forgot-password?lang=en"'), 'expired link offers another request');
        $head = requestHttp($base, 'HEAD', "/reset-password?token=$token&lang=en", null, [$guest]);
        [$handle, $reset] = $open($token, $guest);
        [$secondHandle, $second] = $open($token, $other);
        checkDatabaseResult($head['status'] === 303 && str_contains($reset, 'action="/reset-password?lang=en"')
            && str_contains($reset, 'name="reset" value="' . $handle . '"')
            && substr_count($reset, 'autocomplete="new-password"') === 2, 'link previews do not consume the token');
        $valid = ['csrf_token' => formToken($reset), 'reset' => $handle, 'new_password' => $new, 'password_repeat' => $new];
        $post('/reset-password', $guest, ['csrf_token' => $otherCsrf] + $valid, 403);
        $post('/reset-password', $other, ['csrf_token' => $otherCsrf] + $valid, 422);
        foreach ([
            ['new_password' => 'short', 'password_repeat' => 'short'],
            ['password_repeat' => $old], ['new_password' => [$new]],
            ['new_password' => $old, 'password_repeat' => $old],
        ] as $invalidFields) {
            $rejected = $post('/reset-password?lang=en', $guest, $invalidFields + $valid, 422);
            checkDatabaseResult(str_contains($rejected['body'], 'aria-invalid="true"')
                && !str_contains($rejected['body'], $new) && !str_contains($rejected['body'], $old)
                && !str_contains($rejected['body'], $token), 'validation does not echo secrets');
        }
        checkDatabaseResult($users->findCredentialsByEmail($email) == $before && $get('/library', $firstDevice)['status'] === 200,
            'mail requests and form errors preserve credentials and access');

        // Fail the password write in the isolated schema. The same link must still be usable.
        $pdo->exec('ALTER TABLE users ADD CONSTRAINT hold_password_changes CHECK (session_version = 1)');
        $post('/reset-password?lang=en', $guest, $valid, 500);
        $pdo->exec('ALTER TABLE users DROP CONSTRAINT hold_password_changes');
        checkDatabaseResult($users->findCredentialsByEmail($email) == $before && count(resetDeliveries($email)) === 1,
            'rolled back reset sent no notification');
        $saved = $post('/reset-password?lang=en', $guest, $valid, '/login?lang=en');
        if (isset($saved['headers']['set-cookie'])) {
            $guest = sessionCookie($saved);
        }
        $login = $get('/login?lang=en', $guest);
        checkDatabaseResult($login['status'] === 200 && str_contains($login['body'], $en['auth.reset.success'])
            && $get('/library', $guest)['status'] === 303, 'success notice without automatic login');
        $changed = nextResetMessage($email, $en['auth.reset.changed_subject'], $seen);
        foreach ([$token, $new, $old, 'token='] as $secret) {
            checkDatabaseResult(!str_contains($changed['Text'] . $changed['HTML'], $secret), 'safe password change notification');
        }
        $credentials = $users->findCredentialsByEmail($email);
        checkDatabaseResult($credentials['user']->sessionVersion === $user->sessionVersion + 1
            && password_get_info($credentials['password_hash'])['algoName'] === 'argon2id'
            && password_verify($new, $credentials['password_hash']), 'password stored securely and session version advanced');
        foreach ([$firstDevice, $secondDevice] as $previous) {
            $denied = $get('/library', $previous);
            checkDatabaseResult($denied['status'] === 303 && $denied['headers']['location'] === ['/login'],
                'old device session invalidated');
        }
        $post('/reset-password', $other, ['csrf_token' => formToken($second), 'reset' => $secondHandle] + $valid, 422);
        [, $used] = $open($token, $other);
        checkDatabaseResult(str_contains($used, $en['auth.reset.invalid']) && count(resetDeliveries($email)) === 2,
            'replay cannot notify twice');
        $post('/login', $guest, ['csrf_token' => formToken($login['body']), 'email' => $email, 'password' => $old], 422);
        checkDatabaseResult($get('/library', $signIn($new))['status'] === 200, 'new password grants access');
        rewind($log);
        $logText = stream_get_contents($log);
        foreach ([$token, $expiredToken, $new, $old, $email, $csrf] as $private) {
            checkDatabaseResult(!str_contains($logText, $private), 'credentials and reset details absent from logs');
        }
    }, deliverMail: true);
});
