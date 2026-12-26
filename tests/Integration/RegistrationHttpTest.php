<?php

declare(strict_types=1);

use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\Database\DatabaseConfig;
use WorldGraph\Core\Database\MigrationRunner;

require __DIR__ . '/DatabaseTestSupport.php';
require __DIR__ . '/HttpTestSupport.php';

inTestSchema('Registration HTTP tests', static function (PDO $pdo, string $schema): void {
    $root = dirname(__DIR__, 2);
    // Both the probe and the isolated HTTP process must use only this suite's schema.
    putenv("PGOPTIONS=-c search_path=$schema");
    $probe = (new ConnectionProvider(DatabaseConfig::fromEnvironment()))->getConnection();
    checkDatabaseResult($probe->query('SELECT current_schema()')->fetchColumn() === $schema, 'HTTP schema isolation');
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    checkDatabaseResult(is_resource($socket), 'reserve a local port');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    checkDatabaseResult(is_string($address), 'read local port');
    $base = 'http://' . $address;
    $server = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-S', $address, '-t', 'public', 'public/index.php'], [
        0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1],
    ], $pipes, $root);
    checkDatabaseResult(is_resource($server), 'start isolated HTTP server');
    fclose($pipes[0]);
    try {
        $deadline = microtime(true) + 5;
        do {
            $ready = @stream_socket_client('tcp://' . $address, $code, $reason, 0.1);
            if ($ready) {
                fclose($ready);
                break;
            }
            usleep(25000);
        } while (microtime(true) < $deadline && proc_get_status($server)['running']);
        checkDatabaseResult($ready !== false && proc_get_status($server)['running'], 'HTTP server ready');

        $open = static function (string $path) use ($base): array {
            $response = requestHttp($base, 'GET', $path);
            $cookie = $response['headers']['set-cookie'] ?? [];
            $cookie = array_find($cookie, static fn (string $line): bool => str_starts_with($line, 'worldgraph_session='));
            checkDatabaseResult($response['status'] === 200 && is_string($cookie), 'anonymous session cookie');
            foreach (['httponly', 'samesite=lax', 'path=/'] as $flag) {
                checkDatabaseResult(str_contains(strtolower($cookie), $flag), 'session cookie attributes');
            }
            checkDatabaseResult(in_array('no-store', $response['headers']['cache-control'] ?? [], true), 'uncached form');
            checkDatabaseResult(preg_match('~name="csrf_token" value="([^"]+)"~', $response['body'], $token) === 1, 'form token');
            checkDatabaseResult(substr_count($response['body'], 'autocomplete="new-password"') === 2, 'password controls');
            return ['Cookie: ' . explode(';', $cookie, 2)[0], $token[1], $response['body']];
        };
        [$cookie, $token, $form] = $open('/register');
        [$otherCookie, $otherToken, $english] = $open('/register?lang=en');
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
        $created = $post($valid, 303, $cookie);
        checkDatabaseResult($created['headers']['location'] === ['/login'] && $created['body'] === '', 'redirect after registration');
        $accounts = $pdo->query('SELECT * FROM users')->fetchAll();
        checkDatabaseResult(count($accounts) === 1 && $accounts[0]['display_name'] === 'Łucja' && $accounts[0]['email'] === 'Ada@Example.invalid', 'normalized account');
        $hash = $accounts[0]['password_hash'];
        checkDatabaseResult(password_get_info($hash)['algoName'] === 'argon2id' && password_verify($password, $hash)
            && !password_verify(trim($password), $hash), 'Argon2id verification with original spaces');
        $login = static fn (string $session): string => requestHttp($base, 'GET', '/login', null, [$session])['body'];
        $notice = 'Formularz został przyjęty';
        checkDatabaseResult(!str_contains($login($otherCookie), $notice), 'notice isolated by session');
        $first = $login($cookie);
        checkDatabaseResult(str_contains($first, $notice) && !str_contains($first, '<form') && !str_contains($login($cookie), $notice), 'one-time notice and informational login');
        $replacement = bin2hex(random_bytes(16));
        $duplicate = $post([
            'email' => 'ADA@example.INVALID', 'display_name' => 'Another',
            'password' => $replacement, 'password_repeat' => $replacement,
        ] + $valid, 303, $cookie);
        checkDatabaseResult($duplicate['headers']['location'] === ['/login'] && $duplicate['body'] === '' && $login($cookie) === $first, 'neutral duplicate response');
        checkDatabaseResult($pdo->query('SELECT * FROM users')->fetchAll() === $accounts, 'duplicate left account unchanged');
        $again = $post(['csrf_token' => $otherToken, 'email' => 'second@example.invalid'] + $fields, 303, $otherCookie, '/register?lang=en');
        checkDatabaseResult($again['headers']['location'] === ['/login?lang=en'] && $pdo->query('SELECT count(*) FROM users')->fetchColumn() === 2, 'shared display name and language redirect');
    } finally {
        proc_terminate($server);
        fclose($pipes[1]);
        proc_close($server);
    }
});
