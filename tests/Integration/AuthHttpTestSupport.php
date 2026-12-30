<?php

declare(strict_types=1);

use WorldGraph\Core\Database\ConnectionProvider;
use WorldGraph\Core\Database\DatabaseConfig;

require __DIR__ . '/DatabaseTestSupport.php';
require __DIR__ . '/HttpTestSupport.php';

function withAuthServer(string $schema, Closure $test, bool $deliverMail = false): void
{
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
    $log = tmpfile();
    checkDatabaseResult(is_resource($log), 'capture HTTP server log');
    // Account mail tests explicitly opt into local delivery. Keep links on this isolated server.
    $environment = ['APP_URL' => $base, 'SMTP_PORT' => $deliverMail ? '1025' : '1'] + getenv();
    $server = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-S', $address, '-t', 'public', 'public/index.php'], [
        0 => ['pipe', 'r'], 1 => $log, 2 => ['redirect', 1],
    ], $pipes, $root, $environment);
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
        $test($base, $log);
    } finally {
        proc_terminate($server);
        proc_close($server);
        fclose($log);
    }
}

function sessionCookie(#[SensitiveParameter] array $response): string
{
    $cookies = $response['headers']['set-cookie'] ?? [];
    $cookie = array_find($cookies, static fn (string $line): bool => str_starts_with($line, 'worldgraph_session='));
    checkDatabaseResult(is_string($cookie), 'session cookie');
    $attributes = explode('; ', strtolower($cookie));
    foreach (['httponly', 'samesite=lax', 'path=/'] as $flag) {
        checkDatabaseResult(in_array($flag, $attributes, true), 'session cookie attributes');
    }
    checkDatabaseResult(!in_array('secure', $attributes, true)
        && preg_match('~;\\s*(?:expires|max-age|domain)=~i', $cookie) === 0, 'local HTTP session-only host cookie');
    return 'Cookie: ' . explode(';', $cookie, 2)[0];
}

function formToken(#[SensitiveParameter] string $html): string
{
    checkDatabaseResult(preg_match('~name="csrf_token" value="([^"]+)"~', $html, $token) === 1, 'form token');
    return $token[1];
}

/** @return array{string, string, string} Session header, CSRF token and form HTML. */
function openAuthForm(string $base, string $path): array
{
    $response = requestHttp($base, 'GET', $path);
    checkDatabaseResult($response['status'] === 200, 'anonymous form');
    checkDatabaseResult(in_array('no-store', $response['headers']['cache-control'] ?? [], true), 'uncached form');
    return [sessionCookie($response), formToken($response['body']), $response['body']];
}
