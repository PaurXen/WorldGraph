<?php

declare(strict_types=1);

use WorldGraph\Core\Database\MigrationRunner;
use WorldGraph\Repository\UserRepository;

require __DIR__ . '/AuthHttpTestSupport.php';

inTestSchema('Account settings HTTP tests', static function (PDO $pdo, string $schema): void {
    $root = dirname(__DIR__, 2);
    (new MigrationRunner($pdo, $root . '/database/migrations'))->migrate();
    withAuthServer($schema, static function (string $base, $log) use ($pdo, $root): void {
        $profile = '/account/settings/profile';
        $password = '/account/settings/password';
        $settings = '/account/settings';
        $current = ' ż' . bin2hex(random_bytes(16)) . ' ';
        $new = ' Ł' . bin2hex(random_bytes(16)) . ' ';
        $otherPassword = bin2hex(random_bytes(16));
        $users = new UserRepository($pdo);
        $owner = $users->create('lena@example.invalid', 'Lena', password_hash($current, PASSWORD_ARGON2ID));
        $other = $users->create('jan@example.invalid', 'Jan', password_hash($otherPassword, PASSWORD_ARGON2ID));
        $pdo->exec('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP');
        $accounts = static fn (): array => $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll();
        $before = $accounts();
        $secrets = [trim($current), trim($new), $otherPassword, '$argon2id$'];

        // A string expectation verifies a complete 303 response, including the destination.
        $request = static function (string $path, string $cookie, ?array $fields, int|string $expected) use ($base, $secrets): array {
            $response = $fields === null
                ? requestHttp($base, 'GET', $path, null, [$cookie])
                : requestHttp($base, 'POST', $path, http_build_query($fields), [$cookie]);
            $status = is_string($expected) ? 303 : $expected;
            checkDatabaseResult($response['status'] === $status, "$path expected HTTP $status, got " . $response['status']);
            if (is_string($expected)) {
                checkDatabaseResult(($response['headers']['location'] ?? []) === [$expected] && $response['body'] === '', "redirect to $expected");
            }
            foreach ([...$secrets, 'SQLSTATE', 'Stack trace:', 'Fatal error:'] as $secret) {
                checkDatabaseResult(!str_contains($response['body'], $secret), 'safe settings response');
            }
            checkDatabaseResult(preg_match('~<input[^>]*type="password"[^>]*\svalue=~', $response['body']) === 0, 'password fields stay empty');
            return $response;
        };
        $login = static function (string $email, string $value, bool $valid = true) use ($base, $request): string {
            [$guest, $token] = openAuthForm($base, '/login');
            $result = $request('/login', $guest, [
                'email' => $email, 'password' => $value, 'csrf_token' => $token,
            ], $valid ? '/library' : 422);
            return $valid ? sessionCookie($result) : $guest;
        };
        $cookie = $login($owner->email, $current);
        $second = $login($owner->email, $current);
        $independent = $login($other->email, $otherPassword);
        $page = $request($settings, $cookie, null, 200)['body'];
        $token = formToken($page);
        $secondToken = formToken($request($settings, $second, null, 200)['body']);
        $otherToken = formToken($request($settings, $independent, null, 200)['body']);
        foreach ([$profile, $password] as $path) {
            checkDatabaseResult(preg_match('~<form\b[^>]*action="' . $path . '"[^>]*>.*?</form>~s', $page, $form) === 1
                && str_contains($form[0], 'method="post"') && formToken($form[0]) === $token, "protected form $path");
        }
        foreach (['display_name', 'current_password', 'new_password', 'password_repeat'] as $field) {
            checkDatabaseResult(str_contains($page, 'name="' . $field . '"'), "settings input $field");
        }
        checkDatabaseResult(str_contains($page, $owner->email) && !str_contains($page, 'name="email"'), 'read-only email');

        $identity = ['user_id' => $other->id, 'id' => $other->id, 'email' => $other->email];
        $name = 'Łucja "Ada" O\'Connor & <Jan>';
        $escapedName = 'Łucja &quot;Ada&quot; O&#039;Connor &amp; &lt;Jan&gt;';
        $rename = ['display_name' => "  $name  "] + $identity;
        $change = ['current_password' => $current, 'new_password' => $new, 'password_repeat' => $new] + $identity;
        [$guest, $guestToken] = openAuthForm($base, '/login');
        foreach ([$profile => $rename, $password => $change] as $path => $fields) {
            $request($path, $guest, ['csrf_token' => $guestToken] + $fields, '/login');
            foreach ([
                [], ['csrf_token' => ''], ['csrf_token' => [$token]],
                ['csrf_token' => $secondToken], ['csrf_token' => $otherToken],
            ] as $invalidToken) {
                $request($path, $cookie, $invalidToken + $fields, 403);
            }
        }
        foreach (['', " \t ", str_repeat('ż', 101), "Jan\nKowalski", ['array']] as $invalid) {
            $error = $request($profile, $cookie, ['csrf_token' => $token, 'display_name' => $invalid], 422);
            checkDatabaseResult(str_contains($error['body'], 'aria-invalid="true"'), 'invalid display name feedback');
        }
        $tooLong = str_repeat('ż', 100) . $name;
        $error = $request($profile, $cookie, ['csrf_token' => $token, 'display_name' => $tooLong], 422);
        checkDatabaseResult(str_contains($error['body'], 'value="' . str_repeat('ż', 100) . $escapedName . '"')
            && !str_contains($error['body'], $tooLong), 'escaped name on profile retry');
        checkDatabaseResult($accounts() === $before, 'no anonymous, forged or invalid writes');

        $request($profile . '?lang=en', $cookie, ['csrf_token' => $token] + $rename, $settings . '?lang=en');
        $english = $request($settings . '?lang=en', $cookie, null, 200)['body'];
        $en = require $root . '/resources/lang/en.php';
        checkDatabaseResult(str_contains($english, $en['auth.account.profile_saved'])
            && str_contains($english, 'action="' . $password . '?lang=en"'), 'English profile confirmation');
        checkDatabaseResult(str_contains($english, 'value="' . $escapedName . '"')
            && str_contains($english, 'aria-label="Account menu for ' . $escapedName . '"')
            && !str_contains($english, '<Jan>'), 'escaped profile value and account menu label');
        checkDatabaseResult(!str_contains($request($settings . '?lang=en', $cookie, null, 200)['body'], $en['auth.account.profile_saved']), 'profile notice consumed');
        $renamed = $before;
        $renamed[0]['display_name'] = $name;
        checkDatabaseResult($accounts() === $renamed, 'only own display name changed');
        $library = $request('/library', $second, null, 200)['body'];
        checkDatabaseResult(str_contains($library, '>' . $escapedName . '<') && !str_contains($library, '<Jan>'),
            'escaped menu text on second device');

        $token = formToken($english);
        $request($password, $cookie, ['csrf_token' => $token], 422);
        foreach ([
            ['current_password' => $otherPassword], ['current_password' => trim($current)], ['current_password' => [$current]],
            ['new_password' => $current, 'password_repeat' => $current], ['new_password' => 'short', 'password_repeat' => 'short'],
            ['new_password' => str_repeat('ż', 129), 'password_repeat' => str_repeat('ż', 129)],
            ['new_password' => [$new]], ['password_repeat' => trim($new)], ['password_repeat' => [$new]],
        ] as $invalid) {
            $request($password, $cookie, ['csrf_token' => $token] + $invalid + $change, 422);
        }
        checkDatabaseResult($accounts() === $renamed, 'failed password changes kept the original credentials and sessions');
        $saved = $request($password, $cookie, ['csrf_token' => $token] + $change, $settings);
        $renewed = sessionCookie($saved);
        $updated = $request($settings, $renewed, null, 200)['body'];
        $pl = require $root . '/resources/lang/pl.php';
        checkDatabaseResult($renewed !== $cookie && formToken($updated) !== $token, 'rotated session ID and CSRF');
        checkDatabaseResult(str_contains($updated, $pl['auth.account.password_saved'])
            && !str_contains($request($settings, $renewed, null, 200)['body'], $pl['auth.account.password_saved']), 'one-time password confirmation');
        $after = $accounts();
        checkDatabaseResult($after[1] === $before[1] && $after[0]['email'] === $owner->email
            && $after[0]['display_name'] === $renamed[0]['display_name'] && $after[0]['session_version'] > $before[0]['session_version']
            && password_get_info($after[0]['password_hash'])['algoName'] === 'argon2id'
            && password_verify($new, $after[0]['password_hash']), 'new password and revocation limited to own account');

        // Try writing from an already open tab before following any redirect on that device.
        $request($profile, $second, ['csrf_token' => $secondToken, 'display_name' => 'Stale'], '/login');
        $request($password, $cookie, ['csrf_token' => $token] + $change, '/login');
        $request($profile, $renewed, ['csrf_token' => $token, 'display_name' => 'Stale'], 403);
        $request($password, $renewed, [
            'csrf_token' => $token, 'current_password' => $new, 'new_password' => $current, 'password_repeat' => $current,
        ], 403);
        $request($settings, $second, null, '/login');
        $request('/library', $cookie, null, '/login');
        $request('/library', $renewed, null, 200);
        $request($settings, $independent, null, 200);
        $login($owner->email, $current, false);
        $login($owner->email, trim($new), false);
        $fresh = $login($owner->email, $new);
        $request($settings, $fresh, null, 200);
        checkDatabaseResult($accounts() === $after, 'stale forms and cookies cannot write');

        rewind($log);
        $diagnostics = stream_get_contents($log);
        checkDatabaseResult($diagnostics !== false && $diagnostics !== '', 'isolated HTTP server log captured');
        foreach ([...$secrets, $owner->email, $other->email, $token, $secondToken, formToken($updated)] as $secret) {
            checkDatabaseResult(!str_contains($diagnostics, $secret), 'no passwords, tokens or emails in server logs');
        }
    });
});
