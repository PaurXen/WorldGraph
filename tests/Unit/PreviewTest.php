<?php

declare(strict_types=1);

use WorldGraph\Controller\HomeController;
use WorldGraph\Controller\PreviewController;
use WorldGraph\Core\Http\Router;
use WorldGraph\Core\I18n\Translator;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$expect = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$capture = static function (callable $operation): string {
    $level = ob_get_level();
    ob_start();
    try {
        $operation();
        if (ob_get_level() !== $level + 1) {
            throw new RuntimeException('Rendering changed the caller output buffer.');
        }
        $output = ob_get_contents();
        if ($output === false) {
            throw new RuntimeException('Could not read the rendered page.');
        }
        return $output;
    } finally {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
    }
};

$attribute = static function (string $tag, string $name): ?string {
    if (preg_match('~\s' . preg_quote($name, '~') . '\s*=\s*([\'"])(.*?)\1~is', $tag, $matches) !== 1) {
        return null;
    }
    return html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
};

$hasAttribute = static fn (string $tag, string $name): bool => preg_match(
    '~\s' . preg_quote($name, '~') . '(?:\s|=|/?>)~i', $tag,
) === 1;

$paths = [
    'index' => '/preview',
    'discover' => '/preview/discover',
    'library' => '/preview/library',
    'world-about' => '/preview/world',
    'world-graph' => '/preview/world/graph',
    'world-entities' => '/preview/world/entities',
    'world-events' => '/preview/world/events',
    'world-consistency' => '/preview/world/consistency',
    'world-settings' => '/preview/world/settings',
    'account-settings' => '/preview/account/settings',
    'login' => '/preview/login',
    'register' => '/preview/register',
];
$worldPaths = array_intersect_key($paths, array_flip([
    'world-about', 'world-graph', 'world-entities', 'world-events', 'world-consistency',
]));
$preview = new PreviewController();
$render = static fn (string $page): string => $capture(static fn () => $preview->show($page));
$router = new Router();
$registerRoutes = require dirname(__DIR__, 2) . '/config/routes.php';
$registerRoutes($router);
$tests = [];

foreach ($paths as $page => $path) {
    $tests['preview page renders a complete labelled document: ' . $path] = static function () use ($render, $page, $expect): void {
        $html = $render($page);
        foreach (['html', 'head', 'body', 'main', 'footer', 'h1'] as $element) {
            $expect(preg_match_all('~<' . $element . '\b~i', $html) === 1, 'Expected one ' . $element . ' element.');
        }
        $expect(preg_match_all('~<header\b[^>]*\bclass=[\'"][^\'"]*\bsite-header\b[^\'"]*[\'"][^>]*>~i', $html) === 1, 'Expected one shared site header.');
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $expect(str_contains($text, 'Podgląd interfejsu'), 'The preview must identify itself in visible content.');
        $expect(str_contains($text, 'Dane przykładowe.'), 'The preview must identify its example data.');
        $expect(str_contains($text, 'zapis i logowanie są niedostępne'), 'The preview must explain its functional limits.');
        $expect(!str_contains($html, 'Stack trace:') && !str_contains($html, 'Fatal error:'), 'Preview rendering exposed diagnostics.');
        $styles = [];
        foreach (['tokens.css', 'components.css', 'navigation.css', 'style.css'] as $file) {
            $position = strpos($html, '/assets/css/' . $file);
            $expect($position !== false, 'A shared stylesheet is missing: ' . $file);
            $styles[] = $position;
        }
        $sorted = $styles;
        sort($sorted, SORT_NUMERIC);
        $expect($styles === $sorted, 'Shared stylesheets are in the wrong order.');
        $expect(str_contains($html, '/assets/css/preview.css'), 'The preview stylesheet is missing.');
        $expect(preg_match('~<script\b(?=[^>]*\bsrc=[\'"]/assets/js/navigation\.js[\'"])(?=[^>]*\bdefer(?:\s|>|=))[^>]*>~i', $html) === 1, 'Navigation must load as a deferred script.');
    };
}

