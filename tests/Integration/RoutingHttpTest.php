<?php

declare(strict_types=1);

require __DIR__ . '/HttpTestSupport.php';

$expect = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$readFixture = static function (string $path): string {
    $contents = @file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Could not read local fixture: ' . basename($path));
    }

    return $contents;
};

try {
    if (count($argv) > 2) {
        throw new RuntimeException('Usage: php tests/Integration/RoutingHttpTest.php [base-url]');
    }
    $baseUrl = rtrim($argv[1] ?? 'http://nginx', '/');
    $url = parse_url($baseUrl);
    if ($url === false
        || !in_array($url['scheme'] ?? '', ['http', 'https'], true)
        || ($url['host'] ?? '') === ''
        || isset($url['user'])
        || isset($url['pass'])
        || isset($url['path'])
        || isset($url['query'])
        || isset($url['fragment'])
    ) {
        throw new RuntimeException('Base URL must be an HTTP(S) origin without credentials, path, query or fragment.');
    }

    $projectRoot = dirname(__DIR__, 2);
    $css = $readFixture($projectRoot . '/public/assets/css/style.css');
    $tokensCss = $readFixture($projectRoot . '/public/assets/css/tokens.css');
    $componentsCss = $readFixture($projectRoot . '/public/assets/css/components.css');
    $navigationCss = $readFixture($projectRoot . '/public/assets/css/navigation.css');
    $authCss = $readFixture($projectRoot . '/public/assets/css/auth.css');
    $navigationJs = $readFixture($projectRoot . '/public/assets/js/navigation.js');
    $themeJs = $readFixture($projectRoot . '/public/assets/js/theme.js');
} catch (Throwable $error) {
    fwrite(STDERR, 'Routing HTTP tests: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}

$home = ['status' => 200, 'home' => true, 'charset' => 'utf-8'];
$emptyPhp = ['body' => '', 'charset' => 'utf-8'];
$methodNotAllowed = ['status' => 405, 'allow' => ['GET', 'HEAD'], 'error' => 405, 'charset' => 'utf-8'];
$notFound = ['status' => 404, 'error' => 404, 'charset' => 'utf-8'];
$tests = [
    'GET /' => $home,
    'GET /index.php' => $home,
    'GET /index.html' => $home,
    'GET /assets/css/style.css' => ['status' => 200, 'type' => 'text/css', 'body' => $css],
    'GET /assets/css/tokens.css' => ['status' => 200, 'type' => 'text/css', 'body' => $tokensCss],
    'GET /assets/css/components.css' => ['status' => 200, 'type' => 'text/css', 'body' => $componentsCss],
    'GET /assets/css/navigation.css' => ['status' => 200, 'type' => 'text/css', 'body' => $navigationCss],
    'GET /assets/css/preview.css' => ['status' => 404],
    'GET /assets/css/auth.css' => ['status' => 200, 'type' => 'text/css', 'body' => $authCss],
    'GET /register' => ['status' => 200, 'charset' => 'utf-8', 'guestPage' => true],
    'HEAD /register' => ['status' => 200, ...$emptyPhp],
    'POST /register' => ['status' => 403, 'charset' => 'utf-8'],
    'PUT /register' => [...$methodNotAllowed, 'allow' => ['GET', 'HEAD', 'POST']],
    'GET /verify-email' => ['status' => 200, 'charset' => 'utf-8', 'guestPage' => true,
        'contains' => ['action="/verify-email/resend"', 'name="csrf_token"', 'name="email"']],
    'HEAD /verify-email' => ['status' => 200, ...$emptyPhp],
    'POST /verify-email' => ['status' => 403, 'charset' => 'utf-8'],
    'PUT /verify-email' => [...$methodNotAllowed, 'allow' => ['GET', 'HEAD', 'POST']],
    'GET /verify-email/resend' => [...$methodNotAllowed, 'allow' => ['POST']],
    'HEAD /verify-email/resend' => ['status' => 405, 'allow' => ['POST'], ...$emptyPhp],
    'POST /verify-email/resend' => ['status' => 403, 'charset' => 'utf-8'],
    'GET /forgot-password' => ['status' => 200, 'charset' => 'utf-8', 'guestPage' => true,
        'contains' => ['action="/forgot-password"', 'name="csrf_token"', 'name="email"']],
    'HEAD /forgot-password' => ['status' => 200, ...$emptyPhp],
    'POST /forgot-password' => ['status' => 403, 'charset' => 'utf-8'],
    'PUT /forgot-password' => [...$methodNotAllowed, 'allow' => ['GET', 'HEAD', 'POST']],
    'GET /reset-password' => ['status' => 200, 'charset' => 'utf-8', 'guestPage' => true,
        'contains' => ['href="/forgot-password"']],
    'HEAD /reset-password' => ['status' => 200, ...$emptyPhp],
    'POST /reset-password' => ['status' => 403, 'charset' => 'utf-8'],
    'PUT /reset-password' => [...$methodNotAllowed, 'allow' => ['GET', 'HEAD', 'POST']],
    'GET /login' => ['status' => 200, 'charset' => 'utf-8', 'guestPage' => true,
        'contains' => ['href="/forgot-password"']],
    'HEAD /login' => ['status' => 200, ...$emptyPhp],
    'POST /login' => ['status' => 403, 'charset' => 'utf-8'],
    'PUT /login' => [...$methodNotAllowed, 'allow' => ['GET', 'HEAD', 'POST']],
    'GET /logout' => [...$methodNotAllowed, 'allow' => ['POST']],
    'POST /logout' => ['status' => 403, 'charset' => 'utf-8'],
    'GET /assets/js/navigation.js' => ['status' => 200, 'type' => ['application/javascript', 'text/javascript'], 'body' => $navigationJs],
    'GET /assets/js/theme.js' => ['status' => 200, 'type' => ['application/javascript', 'text/javascript'], 'body' => $themeJs],
    'GET /?q=myra&id=99' => $home,
    'GET /index.html?q=myra&id=99' => $home,
    'GET /?view=../composer.json&layout=../composer.json&title=%3Cscript%3Eunexpected%3C/script%3E' => $home,
    'HEAD /' => ['status' => 200, ...$emptyPhp],
    'HEAD /index.php' => ['status' => 200, ...$emptyPhp],
    'HEAD /index.html' => ['status' => 200, ...$emptyPhp],
    'HEAD /missing-page' => ['status' => 404, ...$emptyPhp],
    'HEAD /?q=%GG' => ['status' => 400, ...$emptyPhp],
    'POST /' => [...$methodNotAllowed, 'requestBody' => 'routing-http-test=1'],
    'POST /index.html' => [...$methodNotAllowed, 'requestBody' => 'routing-http-test=1'],
    'POST /index.php' => $methodNotAllowed,
    'PUT /' => $methodNotAllowed,
    'OPTIONS /' => $methodNotAllowed,
    'OPTIONS /index.html' => $methodNotAllowed,
    'DELETE /' => $methodNotAllowed,
    'PATCH /' => $methodNotAllowed,
    'GET /worlds/42?tab=graph' => $notFound,
    'POST /worlds/42?tab=graph' => [...$notFound, 'requestBody' => 'routing-http-test=1'],
    'GET /?q=%GG' => ['status' => 400, 'error' => 400, 'charset' => 'utf-8'],
    'GET /missing-page?message=%3Cscript%3Erequest-marker%3C/script%3E' => $notFound,
    'GET /.env' => ['status' => 403],
    'GET /assets/css/.gitkeep' => ['status' => 403],
    'GET /composer.json' => ['status' => 404],
    'GET /config/routes.php' => ['status' => 404],
    'GET /src/Core/Http/Router.php' => ['status' => 404],
    'GET /templates/home.php' => ['status' => 404],
    'GET /templates/layouts/main.php' => ['status' => 404],
    'GET /templates/partials/navigation.php' => ['status' => 404],
    'GET /vendor/autoload.php' => ['status' => 404],
    'GET /missing.php' => ['status' => 404],
    'GET /src/Controller/AccountController.php' => ['status' => 404],
    'GET /templates/library/index.php' => ['status' => 404],
    'GET /templates/account/overview.php' => ['status' => 404],
    'GET /templates/mail/verify-email.php' => ['status' => 404],
    'GET /templates/mail/reset-password.php' => ['status' => 404],
];

foreach (['about', 'graph', 'entities', 'events', 'consistency', 'settings'] as $tab) {
    $tests['GET /templates/worlds/' . $tab . '.php'] = ['status' => 404];
}
foreach ([
    '/preview', '/preview/discover', '/preview/library', '/preview/world',
    '/preview/world/graph', '/preview/world/entities', '/preview/world/events',
    '/preview/world/consistency', '/preview/world/settings', '/preview/account/settings',
    '/preview/login', '/preview/register', '/preview/world?role=creator&world_id=99',
    '/worlds/1', '/worlds/1/settings',
] as $path) {
    $tests['GET ' . $path] = $notFound;
}
$tests['HEAD /preview'] = ['status' => 404, ...$emptyPhp];
$tests['POST /preview/login'] = $notFound;

foreach (['/library', '/account/settings'] as $path) {
    $tests['GET ' . $path] = ['status' => 303, 'location' => '/login', ...$emptyPhp];
    $tests['HEAD ' . $path] = ['status' => 303, 'location' => '/login', ...$emptyPhp];
    $tests['POST ' . $path] = $methodNotAllowed;
}
foreach (['/account/settings/profile', '/account/settings/password'] as $path) {
    $tests['GET ' . $path] = [...$methodNotAllowed, 'allow' => ['POST']];
    $tests['HEAD ' . $path] = ['status' => 405, 'allow' => ['POST'], ...$emptyPhp];
    $tests['POST ' . $path] = ['status' => 303, 'location' => '/login', ...$emptyPhp];
}

foreach (['/', '/login', '/register', '/verify-email', '/forgot-password', '/reset-password'] as $path) {
    $tests['GET ' . $path . '?lang=en'] = [
        'status' => 200, 'locale' => 'en', 'charset' => 'utf-8', 'languageCookie' => 'en',
        'contains' => ['href="/login?lang=en"', 'href="/register?lang=en"'],
    ];
}
$tests['GET /login (stored English)'] = [
    'target' => '/login', 'status' => 200, 'locale' => 'en', 'charset' => 'utf-8',
    'requestHeaders' => ['Cookie: worldgraph_language=en'], 'languageCookie' => null,
];
$tests['GET /login?lang=pl (explicit Polish)'] = [
    'target' => '/login?lang=pl', 'status' => 200, 'locale' => 'pl', 'charset' => 'utf-8',
    'requestHeaders' => ['Cookie: worldgraph_language=en'], 'languageCookie' => 'pl',
];
$tests['GET /login?lang=fr (invalid language)'] = [
    'target' => '/login?lang=fr', 'status' => 200, 'locale' => 'en', 'charset' => 'utf-8',
    'requestHeaders' => ['Cookie: worldgraph_language=en'], 'languageCookie' => null,
];
$tests['GET /login?lang%5B%5D=pl (array language)'] = [
    'target' => '/login?lang%5B%5D=pl', 'status' => 200, 'locale' => 'en', 'charset' => 'utf-8',
    'requestHeaders' => ['Cookie: worldgraph_language=en'], 'languageCookie' => null,
];
$tests['GET /login (invalid cookie)'] = [
    'target' => '/login', 'status' => 200, 'locale' => 'pl', 'charset' => 'utf-8',
    'requestHeaders' => ['Cookie: worldgraph_language=..%2Fen'], 'languageCookie' => null,
];
$tests['GET /?lang=..%2Fcomposer.json'] = [
    'status' => 200, 'locale' => 'pl', 'charset' => 'utf-8', 'languageCookie' => null,
];
$tests['GET /missing-page?lang=en'] = [
    'status' => 404, 'locale' => 'en', 'charset' => 'utf-8', 'languageCookie' => 'en',
];
$tests['GET /?lang=en&q=%GG'] = [
    'status' => 400, 'locale' => 'en', 'charset' => 'utf-8', 'languageCookie' => 'en',
];
$tests['HEAD /login?lang=en'] = [
    'status' => 200, 'locale' => 'en', ...$emptyPhp, 'languageCookie' => null,
];
$tests['HEAD /missing-page?lang=en'] = [
    'status' => 404, 'locale' => 'en', ...$emptyPhp, 'languageCookie' => null,
];
$tests['POST /?lang=en'] = [
    'status' => 405, 'locale' => 'en', 'charset' => 'utf-8', 'allow' => ['GET', 'HEAD'],
    'languageCookie' => null, 'requestBody' => 'translation-test=1',
];
$tests['GET /resources/lang/en.php'] = ['status' => 404];

$failures = [];
$canonicalHome = null;
foreach ($tests as $name => $expected) {
    try {
        [$method, $target] = explode(' ', $name, 2);
        $target = $expected['target'] ?? $target;
        $response = requestHttp($baseUrl, $method, $target, $expected['requestBody'] ?? null, $expected['requestHeaders'] ?? []);
        $contentTypes = $response['headers']['content-type'] ?? [];
        $contentType = implode(', ', $contentTypes);
        $details = sprintf(
            'HTTP %d; Content-Type %s; %d bytes; SHA-256 %s',
            $response['status'],
            json_encode($contentType, JSON_INVALID_UTF8_SUBSTITUTE),
            strlen($response['body']),
            hash('sha256', $response['body']),
        );

        $expect($response['status'] === $expected['status'], 'Expected HTTP ' . $expected['status'] . '; ' . $details);
        if (isset($expected['location'])) {
            $expect(($response['headers']['location'] ?? []) === [$expected['location']], 'Unexpected redirect; ' . $details);
        }
        if ($expected['home'] ?? false) {
            $expect(!isset($response['headers']['set-cookie']), 'Public page started a session; ' . $details);
        }
        $expect(count($contentTypes) === 1, 'Expected one Content-Type header; ' . $details);
        $type = strtolower(trim(explode(';', $contentType, 2)[0]));
        $expectedTypes = (array) ($expected['type'] ?? 'text/html');
        $expect(in_array($type, $expectedTypes, true), 'Expected MIME type ' . implode(' or ', $expectedTypes) . '; ' . $details);

        if (isset($expected['charset'])) {
            $expect(
                preg_match('/(?:^|;)\s*charset\s*=\s*"?utf-8"?(?:\s*;|\s*$)/i', $contentType) === 1,
                'Expected UTF-8 charset; ' . $details,
            );
            $expect(($response['headers']['content-language'] ?? []) === [$expected['locale'] ?? 'pl'], 'Expected the selected Content-Language; ' . $details);
        }
        if (array_key_exists('body', $expected)) {
            $expect(
                $response['body'] === $expected['body'],
                sprintf(
                    'Expected %d bytes with SHA-256 %s; %s',
                    strlen($expected['body']),
                    hash('sha256', $expected['body']),
                    $details,
                ),
            );
        }
        if (($expected['home'] ?? false) || ($expected['guestPage'] ?? false) || isset($expected['error'])) {
            preg_match('~<head\b[^>]*>(.*?)</head>~is', $response['body'], $head);
            preg_match_all('~<script\b(?=[^>]*\bsrc=[\'"]/assets/js/theme\.js[\'"])[^>]*>~i', $response['body'], $themeScripts);
            $expect(count($themeScripts[0]) === 1 && str_contains($head[1] ?? '', $themeScripts[0][0]), 'Expected one theme initializer in the document head; ' . $details);
            $expect(preg_match('~\s(?:async|defer)(?:\s|=|>)|\stype\s*=\s*[\'"]module[\'"]~i', $themeScripts[0][0]) === 0, 'Initial theme execution must precede rendering; ' . $details);
            $firstStyle = preg_match('~<(?:style\b|link\b(?=[^>]*\brel=[\'"]stylesheet[\'"]))~i', $head[1], $styles, PREG_OFFSET_CAPTURE);
            $expect($firstStyle === 1 && strpos($head[1], $themeScripts[0][0]) < $styles[0][1], 'The theme initializer must precede styles; ' . $details);
            preg_match_all('~<button\b[^>]*\bid=[\'"]theme-toggle[\'"][^>]*>(.*?)</button>~is', $response['body'], $themeButtons);
            $expect(count($themeButtons[0]) === 1, 'Expected one shared theme button; ' . $details);
            $themeButton = $themeButtons[0][0];
            $expect(preg_match('~\stype=[\'"]button[\'"]~i', $themeButton) === 1, 'Theme switching must not submit a form; ' . $details);
            $expect(preg_match('~\saria-pressed=[\'"](?:true|false)[\'"]~i', $themeButton) === 1, 'Theme toggle needs an accessible pressed state; ' . $details);
            $expect(preg_match('~\shidden(?:\s|=|>)~i', $themeButton) === 1, 'Theme control must stay hidden until initialized; ' . $details);
            $expect(trim(html_entity_decode(strip_tags($themeButtons[1][0]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === 'Ciemny motyw', 'Theme toggle needs its stable accessible label; ' . $details);
        }
        if (($expected['home'] ?? false) || ($expected['guestPage'] ?? false)) {
            foreach (['html', 'head', 'body', 'nav', 'main', 'footer', 'h1'] as $element) {
                $expect(preg_match_all('~<' . $element . '\\b~i', $response['body']) === 1, 'Expected a single ' . $element . ' element; ' . $details);
                $expect(preg_match_all('~</' . $element . '\\s*>~i', $response['body']) === 1, 'Expected a single closing ' . $element . ' element; ' . $details);
            }
            foreach ([
                '<!DOCTYPE html>',
                '<html lang="pl">',
                '<link rel="stylesheet" href="/assets/css/style.css">',
                '<link rel="stylesheet" href="/assets/css/navigation.css">',
                '<script src="/assets/js/navigation.js" defer></script>',
                '<a class="skip-link" href="#main">',
                '<main id="main">',
                'aria-controls="main-navigation"',
                'id="main-navigation"',
                'href="/login"',
                'href="/register"',
            ] as $fragment) {
                $expect(str_contains($response['body'], $fragment), 'Missing expected guest page markup ' . json_encode($fragment, JSON_UNESCAPED_UNICODE) . '; ' . $details);
            }
            $expect(preg_match_all('~<header\b[^>]*\bdata-navigation\b~i', $response['body']) === 1, 'Expected one shared header; ' . $details);
            foreach (['href="/preview', '/assets/css/preview.css', 'href="/account/settings', 'href="/library', 'class="account-menu"'] as $fragment) {
                $expect(!str_contains($response['body'], $fragment), 'Unexpected guest navigation ' . $fragment . '; ' . $details);
            }
        }
        if ($expected['home'] ?? false) {
            $expect(str_contains($response['body'], '<title>Odkrywaj — WorldGraph</title>'), 'Unexpected home page title; ' . $details);
            if ($canonicalHome === null) {
                $canonicalHome = $response['body'];
            } else {
                $expect($response['body'] === $canonicalHome, 'Home aliases and query variants must return identical HTML; ' . $details);
            }
        }
        if (isset($expected['allow'])) {
            $allowed = array_map('trim', explode(',', implode(',', $response['headers']['allow'] ?? [])));
            sort($allowed, SORT_STRING);
            $expect($allowed === $expected['allow'], 'Unexpected Allow header; ' . $details);
        }
        if (array_key_exists('languageCookie', $expected)) {
            $cookies = $response['headers']['set-cookie'] ?? [];
            $languageCookies = array_values(array_filter($cookies, static fn (string $cookie): bool => str_starts_with($cookie, 'worldgraph_language=')));
            if ($expected['languageCookie'] === null) {
                $expect($languageCookies === [], 'Language must only be persisted for explicit valid GET selection; ' . $details);
            } else {
                $expect(count($languageCookies) === 1 && str_starts_with($languageCookies[0], 'worldgraph_language=' . $expected['languageCookie'] . ';'), 'Expected one language preference cookie; ' . $details);
                foreach (['path=/', 'httponly', 'samesite=lax'] as $attribute) {
                    $expect(str_contains(strtolower($languageCookies[0]), $attribute), 'Missing language cookie attribute ' . $attribute . '; ' . $details);
                }
            }
        }
        if (isset($expected['locale']) && $response['body'] !== '') {
            $expect(str_contains($response['body'], '<html lang="' . $expected['locale'] . '">'), 'Wrong document language; ' . $details);
            $expect(str_contains($response['body'], 'id="language-switcher"'), 'The guest language control is missing; ' . $details);
            $text = html_entity_decode(strip_tags($response['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $expect(preg_match('~\b(?:common|nav|home|discover|auth|errors|validation)\.[a-z_][a-z0-9_.]*\b~i', $text) !== 1, 'An untranslated key is visible; ' . $details);
            if ($expected['locale'] === 'en') {
                $expect(!str_contains($text, 'Ciemny motyw') && str_contains($text, 'Discover'), 'Shared navigation was not translated to English; ' . $details);
                foreach (['request-marker', 'Stack trace:', 'Fatal error:', 'Uncaught'] as $diagnostic) {
                    $expect(!str_contains($response['body'], $diagnostic), 'English response exposed diagnostics; ' . $details);
                }
            }
            foreach ($expected['contains'] ?? [] as $fragment) {
                $expect(str_contains($response['body'], $fragment), 'Missing language-preserving link; ' . $details);
            }
        }
        if (isset($expected['error'])) {
            $messages = [
                400 => 'Żądanie ma nieprawidłowy format.',
                404 => 'Nie znaleziono strony pod tym adresem.',
                405 => 'Ta metoda żądania jest niedozwolona.',
            ];
            foreach (['html', 'head', 'body', 'header', 'nav', 'main', 'footer', 'h1'] as $element) {
                $expect(preg_match_all('~<' . $element . '\\b~i', $response['body']) === 1, 'Expected one error page ' . $element . '; ' . $details);
            }
            foreach ([(string) $expected['error'], $messages[$expected['error']], 'Powrót do strony głównej', 'href="/"', '/assets/css/style.css'] as $fragment) {
                $expect(str_contains($response['body'], $fragment), 'Missing expected error page content; ' . $details);
            }
            foreach (['request-marker', '<script>', 'Stack trace:', 'Fatal error:', '/var/www/html/', 'Uncaught'] as $diagnostic) {
                $expect(!str_contains($response['body'], $diagnostic), 'Error page exposes unexpected diagnostic or request content; ' . $details);
            }
        }
    } catch (Throwable $error) {
        $failures[] = $name . ': ' . $error->getMessage();
    }
}

if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL);
    fprintf(STDERR, "Routing HTTP tests: %d of %d scenarios failed.\n", count($failures), count($tests));
    exit(1);
}

printf("Routing HTTP tests: %d scenarios passed.\n", count($tests));
