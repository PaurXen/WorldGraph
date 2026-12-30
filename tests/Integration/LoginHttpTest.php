<?php

declare(strict_types=1);

use WorldGraph\Core\Database\MigrationRunner;
use WorldGraph\Core\Database\SeedRunner;

require __DIR__ . '/AuthHttpTestSupport.php';

inTestSchema('Login HTTP tests', static function (PDO $pdo, string $schema): void {
    withAuthServer($schema, static function (string $base, $log) use ($pdo): void {
        $root = dirname(__DIR__, 2);
        $password = ' ż' . bin2hex(random_bytes(16)) . ' ';
        $demoPassword = bin2hex(random_bytes(5));
        $email = 'lena@example.invalid';
        $get = static fn (string $path, string $cookie): array => requestHttp($base, 'GET', $path, null, [$cookie]);
        $post = static function (string $path, string $cookie, array $fields, int $status) use ($base, $password, $demoPassword): array {
            $response = requestHttp($base, 'POST', $path, http_build_query($fields), [$cookie]);
            checkDatabaseResult($response['status'] === $status, "$path expected HTTP $status, got " . $response['status']);
            foreach ([trim($password), $demoPassword, '$argon2id$', 'SQLSTATE', 'Stack trace:', 'Fatal error:'] as $secret) {
                checkDatabaseResult(!str_contains($response['body'], $secret), 'safe form response');
            }
            return $response;
        };
        $redirect = static function (array $response, string $target): void {
            checkDatabaseResult($response['status'] === 303 && ($response['headers']['location'] ?? []) === [$target]
                && $response['body'] === '', 'expected redirect to ' . $target);
        };

        [$guest, $token, $form] = openAuthForm($base, '/login');
        [$other, $otherToken, $english] = openAuthForm($base, '/login?lang=en');
        checkDatabaseResult(str_contains($form, 'action="/login"') && str_contains($form, 'method="post"')
            && str_contains($form, 'autocomplete="username"') && str_contains($form, 'autocomplete="current-password"'), 'login controls');
        checkDatabaseResult(str_contains($english, 'action="/login?lang=en"') && str_contains($english, 'Sign in'), 'English login');

        // The absence of tables lets us verify that CSRF and input checks precede any account lookup.
        $credentials = ['email' => $email, 'password' => $password];
        foreach ([[], ['csrf_token' => ''], ['csrf_token' => [$token]], ['csrf_token' => $otherToken]] as $fields) {
            $post('/login', $guest, $fields + $credentials, 403);
        }
        $valid = ['csrf_token' => $token] + $credentials;
        $empty = $post('/login', $guest, ['csrf_token' => $token], 422);
        checkDatabaseResult(substr_count($empty['body'], 'aria-invalid="true"') === 2, 'missing login fields');
        foreach ([['email' => ['bad']], ['password' => ['bad']], ['password' => '']] as $fields) {
            $invalid = $post('/login', $guest, $fields + $valid, 422);
            checkDatabaseResult(str_contains($invalid['body'], 'aria-invalid="true"'), 'invalid login field');
        }
        $badEmail = '<b>"Łucja" & Ada</b>';
        $invalid = $post('/login', $guest, ['email' => $badEmail] + $valid, 422);
        checkDatabaseResult(str_contains($invalid['body'], 'aria-invalid="true"')
            && str_contains($invalid['body'], 'value="&lt;b&gt;&quot;Łucja&quot; &amp; Ada&lt;/b&gt;"')
            && !str_contains($invalid['body'], $badEmail), 'escaped email on login retry');
        $failure = $post('/login', $guest, $valid, 500);
        checkDatabaseResult(!str_contains($failure['body'], $email) && !str_contains($failure['body'], $token), 'safe lookup failure');

        (new MigrationRunner($pdo, $root . '/database/migrations'))->migrate();
        putenv("WORLDGRAPH_DEMO_PASSWORD=$demoPassword");
        (new SeedRunner($pdo, $root . '/database/seeds', $root . '/database/migrations'))->run();
        putenv('WORLDGRAPH_DEMO_PASSWORD');

        // A protected destination survives a HEAD request, registration and a failed login.
        $redirect($get('/account/settings?lang=en', $other), '/login?lang=en');
        $redirect(requestHttp($base, 'HEAD', '/library', null, [$other]), '/login');
        $register = $get('/register?lang=en', $other);
        $created = $post('/register?lang=en', $other, [
            'display_name' => 'Lena & Łukasz', 'csrf_token' => formToken($register['body']), 'password_repeat' => $password,
        ] + $credentials, 303);
        $redirect($created, '/login?lang=en');
        $login = $get('/login?lang=en', $other);
        $registered = ['csrf_token' => formToken($login['body']), 'email' => ' LENA@Example.invalid ', 'password' => $password];
        $post('/login', $guest, $registered, 403);
        $redirect($get('/library', $guest), '/login');
        $incorrect = $post('/login?lang=en', $other, ['password' => trim($password)] + $registered, 422);
        checkDatabaseResult(str_contains($incorrect['body'], 'Incorrect email address or password'), 'English credential feedback');

        $wrong = $post('/login', $guest, ['password' => trim($password)] + $valid, 422);
        $unknown = $post('/login', $guest, ['email' => 'missing@example.invalid'] + $valid, 422);
        checkDatabaseResult(str_contains($wrong['body'], 'Nieprawidłowy adres e-mail lub hasło')
            && str_replace($email, '', $wrong['body']) === str_replace('missing@example.invalid', '', $unknown['body']),
            'neutral failure for unknown account and wrong password');
        checkDatabaseResult(preg_match('~<input[^>]*type="password"[^>]*\svalue=~', $wrong['body']) === 0, 'empty password on retry');
        $redirect($get('/library', $guest), '/login');

        $pending = $post('/login?lang=en', $other, $registered, 422);
        $en = require $root . '/resources/lang/en.php';
        checkDatabaseResult(str_contains($pending['body'], $en['auth.error.unverified'])
            && str_contains($pending['body'], 'href="/verify-email?lang=en"'), 'pending login offers verification');
        $pdo->prepare('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE email = :email')
            ->execute(['email' => $email]);
        $signedIn = $post('/login?lang=en', $other, $registered, 303);
        $redirect($signedIn, '/account/settings?lang=en');
        $cookie = sessionCookie($signedIn);
        checkDatabaseResult($cookie !== $other, 'login regenerated session ID');
        $redirect($get('/account/settings', $other), '/login');
        $settings = $get('/account/settings?lang=en', $cookie);
        checkDatabaseResult($settings['status'] === 200 && str_contains($settings['body'], 'Account settings')
            && str_contains($settings['body'], $email) && str_contains($settings['body'], 'Lena &amp; Łukasz'), 'own account data');
        checkDatabaseResult(str_contains($settings['body'], 'aria-label="Account menu for Lena &amp; Łukasz"'),
            'English accessible name for the account menu');
        checkDatabaseResult(substr_count($settings['body'], 'href="/account/settings?lang=en" aria-current="page"') === 2,
            'both active settings links preserve the selected language');
        $library = $get('/library?lang=en', $cookie);
        checkDatabaseResult(str_contains($library['body'], 'Your library is empty')
            && str_contains($library['body'], 'href="/?lang=en"'), 'English library empty state and discovery link');
        $logoutToken = formToken($settings['body']);
        checkDatabaseResult($logoutToken !== $registered['csrf_token'], 'login rotated CSRF');
        foreach (['/login', '/register', '/verify-email'] as $path) {
            $redirect($get($path, $cookie), '/library');
            $redirect($post($path, $cookie, $valid, 303), '/library');
        }
        $redirect($post('/verify-email/resend', $cookie, $valid, 303), '/library');
        foreach (['/', '/library', '/account/settings'] as $path) {
            $page = $get($path, $cookie);
            checkDatabaseResult($page['status'] === 200 && in_array('no-store', $page['headers']['cache-control'] ?? [], true), 'uncached signed-in page');
            foreach (['href="/library"', 'href="/account/settings"', 'action="/logout"', 'aria-label="Menu konta Lena &amp; Łukasz"'] as $fragment) {
                checkDatabaseResult(str_contains($page['body'], $fragment), 'signed-in menu on ' . $path);
            }
            foreach (['nav', 'details'] as $element) {
                checkDatabaseResult(preg_match('~<' . $element . '\b[^>]*>(.*?)</' . $element . '>~s', $page['body'], $menu) === 1
                    && str_contains($menu[1], 'href="/account/settings"')
                    && str_contains($menu[1], 'href="/library"'), 'account links in ' . $element . ' on ' . $path);
                checkDatabaseResult(str_contains($menu[1], 'href="/account/settings" aria-current="page"') === ($path === '/account/settings'),
                    'active account tab on ' . $path);
            }
            if ($path === '/') {
                checkDatabaseResult(preg_match('~<main\b[^>]*>.*?href="/library".*?</main>~s', $page['body']) === 1,
                    'signed-in discovery offers the library');
            } elseif ($path === '/library') {
                checkDatabaseResult(str_contains($page['body'], 'Biblioteka jest pusta'), 'Polish library empty state');
            }
            foreach (['href="/login"', 'href="/register"', 'href="/preview', '$argon2id$', trim($password)] as $fragment) {
                checkDatabaseResult(!str_contains($page['body'], $fragment), 'safe signed-in page');
            }
        }

        // Demo accounts may predate the registration password policy. Query parameters cannot choose a redirect.
        [$demoGuest, $demoToken] = openAuthForm($base, '/login?return_to=https%3A%2F%2Fexample.invalid');
        $demo = $post('/login?next=%2F%2Fexample.invalid', $demoGuest, [
            'email' => 'ada@example.invalid', 'password' => $demoPassword, 'csrf_token' => $demoToken,
            'return_to' => '/account/settings', 'next' => '//example.invalid',
        ], 303);
        $redirect($demo, '/library');
        $demoCookie = sessionCookie($demo);
        $demoSettings = $get('/account/settings', $demoCookie);
        checkDatabaseResult(str_contains($demoSettings['body'], 'Ada Demo') && !str_contains($demoSettings['body'], $email), 'independent user sessions');
        $redirect($get('/library', $demoGuest), '/login');

        [$secondGuest, $secondToken] = openAuthForm($base, '/login');
        $secondLogin = $post('/login', $secondGuest, ['csrf_token' => $secondToken] + $credentials, 303);
        $secondCookie = sessionCookie($secondLogin);
        $secondSettings = $get('/account/settings', $secondCookie);
        checkDatabaseResult(str_contains($secondSettings['body'], $email), 'same account on a second device');

        foreach ([
            [], ['csrf_token' => ''], ['csrf_token' => [$logoutToken]],
            ['csrf_token' => $registered['csrf_token']], ['csrf_token' => formToken($secondSettings['body'])],
            ['csrf_token' => formToken($demoSettings['body'])],
        ] as $fields) {
            $post('/logout', $cookie, $fields, 403);
        }
        checkDatabaseResult($get('/library', $cookie)['status'] === 200, 'failed logout preserves session');
        $accounts = static fn (): array => $pdo->query('SELECT * FROM users ORDER BY id')->fetchAll();
        $beforeLogout = $accounts();
        $logout = $post('/logout?lang=en', $cookie, ['csrf_token' => $logoutToken], 303);
        $redirect($logout, '/?lang=en');
        $cookies = $logout['headers']['set-cookie'] ?? [];
        checkDatabaseResult(array_any($cookies, static fn (string $line): bool => str_starts_with($line, 'worldgraph_session=')
            && str_contains(strtolower($line), 'max-age=0') && str_contains(strtolower($line), 'path=/')), 'expired session cookie');
        checkDatabaseResult(!array_any($cookies, static fn (string $line): bool => str_starts_with($line, 'worldgraph_language=')), 'logout preserved language');

        // Submit the previously opened settings forms before any new page request.
        $newPassword = bin2hex(random_bytes(16));
        foreach ([
            'profile' => ['display_name' => 'Changed after logout'],
            'password' => ['current_password' => $password, 'new_password' => $newPassword, 'password_repeat' => $newPassword],
        ] as $section => $fields) {
            $response = $post("/account/settings/$section?lang=en", $cookie, ['csrf_token' => $logoutToken] + $fields, 303);
            $redirect($response, '/login?lang=en');
            checkDatabaseResult($accounts() === $beforeLogout, "no $section changes after logout");
        }

        foreach (['/library', '/account/settings'] as $path) {
            $redirect($get($path, $cookie), '/login');
        }
        $post('/logout', $cookie, ['csrf_token' => $logoutToken], 403);
        $public = $get('/', $cookie);
        checkDatabaseResult($public['status'] === 200 && str_contains($public['body'], 'href="/login"')
            && !str_contains($public['body'], 'Lena'), 'public access after logout');
        checkDatabaseResult($get('/library', $secondCookie)['status'] === 200, 'logout only affected one device');
        $redirect($post('/logout', $secondCookie, ['csrf_token' => formToken($secondSettings['body'])], 303), '/');
        checkDatabaseResult($get('/library', $demoCookie)['status'] === 200, 'independent demo session');
        $redirect($post('/logout', $demoCookie, ['csrf_token' => formToken($demoSettings['body'])], 303), '/');

        // The guard must also reject a session that still has the current version.
        [$oldGuest, $oldToken] = openAuthForm($base, '/login');
        $oldCookie = sessionCookie($post('/login', $oldGuest, ['csrf_token' => $oldToken] + $credentials, 303));
        $pdo->prepare('UPDATE users SET email_verified_at = NULL WHERE email = :email')->execute(['email' => $email]);
        $redirect($get('/library', $oldCookie), '/login');

        rewind($log);
        $diagnostics = stream_get_contents($log);
        checkDatabaseResult($diagnostics !== false && $diagnostics !== '', 'isolated HTTP server log captured');
        foreach ([trim($password), $newPassword, $demoPassword, '$argon2id$', $token, $logoutToken, substr($cookie, strlen('Cookie: worldgraph_session=')), $email] as $secret) {
            checkDatabaseResult(!str_contains($diagnostics, $secret), 'no credentials, tokens or personal data in server logs');
        }
    });
});