$tests['route bindings keep each preview independent of query and path parameters'] = static function () use ($paths, $router, $render, $capture, $expect): void {
    foreach ($paths as $page => $path) {
        $route = $router->resolve('GET', $path . '?view=../composer.json&layout=../composer.json&role=creator&world_id=99&title=query-preview-marker');
        $expect($route['status'] === 200 && is_callable($route['handler']), 'Missing preview route: ' . $path);
        $html = $capture(static fn () => ($route['handler'])(['page' => '../composer.json'], $route['query']));
        $expect($html === $render($page), 'Request data changed the selected preview or its content: ' . $path);
        $expect(!str_contains($html, 'query-preview-marker'), 'Query content leaked into the preview.');
    }
};

$tests['unknown controller page identifiers fail without partial output'] = static function () use ($preview, $capture, $expect): void {
    foreach (['unknown', '../home', 'php://filter/resource=home', 'world-about/../settings', ''] as $page) {
        $caught = false;
        $html = $capture(static function () use ($preview, $page, &$caught): void {
            try {
                $preview->show($page);
            } catch (InvalidArgumentException) {
                $caught = true;
            }
        });
        $expect($caught && $html === '', 'Invalid preview identifier was accepted or emitted HTML.');
    }
};

$tests['preview routes support reads and reject write methods'] = static function () use ($paths, $router, $expect): void {
    foreach ($paths as $path) {
        foreach (['GET', 'HEAD'] as $method) {
            $expect($router->resolve($method, $path)['status'] === 200, 'A preview cannot be read with ' . $method . ': ' . $path);
        }
        foreach (['POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $method) {
            $route = $router->resolve($method, $path);
            $expect($route['status'] === 405 && $route['allowedMethods'] === ['GET', 'HEAD'], 'A preview accepted a write or lost its Allow contract: ' . $path);
        }
    }
};

$tests['unknown previews and unimplemented product routes remain unavailable'] = static function () use ($router, $expect): void {
    foreach ([
        '/preview/missing', '/preview/world/unknown', '/preview/world/42',
        '/library', '/login', '/register', '/account/settings', '/worlds/1', '/worlds/1/settings',
    ] as $path) {
        $expect($router->resolve('GET', $path)['status'] === 404, 'A real or unknown route was accidentally published: ' . $path);
    }
};

foreach ($worldPaths as $page => $path) {
    $tests['world tabs share destinations and identify the current tab: ' . $path] = static function () use ($render, $page, $path, $worldPaths, $attribute, $expect): void {
        $html = $render($page);
        preg_match_all('~<nav\b[^>]*>.*?</nav>~is', $html, $menus);
        $worldMenus = array_values(array_filter($menus[0], static fn (string $menu): bool => str_contains($menu, 'href="/preview/world/consistency"')));
        $expect(count($worldMenus) === 1, 'Expected one world tab navigation.');
        foreach ($worldPaths as $target) {
            $expect(str_contains($worldMenus[0], 'href="' . $target . '"'), 'A world tab destination is missing: ' . $target);
        }
        preg_match_all('~<a\b[^>]*>~i', $worldMenus[0], $anchors);
        $current = [];
        foreach ($anchors[0] as $anchor) {
            if ($attribute($anchor, 'aria-current') === 'page') {
                $current[] = $attribute($anchor, 'href');
            }
        }
        $expect($current === [$path], 'The current world tab is missing or ambiguous.');
    };
}

foreach (['login', 'register', 'account-settings', 'world-settings'] as $page) {
    $tests['write controls are inert in the preview: ' . $page] = static function () use ($render, $page, $hasAttribute, $attribute, $expect): void {
        $html = $render($page);
        $expect(preg_match('~<(?:input|select|textarea)\b~i', $html) === 1, 'Expected visible field previews.');
        $outsideDisabledGroups = preg_replace('~<fieldset\b(?=[^>]*\sdisabled(?:\s|=|>))[^>]*>.*?</fieldset>~is', '', $html);
        $expect(is_string($outsideDisabledGroups), 'Could not inspect disabled field groups.');
        preg_match_all('~<(?:input|select|textarea)\b[^>]*>~i', $outsideDisabledGroups, $controls);
        foreach ($controls[0] as $control) {
            $expect($hasAttribute($control, 'disabled'), 'A write field remains active in a preview.');
        }
        preg_match_all('~<button\b[^>]*>~i', $outsideDisabledGroups, $buttons);
        foreach ($buttons[0] as $button) {
            if ($attribute($button, 'type') === 'submit') {
                $expect($hasAttribute($button, 'disabled'), 'An active submit button remains in a preview.');
            }
        }
        preg_match_all('~<input\b[^>]*>~i', $html, $inputs);
        foreach ($inputs[0] as $input) {
            if ($attribute($input, 'type') === 'password') {
                $expect(($attribute($input, 'value') ?? '') === '', 'A preview contains a restored password.');
            }
        }
    };
}

$tests['the consistency preview is a placeholder rather than an analysis result'] = static function () use ($render, $expect): void {
    $text = html_entity_decode(strip_tags($render('world-consistency')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $expect(str_contains($text, 'TBI'), 'Consistency must identify its placeholder status.');
    $expect(!str_contains($text, 'wykryto 0') && !str_contains($text, '0 ostrzeżeń'), 'Consistency pretends to contain analysis results.');
};

$tests['the home page still renders its original demonstration content'] = static function () use ($capture, $expect): void {
    $html = $capture(static fn () => (new HomeController())->index([], []));
    foreach (['Twój świat.<br>Wszystko jest<br><em>połączone.</em>', 'id="idea"', 'id="world-preview"', 'Powiązania Elary w świecie Asteria'] as $fragment) {
        $expect(str_contains($html, $fragment), 'The existing demonstration content changed: ' . $fragment);
    }
};

foreach (['pl', 'en'] as $locale) {
    $tests['state examples are translated static presentations rather than live operations: ' . $locale] = static function () use ($locale, $capture, $expect, $attribute): void {
        $html = $capture(static fn () => (new PreviewController(new Translator($locale)))->show('index'));
        $matched = preg_match('~<section\b(?=[^>]*\bid=[\'"]interface-states[\'"])[^>]*>(.*?)</section>~is', $html, $section);
        $expect($matched === 1, 'The existing preview page has no state example section.');
        $gallery = $section[1];
        preg_match_all('~<[a-z][a-z0-9]*\b[^>]*\bdata-state-example=([\'"])([^\'"]+)\1[^>]*>~i', $gallery, $examples, PREG_OFFSET_CAPTURE);
        $states = array_column($examples[2], 0);
        sort($states, SORT_STRING);
        $expect($states === ['empty', 'error', 'loading', 'success'], 'Expected exactly one example of each of the four states.');

        foreach ($examples[0] as $index => [$tag, $offset]) {
            $start = $offset + strlen($tag);
            $end = $examples[0][$index + 1][1] ?? strlen($gallery);
            $sample = substr($gallery, $start, $end - $start);
            $text = html_entity_decode(strip_tags($sample), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $examplePattern = $locale === 'pl' ? '~przykład|przykładow~iu' : '~example|sample~i';
            $expect(preg_match($examplePattern, $text) === 1, 'Each state must visibly identify itself as an example.');
            $expect(preg_match('~\b(?:states?|preview\.states)\.[a-z][a-z0-9_.-]*~i', $text) !== 1, 'An untranslated state key is visible.');
        }

        $expect(preg_match('~\srole\s*=\s*([\'"])(?:alert|status)\1~i', $gallery) !== 1, 'Static examples must not be live notifications.');
        $expect(preg_match('~\saria-(?:live|busy)\b~i', $gallery) !== 1, 'A demonstration must not announce changes or remain busy.');
        $expect(preg_match('~<(?:a|button|form|input|select|textarea|script)\b~i', $gallery) !== 1, 'The state gallery must not introduce actions, fields or scripts.');
        preg_match('~<span\b(?=[^>]*\bclass=[\'"][^\'"]*\bstate-loading-indicator\b[^\'"]*[\'"])[^>]*>~i', $gallery, $indicator);
        $expect(isset($indicator[0]) && $attribute($indicator[0], 'aria-hidden') === 'true', 'The loading decoration must be hidden from assistive technology.');
        $galleryText = html_entity_decode(strip_tags($gallery), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $otherLanguageMarker = $locale === 'pl' ? '~\b(?:Loading|Success|Error)\b~' : '~\b(?:Ładowanie|Powodzenie|Błąd)\b~u';
        $expect(preg_match($otherLanguageMarker, $galleryText) !== 1, 'A state label is still displayed in the other language.');
    };
}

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
    fprintf(STDERR, "Preview tests: %d failures across %d scenarios.\n", count($failures), count($tests));
    exit(1);
}
printf("Preview tests: %d scenarios passed.\n", count($tests));
