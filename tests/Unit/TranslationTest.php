<?php

declare(strict_types=1);

use WorldGraph\Controller\BaseController;
use WorldGraph\Controller\ErrorController;
use WorldGraph\Controller\HomeController;
use WorldGraph\Core\I18n\LanguagePreference;
use WorldGraph\Core\I18n\Translator;
use WorldGraph\Core\Http\Router;
use WorldGraph\Core\Mail\PasswordResetMessage;
use WorldGraph\Core\Mail\VerificationMessage;
use WorldGraph\Core\View\ComponentRenderer;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$expect = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$expectException = static function (callable $operation) use ($expect): void {
    try {
        $operation();
    } catch (InvalidArgumentException) {
        return;
    }
    $expect(false, 'Expected InvalidArgumentException.');
};
$capture = static function (callable $operation): string {
    $level = ob_get_level();
    ob_start();
    try {
        $operation();
        $output = ob_get_contents();
        if ($output === false || ob_get_level() !== $level + 1) {
            throw new RuntimeException('Rendering did not preserve the output buffer.');
        }
        return $output;
    } finally {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
    }
};

$tests = [
    'supported languages are a fixed allowlist' => static function () use ($expect): void {
        $expect(Translator::supports('pl') && Translator::supports('en'), 'Both supported languages must be accepted.');
        foreach (['', 'PL', 'en-US', '../pl', 'php://filter', '<script>', [], ['en'], null, 1, true] as $value) {
            $expect(!Translator::supports($value), 'Unsupported language input was accepted.');
        }
    },
    'an invalid translator language cannot select a catalog path' => static function () use ($expectException): void {
        foreach (['../en', 'fr', 'php://filter', 'PL'] as $locale) {
            $expectException(static fn () => new Translator($locale));
        }
    },
    'explicit supported language takes precedence over the stored language' => static function () use ($expect): void {
        $expect(LanguagePreference::fromRequest(['lang' => 'en'], ['worldgraph_language' => 'pl']) === 'en', 'Explicit English must win.');
        $expect(LanguagePreference::fromRequest(['lang' => 'pl'], ['worldgraph_language' => 'en']) === 'pl', 'Explicit Polish must win.');
    },
    'invalid query values cannot replace a valid stored language' => static function () use ($expect): void {
        foreach (['fr', '../pl', ['pl'], '', null] as $value) {
            $expect(LanguagePreference::fromRequest(['lang' => $value], ['worldgraph_language' => 'en']) === 'en', 'Invalid query must fall back to the cookie.');
        }
    },
    'Polish is the default when no valid preference exists' => static function () use ($expect): void {
        $expect(LanguagePreference::fromRequest([], []) === 'pl', 'Missing preference must use Polish.');
        foreach (['fr', ['en'], '../en', null] as $value) {
            $expect(LanguagePreference::fromRequest([], ['worldgraph_language' => $value]) === 'pl', 'Invalid cookie must use Polish.');
        }
    },
    'catalog lookup uses the selected language' => static function () use ($expect): void {
        $translator = new Translator('en', ['greeting' => 'Hello'], ['greeting' => 'Cześć']);
        $expect($translator->locale() === 'en' && $translator->t('greeting') === 'Hello', 'Selected catalog was not used.');
    },
    'missing English keys fall back to Polish and unknown keys stay identifiable' => static function () use ($expect): void {
        $translator = new Translator('en', [], ['fallback.message' => 'Wiadomość']);
        $expect($translator->t('fallback.message') === 'Wiadomość', 'Polish fallback was not used.');
        $expect($translator->t('missing.key') === 'missing.key', 'An unknown key must remain identifiable.');
    },
    'interpolation treats replacement values as plain text' => static function () use ($expect): void {
        $translator = new Translator('en', ['message' => '{name} has {count} notes.'], []);
        $name = '<script>alert("translation")</script>';
        $expect($translator->t('message', ['name' => $name, 'count' => 3]) === $name . ' has 3 notes.', 'Parameters were changed or interpreted as markup.');
    },
    'malformed catalogs and parameters are rejected' => static function () use ($expectException): void {
        $expectException(static fn () => new Translator('en', ['message' => ['nested']], []));
        $translator = new Translator('en', ['message' => '{name}'], []);
        $expectException(static fn () => $translator->t('message', ['name' => ['nested']]));
        $expectException(static fn () => $translator->t('message', ['unnamed']));
    },
    'a translated field error escapes untrusted parameters' => static function () use ($expect): void {
        $translator = new Translator('en', ['validation.required' => '{field} is required.'], []);
        $error = $translator->t('validation.required', ['field' => '<img src=x onerror=alert(1)>']);
        $html = (new ComponentRenderer())->render('form-field', [
            'id' => 'translated-error', 'name' => 'name', 'label' => 'Name', 'error' => $error,
        ]);
        $expect(str_contains($html, '&lt;img src=x onerror=alert(1)&gt; is required.'), 'The translated parameter must be escaped at the output boundary.');
        $expect(!str_contains($html, '<img'), 'A validation parameter became executable HTML.');
        $expect(str_contains($html, 'aria-invalid="true"') && str_contains($html, 'aria-describedby="translated-error-error"'), 'The translated error lost its accessible field association.');
    },
    'ordinary local links remain stable without an explicit request preference' => static function () use ($expect): void {
        foreach (['pl', 'en'] as $locale) {
            $translator = new Translator($locale, [], []);
            $expect($translator->url('/library') === '/library', 'Cookie-backed navigation must retain the ordinary route.');
            $expect($translator->url('#main') === '#main', 'A fragment must remain a fragment.');
        }
    },
    'explicit language remains in navigation without relying on cookies' => static function () use ($expect): void {
        $translator = new Translator('en', [], [], true);
        $expect($translator->url('/library') === '/library?lang=en', 'Explicit language was lost from a local route.');
        $expect($translator->url('/account/settings?tab=profile#details') === '/account/settings?tab=profile&lang=en#details', 'Query or fragment was not preserved.');
        $expect($translator->url('#main') === '#main', 'An in-page fragment must not reload the page.');
    },
    'language navigation rejects external paths and header injection' => static function () use ($expectException): void {
        $translator = new Translator('en', [], [], true);
        foreach (['https://example.com/', '//example.com/', '/\\example.com/', "/login\r\nLocation: x"] as $path) {
            $expectException(static fn () => $translator->url($path));
        }
    },
    'both catalogs contain the same nonempty keys and parameters' => static function () use ($expect): void {
        $root = dirname(__DIR__, 2) . '/resources/lang/';
        $pl = require $root . 'pl.php';
        $en = require $root . 'en.php';
        $expect(is_array($pl) && is_array($en) && $pl !== [], 'Catalogs must be nonempty arrays.');
        $plKeys = array_keys($pl);
        $enKeys = array_keys($en);
        sort($plKeys, SORT_STRING);
        sort($enKeys, SORT_STRING);
        $expect($plKeys === $enKeys, 'PL and EN catalog keys differ.');
        foreach ($pl as $key => $value) {
            $expect(is_string($key) && is_string($value) && $value !== '' && is_string($en[$key]) && $en[$key] !== '', 'Catalog values must be nonempty text.');
            preg_match_all('~\{([a-zA-Z][a-zA-Z0-9_]*)\}~', $value, $plParameters);
            preg_match_all('~\{([a-zA-Z][a-zA-Z0-9_]*)\}~', $en[$key], $enParameters);
            sort($plParameters[1], SORT_STRING);
            sort($enParameters[1], SORT_STRING);
            $expect($plParameters[1] === $enParameters[1], 'Placeholder mismatch for ' . $key);
            $expect(preg_match('~</?[a-zA-Z][^>]*>~', $value . $en[$key]) !== 1, 'Catalogs must contain text rather than HTML: ' . $key);
        }
        $expect(isset($pl['validation.required'], $en['validation.required']), 'The shared required-field message is missing.');
    },
    'verification mail uses the requested language and preserves one link in each format' => static function () use ($expect): void {
        foreach (['pl' => '24 godziny', 'en' => '24 hours'] as $locale => $validity) {
            $url = 'https://worldgraph.example.invalid/verify-email?token=sample&lang=' . $locale;
            $mail = VerificationMessage::compose(new Translator($locale), $url);
            $expect(str_contains($mail['subject'], 'WorldGraph'), 'Missing verification subject.');
            $expect(str_contains($mail['text'], $validity) && str_contains($mail['html'], $validity), 'Incorrect language or lifetime.');
            $expect(str_contains($mail['html'], '<html lang="' . $locale . '">'), 'The message has the wrong language.');
            $expect(substr_count($mail['text'], $url) === 1, 'Plain text link missing or changed.');
            $expect(substr_count($mail['html'], 'href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"') === 1,
                'HTML link missing or escaped incorrectly.');
            $expect(!str_contains($mail['html'] . $mail['text'], 'auth.verify.'), 'The verification message contains untranslated keys.');
        }
    },
    'password recovery emails include a reset link only in the initial request' => static function () use ($expect): void {
        foreach (['pl' => '30 minut', 'en' => '30 minutes'] as $locale => $validity) {
            $translator = new Translator($locale);
            $url = 'https://worldgraph.example.invalid/reset-password?token=sample&lang=' . $locale;
            $request = PasswordResetMessage::request($translator, $url);
            $changed = PasswordResetMessage::changed($translator);
            foreach ([$request, $changed] as $message) {
                $expect(str_contains($message['subject'], 'WorldGraph'), 'Missing password recovery subject.');
                $expect(str_contains($message['html'], '<html lang="' . $locale . '">'), 'The email has the wrong language.');
                $expect(!str_contains(implode('', $message), 'auth.reset.'), 'The email contains untranslated keys.');
            }
            $expect(str_contains($request['text'], $validity) && str_contains($request['html'], $validity), 'Incorrect link lifetime.');
            $expect(substr_count($request['text'], $url) === 1, 'Plain text reset link missing or changed.');
            $expect(substr_count($request['html'], 'href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"') === 1,
                'HTML reset link missing or escaped incorrectly.');
            $expect($request['subject'] !== $changed['subject'] && !str_contains($changed['html'], 'href=')
                && !str_contains(implode('', $changed), 'token='), 'Password change notification contains a reset link.');
        }
    },
    'home and error pages render translated English interfaces' => static function () use ($capture, $expect): void {
        $previousStatus = http_response_code() ?: 200;
        try {
            $en = new Translator('en');
            $pages = [$capture(static fn () => (new HomeController($en))->index([], []))];
            foreach ([400, 404, 405, 500] as $status) {
                $pages[] = $capture(static fn () => (new ErrorController($en))->show($status));
            }
            foreach ($pages as $html) {
                $expect(str_contains($html, '<html lang="en">'), 'An English page has the wrong document language.');
                $expect(str_contains($html, 'id="language-switcher"'), 'The guest language control is missing.');
                $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $expect(!str_contains($text, 'Ciemny motyw'), 'The shared theme label was not translated.');
                $expect(preg_match('~\b(?:common|nav|home|discover|auth|errors|validation)\.[a-z_][a-z0-9_.]*\b~i', $text) !== 1, 'An untranslated key is visible.');
            }
        } finally {
            http_response_code($previousStatus);
        }
    },
    'language link names contain their visible labels and full language names' => static function () use ($capture, $expect): void {
        foreach (['pl', 'en'] as $locale) {
            $translator = new Translator($locale);
            $html = $capture(static fn () => (new HomeController($translator))->index([], []));
            $expect(preg_match('~<div\b[^>]*\bid="language-switcher"[^>]*>(.*?)</div>~s', $html, $switcher) === 1, 'The language selector is missing.');
            $expect(preg_match_all('~<a\b([^>]*)>(.*?)</a>~s', $switcher[1], $links, PREG_SET_ORDER) === 2, 'The selector must offer both languages.');
            foreach ($links as $link) {
                $visibleLabel = trim(html_entity_decode(strip_tags($link[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $language = match ($visibleLabel) {
                    'PL' => 'pl',
                    'EN' => 'en',
                    default => throw new RuntimeException('Unexpected visible language label.'),
                };
                $expect(preg_match('~\baria-label="([^"]*)"~', $link[1], $name) === 1, 'The language link needs an accessible name.');
                $accessibleName = html_entity_decode($name[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $expect(str_contains($accessibleName, $visibleLabel), 'The accessible name must contain the visible language label.');
                $expect(str_contains($accessibleName, $translator->t('common.language.' . $language)), 'The accessible name must include the full language name.');
            }
        }
    },
    'home uses a translated title and keeps the selected language on guest actions' => static function () use ($capture, $expect): void {
        foreach (['pl' => 'Odkrywaj', 'en' => 'Discover'] as $locale => $title) {
            $translator = new Translator($locale, null, null, true);
            $home = $capture(static fn () => (new HomeController($translator))->index([], []));
            $expect(str_contains($home, '<title>' . $title . ' — WorldGraph</title>'), 'Unexpected home page title.');
            $expect(preg_match('~<main\b[^>]*>(.*?)</main>~s', $home, $main) === 1, 'The main content is missing.');
            foreach (['/login', '/register'] as $path) {
                $expect(str_contains($main[1], 'href="' . $path . '?lang=' . $locale . '"'), 'Guest action lost the requested language.');
            }
        }
    },
    'route registration passes the request translator to page controllers' => static function () use ($capture, $expect): void {
        $router = new Router();
        $register = require dirname(__DIR__, 2) . '/config/routes.php';
        $register($router, new Translator('en'));
        foreach (['/', '/index.php', '/index.html'] as $path) {
            $route = $router->resolve('GET', $path);
            $html = $capture(static fn () => ($route['handler'])($route['parameters'], $route['query']));
            $expect(str_contains($html, '<html lang="en">'), 'The route lost its request translator: ' . $path);
        }
    },
    'view data cannot replace the request translator' => static function () use ($capture, $expect): void {
        $name = '_translation_test_' . bin2hex(random_bytes(12));
        $directory = dirname(__DIR__, 2) . '/templates/' . $name;
        if (!mkdir($directory, 0700)) {
            throw new RuntimeException('Could not create an isolated template fixture.');
        }
        $file = $directory . '/scope.php';
        try {
            if (file_put_contents($file, '<?php echo $translator->locale();') === false) {
                throw new RuntimeException('Could not write the isolated template fixture.');
            }
            $controller = new class(new Translator('en', [], [])) extends BaseController {
                public function show(string $view): void
                {
                    $this->render($view, ['translator' => 'pl']);
                }
            };
            $expect($capture(static fn () => $controller->show($name . '/scope')) === 'en', 'View data replaced the request translator.');
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
            rmdir($directory);
        }
    },
];

$failures = [];
foreach ($tests as $name => $test) {
    try {
        $test();
    } catch (Throwable $error) {
        $failures[] = $name . ': ' . $error->getMessage();
    }
}
if ($failures !== []) {
    fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL);
    fprintf(STDERR, "Translation tests: %d failures across %d scenarios.\n", count($failures), count($tests));
    exit(1);
}
printf("Translation tests: %d scenarios passed.\n", count($tests));
