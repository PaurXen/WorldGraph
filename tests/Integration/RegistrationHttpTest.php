<?php

declare(strict_types=1);

use WorldGraph\Core\Database\MigrationRunner;

require __DIR__ . '/AuthHttpTestSupport.php';

inTestSchema('Registration HTTP tests', static function (PDO $pdo, string $schema): void {
    withAuthServer($schema, static function (string $base) use ($pdo): void {
        $root = dirname(__DIR__, 2);
        [$cookie, $token, $form] = openAuthForm($base, '/register');
        [$otherCookie, $otherToken, $english] = openAuthForm($base, '/register?lang=en');
        foreach ([$form, $english] as $html) {
            checkDatabaseResult(substr_count($html, 'autocomplete="new-password"') === 2, 'password controls');
        }
        checkDatabaseResult(str_contains($form, 'Utwórz konto') && str_contains($form, 'action="/register" method="post"'), 'Polish form');
        checkDatabaseResult(str_contains($english, 'Create account') && str_contains($english, 'action="/register?lang=en"'), 'English form');
        checkDatabaseResult($token !== $otherToken && $cookie !== $otherCookie, 'separate sessions');
        $password = ' ż' . bin2hex(random_bytes(16)) . ' ';
        $fields = [
            'display_name' => ' Łucja ', 'email' => ' Ada@Example.invalid ',
            'password' => $password, 'password_repeat' => $password,
        ];
        $post = static function (array $values, int $status, string $session, string $path = '/register') use ($base, $password): array {
            $response = requestHttp($base, 'POST', $path, http_build_query($values), [$session]);
            checkDatabaseResult($response['status'] === $status, "expected HTTP $status, got " . $response['status']);
            foreach ([$password, 'SQLSTATE', 'Stack trace:', 'password_hash', 'Fatal error:'] as $secret) {
                checkDatabaseResult(!str_contains($response['body'], $secret), 'safe form response');
            }
            return $response;
        };
        foreach ([$fields, ['csrf_token' => ''] + $fields, ['csrf_token' => [$token]] + $fields, ['csrf_token' => $otherToken] + $fields] as $input) {
            $denied = $post($input, 403, $cookie);
            checkDatabaseResult(str_contains($denied['body'], 'potwierdzić sesji'), 'CSRF feedback');
        }
        $valid = ['csrf_token' => $token] + $fields;
        foreach ([
            ['display_name' => '  '], ['display_name' => str_repeat('a', 101)], ['email' => 'invalid'],
            ['password' => 'short', 'password_repeat' => 'short'], ['password_repeat' => 'mismatch'],
            ['display_name' => ['bad']], ['email' => ['bad']], ['password' => ['bad']], ['password_repeat' => ['bad']],
        ] as $invalid) {
            $response = $post($invalid + $valid, 422, $cookie);
            checkDatabaseResult(str_contains($response['body'], 'aria-invalid="true"'), 'field marked invalid');
        }
        $empty = $post(['csrf_token' => $token], 422, $cookie);
        checkDatabaseResult(substr_count($empty['body'], 'aria-invalid="true"') === 4, 'four missing fields');
        $bad = $post(['display_name' => '<b>"Ada"</b>', 'password_repeat' => 'mismatch'] + $valid, 422, $cookie);
        checkDatabaseResult(str_contains($bad['body'], '&lt;b&gt;&quot;Ada&quot;&lt;/b&gt;') && str_contains($bad['body'], 'Ada@Example.invalid'), 'safe redisplay');
        checkDatabaseResult(preg_match('~<input[^>]*type="password"[^>]*\svalue=~', $bad['body']) === 0, 'empty passwords');
        $badEnglish = $post(['csrf_token' => $otherToken, 'email' => 'bad'] + $fields, 422, $otherCookie, '/register?lang=en');
        checkDatabaseResult(str_contains($badEnglish['body'], 'Enter a valid email address'), 'English validation');
        // The new schema has no tables yet. Validation works, but a real write must fail safely.
        $unavailable = $post($valid, 500, $cookie);
        checkDatabaseResult(str_contains($unavailable['body'], 'Błąd serwera')
            && !str_contains($unavailable['body'], 'Ada@Example.invalid')
            && !str_contains($unavailable['body'], $token), 'safe database error');
        (new MigrationRunner($pdo, $root . '/database/migrations'))->migrate();
        $post(['csrf_token' => $otherToken] + $fields, 403, $cookie);
        $post(['email' => 'bad'] + $valid, 422, $cookie);
        checkDatabaseResult($pdo->query('SELECT count(*) FROM users')->fetchColumn() === 0, 'no invalid writes');
        // Force just the second write to fail in this isolated schema.
        $pdo->exec('ALTER TABLE account_tokens ADD CONSTRAINT reject_test_token CHECK (false)');
        $post($valid, 500, $cookie);
        checkDatabaseResult($pdo->query('SELECT count(*) FROM users')->fetchColumn() === 0,
            'token storage failure rolled back the account');
        $pdo->exec('ALTER TABLE account_tokens DROP CONSTRAINT reject_test_token');
        $created = $post($valid, 303, $cookie);
        checkDatabaseResult($created['headers']['location'] === ['/login'] && $created['body'] === '', 'redirect after registration');
        $accounts = $pdo->query('SELECT * FROM users')->fetchAll();
        checkDatabaseResult(count($accounts) === 1 && $accounts[0]['display_name'] === 'Łucja' && $accounts[0]['email'] === 'Ada@Example.invalid', 'normalized account');
        checkDatabaseResult($accounts[0]['email_verified_at'] === null, 'registration awaits verification');
        $hash = $accounts[0]['password_hash'];
        checkDatabaseResult(password_get_info($hash)['algoName'] === 'argon2id' && password_verify($password, $hash)
            && !password_verify(trim($password), $hash), 'Argon2id verification with original spaces');
        $login = static fn (string $session): string => requestHttp($base, 'GET', '/login', null, [$session])['body'];
        $notice = 'Formularz został przyjęty';
        checkDatabaseResult(!str_contains($login($otherCookie), $notice), 'notice isolated by session');
        $first = $login($cookie);
        checkDatabaseResult(str_contains($first, $notice) && str_contains($first, 'action="/login"') && !str_contains($login($cookie), $notice), 'one-time notice on the login form');
        $replacement = bin2hex(random_bytes(16));
        $duplicate = $post([
            'email' => 'ADA@example.INVALID', 'display_name' => 'Another',
            'password' => $replacement, 'password_repeat' => $replacement,
        ] + $valid, 303, $cookie);
        $afterDuplicate = $login($cookie);
        checkDatabaseResult($duplicate['headers']['location'] === ['/login'] && $duplicate['body'] === '' && $afterDuplicate === $first, 'neutral duplicate response');
        checkDatabaseResult($pdo->query('SELECT * FROM users')->fetchAll() === $accounts, 'duplicate left account unchanged');

        $rejected = $post([
            'csrf_token' => formToken($afterDuplicate), 'email' => $accounts[0]['email'], 'password' => $replacement,
        ], 422, $cookie, '/login');
        checkDatabaseResult(str_contains($rejected['body'], 'Nieprawidłowy adres e-mail lub hasło')
            && !str_contains($rejected['body'], $replacement), 'duplicate password rejected without disclosure');
        $library = requestHttp($base, 'GET', '/library', null, [$cookie]);
        checkDatabaseResult($library['status'] === 303 && $library['headers']['location'] === ['/login'],
            'duplicate password did not grant access');
        // The end-to-end verification suite exercises the actual link and confirmation.
        $pdo->exec('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP');
        $signedIn = $post([
            'csrf_token' => formToken($rejected['body']), 'email' => $accounts[0]['email'], 'password' => $password,
        ], 303, $cookie, '/login');
        checkDatabaseResult($signedIn['headers']['location'] === ['/library'], 'original password still works');
        $settings = requestHttp($base, 'GET', '/account/settings', null, [sessionCookie($signedIn)]);
        checkDatabaseResult($settings['status'] === 200 && str_contains($settings['body'], 'value="Łucja"')
            && str_contains($settings['body'], 'Ada@Example.invalid'), 'original profile after duplicate registration');

        $again = $post(['csrf_token' => $otherToken, 'email' => 'second@example.invalid'] + $fields, 303, $otherCookie, '/register?lang=en');
        checkDatabaseResult($again['headers']['location'] === ['/login?lang=en'] && $pdo->query('SELECT count(*) FROM users')->fetchColumn() === 2, 'shared display name and language redirect');
    });
});
