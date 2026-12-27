<?php

declare(strict_types=1);

use WorldGraph\Core\Http\Session;
use WorldGraph\Security\AuthGuard;
use WorldGraph\Security\CsrfToken;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$check = static function (bool $passed, string $label): void {
    if (!$passed) {
        throw new LogicException($label);
    }
};

$_SERVER['HTTPS'] = 'on';
Session::start();
try {
    $params = session_get_cookie_params();
    $check($params['secure'] && $params['httponly'] && $params['lifetime'] === 0
        && $params['path'] === '/' && $params['samesite'] === 'Lax', 'HTTPS session cookie');
    $check((int) ini_get('session.gc_maxlifetime') >= 7200, 'session retention covers the idle period');

    $guard = new AuthGuard(static fn () => throw new LogicException('Unexpected database access.'));
    foreach (['/account/settings', '/library', '/login', '//example.invalid', '/library?next=1', [], null] as $path) {
        $_SESSION['return_to'] = $path;
        $check($guard->loginDestination() === ($path === '/account/settings' ? $path : '/library'), 'safe return');
    }

    Session::signIn(42, 1);
    unset($_SESSION['session_version']);
    $check(Session::version() === 1, 'pre-migration session has the initial version');
    $token = CsrfToken::current();
    $oldId = session_id();
    $originalLogin = time() - 3600;
    $_SESSION['signed_in_at'] = $originalLogin;
    Session::renewAfterPasswordChange(2);
    $check(Session::userId() === 42 && Session::version() === 2, 'renewed account and version');
    $check(session_id() !== $oldId && !CsrfToken::matches($token), 'rotated session and token');
    $check($_SESSION['signed_in_at'] === $originalLogin, 'password change preserves the absolute lifetime');

    // Simulate elapsed time between requests without sleeping or changing the system clock.
    foreach ([
        'active session' => [86300, 7100, 42],
        'inactive for two hours' => [7200, 7200, null],
        'active for a day' => [86400, 1, null],
    ] as $label => [$age, $idle, $expectedId]) {
        Session::signIn(42, 2);
        $token = CsrfToken::current();
        $now = time();
        $_SESSION['signed_in_at'] = $now - $age;
        $_SESSION['last_activity'] = $now - $idle;
        session_write_close();
        Session::start();
        $check(Session::userId() === $expectedId, $label);
        $check(CsrfToken::matches($token) === ($expectedId !== null), 'CSRF lifetime');
        if ($expectedId !== null) {
            $check($_SESSION['last_activity'] >= $now && $_SESSION['signed_in_at'] === $now - $age, 'idle timer only');
        }
    }
} finally {
    Session::end();
}
echo "Session tests passed.\n";
