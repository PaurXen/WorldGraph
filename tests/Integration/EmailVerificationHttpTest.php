<?php

declare(strict_types=1);

use WorldGraph\Core\Database\MigrationRunner;
use WorldGraph\Core\Mail\SmtpConfig;

require __DIR__ . '/AuthHttpTestSupport.php';

function verificationInbox(string $path): array
{
    $response = requestHttp('http://mailpit:8025', 'GET', '/api/v1/' . $path);
    checkDatabaseResult($response['status'] === 200, 'local Mailpit API');
    return json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
}

/** Only look at messages addressed to this run's unique test recipients. */
function deliveries(string $email): array
{
    return verificationInbox('search?query=' . rawurlencode('to:' . $email))['messages'];
}

function deliveredToken(string $base, string $email, string $locale, array $seen = []): string
{
    $deadline = microtime(true) + 3;
    do {
        $messages = deliveries($email);
        if (count($messages) > count($seen)) {
            break;
        }
        usleep(100000);
    } while (microtime(true) < $deadline);
    $ids = array_values(array_diff(array_column($messages, 'ID'), $seen));
    checkDatabaseResult(count($ids) === 1, 'one new verification message');
    $message = verificationInbox('message/' . rawurlencode($ids[0]));
    $catalog = require dirname(__DIR__, 2) . "/resources/lang/$locale.php";
    checkDatabaseResult(array_column($message['To'], 'Address') === [$email]
        && $message['Subject'] === $catalog['auth.verify.subject'], 'verification language and recipient');
    $pattern = '~' . preg_quote($base, '~') . '/verify-email\?token=([0-9a-f]{64})&lang=' . $locale . '~';
    checkDatabaseResult(preg_match($pattern, $message['Text'], $match) === 1
        && str_contains(html_entity_decode($message['HTML'], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $match[0]),
        'same trusted verification URL in text and HTML');
    return $match[1];
}

inTestSchema('Email verification HTTP tests', static function (PDO $pdo, string $schema): void {
    $smtp = SmtpConfig::fromEnvironment();
    checkDatabaseResult($smtp->host === 'mailpit' && $smtp->port === 1025 && $smtp->username() === null,
        'requires local mailpit:1025 without credentials');
    $root = dirname(__DIR__, 2);
    (new MigrationRunner($pdo, $root . '/database/migrations'))->migrate();
    $tag = bin2hex(random_bytes(10));
    $email = "verify-$tag@example.invalid";
    $outage = "outage-$tag@example.invalid";
    $password = bin2hex(random_bytes(16));
    $fields = ['display_name' => 'Łucja', 'password' => $password, 'password_repeat' => $password];

    // Move the entire window instead of sleeping or changing the application clock.
    $ageTokens = static function () use ($pdo): void {
        $pdo->exec("UPDATE account_tokens SET created_at = created_at - interval '2 minutes',
            expires_at = expires_at - interval '2 minutes'");
    };

    // Registration with an unavailable SMTP listener must commit the pending account.
    withAuthServer($schema, static function (string $base, $log) use ($pdo, $outage, $fields, $ageTokens, $root): void {
        [$guest, $csrf] = openAuthForm($base, '/register');
        $post = http_build_query(['csrf_token' => $csrf, 'email' => $outage] + $fields);
        $result = requestHttp($base, 'POST', '/register', $post, [$guest]);
        checkDatabaseResult($result['status'] === 303 && $result['headers']['location'] === ['/login']
            && $result['body'] === '', 'neutral redirect during SMTP failure');
        $ageTokens();
        $retry = http_build_query(['csrf_token' => $csrf, 'email' => $outage]);
        $sent = requestHttp($base, 'POST', '/verify-email/resend', $retry, [$guest]);
        $feedback = requestHttp($base, 'GET', '/verify-email', null, [$guest]);
        $pl = require $root . '/resources/lang/pl.php';
        checkDatabaseResult($sent['status'] === 303 && $sent['headers']['location'] === ['/verify-email']
            && str_contains($feedback['body'], $pl['auth.verify.sent']), 'neutral resend during SMTP failure');
        rewind($log);
        $diagnostics = stream_get_contents($log);
        foreach ([$outage, $fields['password'], $csrf, 'SMTP', 'token='] as $private) {
            checkDatabaseResult(!str_contains($diagnostics, $private) && !str_contains($feedback['body'], $private),
                'mail failure kept personal data and technical details private');
        }
        $user = $pdo->query('SELECT email, email_verified_at, password_hash FROM users')->fetch();
        checkDatabaseResult($user['email'] === $outage && $user['email_verified_at'] === null
            && password_verify($fields['password'], $user['password_hash']) && deliveries($outage) === [],
            'SMTP failure preserved an unverified account and original password');
    });
    $ageTokens();

    withAuthServer($schema, static function (string $base, $log) use ($root, $pdo, $email, $outage, $fields, $tag, $ageTokens): void {
        $pl = require $root . '/resources/lang/pl.php';
        $en = require $root . '/resources/lang/en.php';
        $get = static fn (string $path, string $cookie): array => requestHttp($base, 'GET', $path, null, [$cookie]);
        $post = static function (string $path, string $cookie, array $data, string|int $expected) use ($base): array {
            $result = requestHttp($base, 'POST', $path, http_build_query($data), [$cookie, 'Host: other.example.invalid']);
            $status = is_string($expected) ? 303 : $expected;
            checkDatabaseResult($result['status'] === $status, "POST $path expected $status, got " . $result['status']);
            if (is_string($expected)) {
                checkDatabaseResult($result['headers']['location'] === [$expected] && $result['body'] === '', 'safe redirect');
            }
            return $result;
        };
        $open = static function (string $cookie, #[SensitiveParameter] string $token, string $lang) use ($get): array {
            $entry = $get("/verify-email?token=$token&lang=$lang", $cookie);
            $path = $entry['headers']['location'][0] ?? '';
            checkDatabaseResult($entry['status'] === 303 && $entry['body'] === ''
                && $entry['headers']['referrer-policy'] === ['no-referrer']
                && in_array('no-store', $entry['headers']['cache-control'] ?? [], true)
                && preg_match('~^/verify-email\?confirmation=([0-9a-f]{32})&lang=' . $lang . '$~', $path, $match) === 1,
                'remove the token before rendering the form');
            $page = $get($path, $cookie);
            checkDatabaseResult($page['status'] === 200 && !str_contains($page['body'], $token)
                && in_array('no-store', $page['headers']['cache-control'] ?? [], true), 'uncached page without raw token');
            return [$match[1], $page['body']];
        };
        $pending = static function (string $address) use ($pdo): bool {
            $statement = $pdo->prepare('SELECT count(*) FROM users WHERE email = :email AND email_verified_at IS NULL');
            $statement->execute(['email' => $address]);
            return $statement->fetchColumn() === 1;
        };

        [$guest, $csrf, $form] = openAuthForm($base, '/verify-email?lang=pl');
        [$other, $otherCsrf] = openAuthForm($base, '/login');
        checkDatabaseResult(str_contains($form, 'action="/verify-email/resend?lang=pl"'), 'resend form without a link');
        foreach ([[], ['csrf_token' => $otherCsrf], ['csrf_token' => [$csrf]]] as $bad) {
            $post('/verify-email/resend', $guest, $bad + ['email' => $outage], 403);
        }
        $invalid = $post('/verify-email/resend', $guest, ['csrf_token' => $csrf, 'email' => 'invalid'], 422);
        checkDatabaseResult(str_contains($invalid['body'], 'aria-invalid="true"') && deliveries($outage) === [],
            'CSRF and email validation before delivery');

        $resend = static function (string $address) use ($post, $get, $guest, $csrf, $pl): string {
            $post('/verify-email/resend?lang=pl', $guest, ['csrf_token' => $csrf, 'email' => $address], '/verify-email?lang=pl');
            $page = $get('/verify-email?lang=pl', $guest);
            checkDatabaseResult($page['status'] === 200 && str_contains($page['body'], $pl['auth.verify.sent'])
                && !str_contains($page['body'], $address), 'neutral resend notice');
            return $page['body'];
        };
        $missing = "missing-$tag@example.invalid";
        $notice = $resend($missing);
        checkDatabaseResult(deliveries($missing) === [] && $resend($outage) === $notice, 'same response after an outage');
        $recovered = deliveredToken($base, $outage, 'pl');
        checkDatabaseResult($resend(strtoupper($outage)) === $notice, 'same notice during cooldown');
        $post('/verify-email/resend', $other, ['email' => $outage, 'csrf_token' => $otherCsrf], '/verify-email');
        checkDatabaseResult(str_contains($get('/verify-email', $other)['body'], $pl['auth.verify.sent'])
            && count(deliveries($outage)) === 1, 'cooldown applies across sessions and email casing');

        // The two failed SMTP attempts still count. Only three of the first five links reach Mailpit.
        $issued = $pdo->prepare("SELECT count(*) FROM account_tokens
            WHERE user_id = (SELECT id FROM users WHERE email = :email) AND purpose = 'email_verification'");
        $extraTokens = [];
        for ($attempt = 4; $attempt <= 5; ++$attempt) {
            $ageTokens();
            $seen = array_column(deliveries($outage), 'ID');
            checkDatabaseResult($resend($outage) === $notice, 'neutral notice within the hourly limit');
            $extraTokens[] = deliveredToken($base, $outage, 'pl', $seen);
        }
        $ageTokens();
        checkDatabaseResult($resend($outage) === $notice, 'neutral notice at the hourly limit');
        $issued->execute(['email' => $outage]);
        $seen = array_column(deliveries($outage), 'ID');
        checkDatabaseResult($issued->fetchColumn() === 5 && count($seen) === 3, 'sixth request creates no link or mail');
        $pdo->prepare("UPDATE account_tokens SET created_at = created_at - interval '1 hour',
            expires_at = expires_at - interval '1 hour' WHERE id = (SELECT min(id) FROM account_tokens
                WHERE user_id = (SELECT id FROM users WHERE email = :email))")->execute(['email' => $outage]);
        checkDatabaseResult($resend($outage) === $notice, 'neutral notice after the oldest link leaves the window');
        $extraTokens[] = deliveredToken($base, $outage, 'pl', $seen);
        $issued->execute(['email' => $outage]);
        checkDatabaseResult($issued->fetchColumn() === 6, 'verification quota released after one hour');

        [$handle, $valid] = $open($other, $recovered, 'pl');
        checkDatabaseResult(str_contains($valid, 'name="confirmation" value="' . $handle . '"'), 'link works in another session');
        $expiry = $pdo->prepare("UPDATE account_tokens SET created_at = created_at - interval '25 hours',
            expires_at = expires_at - interval '25 hours' WHERE token_hash = :hash");
        $expiry->execute(['hash' => hash('sha256', $recovered)]);
        checkDatabaseResult($expiry->rowCount() === 1, 'persisted token digest');
        $post('/verify-email', $other, ['csrf_token' => formToken($valid), 'confirmation' => $handle], 422);
        [, $expired] = $open($other, $recovered, 'pl');
        checkDatabaseResult(str_contains($expired, $pl['auth.verify.expired'])
            && str_contains($expired, 'action="/verify-email/resend?lang=pl"') && $pending($outage),
            'token expired between rendering and submission');

        [$browser, $registerCsrf] = openAuthForm($base, '/register?lang=en');
        checkDatabaseResult($get('/account/settings?lang=en', $browser)['headers']['location'] === ['/login?lang=en'],
            'remember protected destination');
        $registration = ['csrf_token' => $registerCsrf, 'email' => $email] + $fields;
        $post('/register?lang=en', $browser, $registration, '/login?lang=en');
        $original = deliveredToken($base, $email, 'en');
        $seen = array_column(deliveries($email), 'ID');
        $login = $get('/login?lang=en', $browser);
        $credentials = ['csrf_token' => formToken($login['body']), 'email' => $email, 'password' => $fields['password']];
        $post('/login?lang=en', $browser, $credentials, 422);
        $ageTokens();
        $post('/register?lang=en', $browser, $registration, '/login?lang=en');
        checkDatabaseResult($get('/login?lang=en', $browser)['body'] === $login['body'] && count(deliveries($email)) === 1,
            'duplicate registration cannot be used to resend a link');
        $post('/verify-email/resend?lang=en', $browser, ['csrf_token' => $registerCsrf, 'email' => $email], '/verify-email?lang=en');
        checkDatabaseResult(str_contains($get('/verify-email?lang=en', $browser)['body'], $en['auth.verify.sent']),
            'English resend notice');
        $replacement = deliveredToken($base, $email, 'en', $seen);
        checkDatabaseResult($replacement !== $original, 'new token on resend');

        [, $invalid] = $open($browser, bin2hex(random_bytes(32)), 'en');
        checkDatabaseResult(str_contains($invalid, $en['auth.verify.invalid']), 'unknown token');
        $wrong = $get("/reset-password?token=$original&lang=en", $browser);
        $path = $wrong['headers']['location'][0] ?? '';
        checkDatabaseResult($wrong['status'] === 303
            && preg_match('~^/reset-password\?reset=([0-9a-f]{32})&lang=en$~', $path, $match) === 1,
            'wrong-purpose link also redirects without exposing the secret');
        $invalidReset = $get($path, $browser);
        checkDatabaseResult($invalidReset['status'] === 200 && str_contains($invalidReset['body'], $en['auth.reset.invalid'])
            && !str_contains($invalidReset['body'], 'name="new_password"')
            && !str_contains($invalidReset['body'], $original), 'verification link cannot open a reset form');
        $candidate = bin2hex(random_bytes(16));
        $post('/reset-password?lang=en', $browser, [
            'csrf_token' => $registerCsrf, 'reset' => $match[1], 'new_password' => $candidate, 'password_repeat' => $candidate,
        ], 422);
        $head = requestHttp($base, 'HEAD', '/verify-email?token=' . $original, null, [$browser]);
        checkDatabaseResult($head['status'] === 303 && $head['body'] === '' && $pending($email),
            'a link preview cannot activate the account');
        [$first, $confirmation] = $open($browser, $original, 'en');
        [$second, $another] = $open($other, $replacement, 'en');
        checkDatabaseResult($pending($email) && str_contains($confirmation, 'action="/verify-email?lang=en"')
            && str_contains($another, 'name="confirmation" value="' . $second . '"'),
            'opening either link shows a form without confirming the account');
        $confirm = ['confirmation' => $first, 'csrf_token' => formToken($confirmation)];
        foreach ([['confirmation' => $first], ['csrf_token' => $otherCsrf] + $confirm] as $bad) {
            $post('/verify-email', $browser, $bad, 403);
        }
        $post('/verify-email', $other, ['csrf_token' => $otherCsrf] + $confirm, 422);
        checkDatabaseResult($pending($email), 'CSRF failures and cross-session handles cannot confirm an account');
        $post('/verify-email?lang=en', $browser, $confirm, '/login?lang=en');
        $verified = $get('/login?lang=en', $browser);
        checkDatabaseResult(!$pending($email) && $verified['status'] === 200
            && str_contains($verified['body'], $en['auth.verify.success']), 'manual login after confirmation');
        $post('/verify-email', $other, ['confirmation' => $second, 'csrf_token' => $otherCsrf], 422);
        [, $used] = $open($other, $original, 'en');
        checkDatabaseResult(str_contains($used, $en['auth.verify.invalid']), 'used link cannot be reused');
        $ageTokens();
        checkDatabaseResult($resend($email) === $notice && count(deliveries($email)) === 2,
            'confirmed account gets the same notice and no further message');
        $signedIn = $post('/login?lang=en', $browser, ['csrf_token' => formToken($verified['body'])] + $credentials,
            '/account/settings?lang=en');
        $cookie = sessionCookie($signedIn);
        $settings = $get('/account/settings?lang=en', $cookie);
        checkDatabaseResult($settings['status'] === 200 && str_contains($settings['body'], $email),
            'protected destination available after manual login');
        $logoutCsrf = formToken($settings['body']);
        $post('/logout?lang=en', $cookie, ['csrf_token' => $logoutCsrf], '/?lang=en');
        $denied = $get('/account/settings?lang=en', $cookie);
        checkDatabaseResult($denied['status'] === 303 && $denied['headers']['location'] === ['/login?lang=en'],
            'logout revokes the verified account session');

        rewind($log);
        $diagnostics = stream_get_contents($log);
        checkDatabaseResult(is_string($diagnostics) && $diagnostics !== '', 'isolated HTTP log captured');
        foreach ([
            $original, $replacement, $recovered, ...$extraTokens, $fields['password'], $candidate, '$argon2id$',
            $csrf, $registerCsrf, $logoutCsrf, substr($cookie, strlen('Cookie: worldgraph_session=')), $email, $outage,
        ] as $private) {
            checkDatabaseResult(!str_contains($diagnostics, $private), 'no links, credentials or email addresses in server log');
        }
    }, deliverMail: true);
});
