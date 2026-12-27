<?php

declare(strict_types=1);

use WorldGraph\Controller\HomeController;
use WorldGraph\Core\View\ComponentRenderer;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$expect = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$contains = static function (string $html, string $fragment) use ($expect): void {
    $expect(str_contains($html, $fragment), 'Expected HTML fragment: ' . $fragment);
};

$openingTag = static function (string $html, string $tag) use ($expect): string {
    $matched = preg_match('~<' . preg_quote($tag, '~') . '\b[^>]*>~i', $html, $matches);
    $expect($matched === 1, 'Expected a ' . $tag . ' element.');

    return $matches[0];
};

$hasAttribute = static function (string $tag, string $name): bool {
    return preg_match('~\s' . preg_quote($name, '~') . '(?:\s|=|/?>)~i', $tag) === 1;
};

$attribute = static function (string $tag, string $name) use ($expect): string {
    $matched = preg_match('~\s' . preg_quote($name, '~') . '\s*=\s*([\'"])(.*?)\1~is', $tag, $matches);
    $expect($matched === 1, 'Expected an attribute: ' . $name);

    return html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
};

$invalid = static function (callable $operation) use ($expect): void {
    $initialLevel = ob_get_level();
    ob_start();
    try {
        $caught = false;
        try {
            $operation();
        } catch (InvalidArgumentException) {
            $caught = true;
        }
        $expect($caught, 'Expected InvalidArgumentException.');
        $expect(ob_get_level() === $initialLevel + 1, 'Invalid input changed the surrounding output buffer.');
        $expect(ob_get_contents() === '', 'Invalid input emitted partial HTML.');
    } finally {
        while (ob_get_level() > $initialLevel) {
            ob_end_clean();
        }
    }
};

$components = new ComponentRenderer();
$field = ['id' => 'world-name', 'name' => 'world_name', 'label' => 'Nazwa świata'];
$payload = '<script>alert("test")</script> & "tekst"';
$escapedPayload = htmlspecialchars($payload, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$tests = [
    'render returns HTML without emitting or changing the caller buffer' => static function () use ($components, $expect, $contains): void {
        $initialLevel = ob_get_level();
        ob_start();
        try {
            echo 'outer-marker';
            $html = $components->render('button', ['label' => 'Zapisz']);
            $expect(ob_get_level() === $initialLevel + 1, 'Rendering changed the caller buffer level.');
            $expect(ob_get_contents() === 'outer-marker', 'Rendering emitted component output directly.');
            $contains($html, 'Zapisz');
        } finally {
            while (ob_get_level() > $initialLevel) {
                ob_end_clean();
            }
        }
    },
    'a button defaults to a non-submitting native button' => static function () use ($components, $openingTag, $attribute, $expect): void {
        $html = $components->render('button', ['label' => 'Dalej']);
        $tag = $openingTag($html, 'button');
        $expect($attribute($tag, 'type') === 'button', 'Default buttons must not submit a form.');
    },
    'links retain root-relative query values and escape HTML attributes' => static function () use ($components, $openingTag, $attribute, $expect, $contains): void {
        $url = '/worlds/1?view=about&lang=pl';
        $html = $components->render('button', ['label' => 'Otwórz', 'href' => $url]);
        $expect($attribute($openingTag($html, 'a'), 'href') === $url, 'The local link changed.');
        $contains($html, '&amp;lang=pl');
    },
    'fragment links can navigate within the current page' => static function () use ($components, $openingTag, $attribute, $expect): void {
        $html = $components->render('button', ['label' => 'Opis', 'href' => '#idea']);
        $expect($attribute($openingTag($html, 'a'), 'href') === '#idea', 'Fragment links are not preserved.');
    },
    'unsafe and external link destinations are rejected' => static function () use ($components, $invalid): void {
        foreach (['javascript:alert(1)', 'data:text/html,test', 'https://example.com/', '//example.com/', '/\\example.com', '/path with space', "/path\nnext", "\t/path", 'relative/path'] as $url) {
            $invalid(static fn () => $components->render('button', ['label' => 'Otwórz', 'href' => $url]));
        }
    },
    'button labels and text icons cannot inject markup' => static function () use ($components, $payload, $escapedPayload, $contains, $expect): void {
        $html = $components->render('button', ['label' => $payload, 'icon' => $payload]);
        $contains($html, $escapedPayload);
        $expect(!str_contains($html, '<script>'), 'Button text became executable markup.');
        $expect(substr_count($html, $escapedPayload) === 2, 'The label or icon was not escaped.');
    },
    'submit and reset actions keep their native types' => static function () use ($components, $openingTag, $attribute, $expect): void {
        foreach (['submit', 'reset'] as $type) {
            $html = $components->render('button', ['label' => 'Akcja', 'type' => $type]);
            $expect($attribute($openingTag($html, 'button'), 'type') === $type, 'Native button type changed.');
        }
    },
    'disabled native buttons use the native disabled attribute' => static function () use ($components, $openingTag, $hasAttribute, $expect): void {
        $tag = $openingTag($components->render('button', ['label' => 'Zapisz', 'disabled' => true]), 'button');
        $expect($hasAttribute($tag, 'disabled'), 'A disabled button remains actionable.');
    },
    'disabled links have no navigable href or keyboard tab stop' => static function () use ($components, $openingTag, $hasAttribute, $attribute, $expect): void {
        $tag = $openingTag($components->render('button', ['label' => 'Otwórz', 'href' => '/', 'disabled' => true]), 'a');
        $expect(!$hasAttribute($tag, 'href'), 'A disabled link still has a destination.');
        $expect($attribute($tag, 'aria-disabled') === 'true', 'Disabled links are not announced.');
        $expect($attribute($tag, 'tabindex') === '-1', 'A disabled link remains in the tab order.');
    },
    'links cannot masquerade as form submit buttons' => static function () use ($components, $invalid): void {
        $invalid(static fn () => $components->render('button', ['label' => 'Zapisz', 'href' => '/', 'type' => 'submit']));
    },
    'component names cannot select arbitrary files' => static function () use ($components, $invalid): void {
        foreach (['../home', '../../composer.json', '/button', 'button.php', 'layouts/main', 'unknown'] as $name) {
            $invalid(static fn () => $components->render($name, ['label' => 'Test']));
        }
    },
    'unknown parameters are rejected instead of becoming HTML attributes' => static function () use ($components, $field, $invalid): void {
        foreach ([
            ['button', ['label' => 'Test', 'onclick' => 'alert(1)']],
            ['form-field', $field + ['onfocus' => 'alert(1)']],
            ['alert', ['message' => 'Test', 'html' => '<script>']],
            ['card', ['title' => 'Test', 'content' => '<script>']],
        ] as [$name, $props]) {
            $invalid(static fn () => $components->render($name, $props));
        }
    },
    'presentation parameters have strict types and allowed variants' => static function () use ($components, $field, $invalid): void {
        foreach ([
            ['button', ['label' => ['Test']]],
            ['button', ['label' => '', 'variant' => 'primary']],
            ['button', ['label' => 'Test', 'disabled' => 'false']],
            ['button', ['label' => 'Test', 'variant' => 'invented']],
            ['form-field', array_replace($field, ['required' => 1])],
            ['alert', ['message' => 'Test', 'variant' => 'invented']],
            ['card', ['title' => 'Test', 'headingLevel' => '3']],
        ] as [$name, $props]) {
            $invalid(static fn () => $components->render($name, $props));
        }
    },
    'text fields associate their label and preserve escaped values' => static function () use ($components, $field, $payload, $openingTag, $attribute, $expect, $contains, $escapedPayload): void {
        $html = $components->render('form-field', array_replace($field, ['label' => $payload, 'value' => $payload]));
        $input = $openingTag($html, 'input');
        $expect($attribute($openingTag($html, 'label'), 'for') === 'world-name', 'Label is not associated with its field.');
        $expect($attribute($input, 'id') === 'world-name', 'Field ID changed.');
        $expect($attribute($input, 'name') === 'world_name', 'Field submission name changed.');
        $expect($attribute($input, 'value') === $payload, 'Field value changed during escaping.');
        $contains($html, $escapedPayload);
        $expect(!str_contains($html, '<script>'), 'Field content injected markup.');
    },
    'help and error text are linked to the field through accessible IDs' => static function () use ($components, $field, $openingTag, $attribute, $expect, $contains): void {
        $html = $components->render('form-field', $field + ['help' => 'Podaj nazwę.', 'error' => 'Nazwa jest wymagana.']);
        $input = $openingTag($html, 'input');
        $ids = preg_split('/\s+/', trim($attribute($input, 'aria-describedby')));
        $expect(in_array('world-name-help', $ids, true), 'Help text is not associated with the control.');
        $expect(in_array('world-name-error', $ids, true), 'Error text is not associated with the control.');
        $expect($attribute($input, 'aria-invalid') === 'true', 'Invalid fields are not identified.');
        $contains($html, 'id="world-name-help"');
        $contains($html, 'id="world-name-error"');
    },
    'fields without descriptions do not reference nonexistent helper elements' => static function () use ($components, $field, $openingTag, $hasAttribute, $expect): void {
        $input = $openingTag($components->render('form-field', $field), 'input');
        $expect(!$hasAttribute($input, 'aria-describedby'), 'The field references absent descriptive text.');
        $expect(!$hasAttribute($input, 'aria-invalid'), 'A valid field is marked invalid.');
    },
    'textarea content is text rather than nested markup' => static function () use ($components, $field, $payload, $contains, $expect): void {
        $value = $payload . "\nDrugi wiersz";
        $html = $components->render('form-field', $field + ['type' => 'textarea', 'value' => $value, 'rows' => 5]);
        $contains($html, htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        $expect(!str_contains($html, '<script>'), 'Textarea content escaped its element.');
        $contains($html, 'rows="5"');
    },
    'select fields preserve the selected string value and escape option labels' => static function () use ($components, $field, $payload, $escapedPayload, $contains, $expect): void {
        $html = $components->render('form-field', $field + [
            'type' => 'select',
            'value' => '0',
            'options' => [['value' => '', 'label' => 'Wybierz'], ['value' => '0', 'label' => $payload], ['value' => '1', 'label' => 'Jeden']],
        ]);
        $contains($html, $escapedPayload);
        $expect(preg_match('~<option\b(?=[^>]*\bvalue="0")(?=[^>]*\sselected(?:\s|=|>))[^>]*>~', $html) === 1, 'The zero string option is not selected.');
        $expect(preg_match_all('~<option\b[^>]*\sselected(?:\s|=|>)~', $html) === 1, 'More than one option was selected.');
        $expect(!str_contains($html, '<script>'), 'Option labels injected markup.');
    },
    'checkbox controls keep their explicit value and checked state' => static function () use ($components, $field, $openingTag, $attribute, $hasAttribute, $expect): void {
        $html = $components->render('form-field', $field + ['type' => 'checkbox', 'value' => 'accepted', 'checked' => true]);
        $input = $openingTag($html, 'input');
        $expect($attribute($input, 'type') === 'checkbox', 'A checkbox was rendered as another field.');
        $expect($attribute($input, 'value') === 'accepted', 'Checkbox value changed.');
        $expect($hasAttribute($input, 'checked'), 'Checked state is missing.');
        $expect($attribute($openingTag($html, 'label'), 'for') === 'world-name', 'Checkbox label is not associated.');
    },
    'checkbox defaults do not submit an empty value or enable checked' => static function () use ($components, $field, $openingTag, $attribute, $hasAttribute, $expect): void {
        $input = $openingTag($components->render('form-field', $field + ['type' => 'checkbox']), 'input');
        $expect($attribute($input, 'value') === '1', 'Default checkbox submission value is empty.');
        $expect(!$hasAttribute($input, 'checked'), 'A checkbox is checked without an explicit request.');
    },
    'password fields never repopulate supplied secrets' => static function () use ($components, $field, $invalid, $openingTag, $hasAttribute, $attribute, $expect): void {
        $invalid(static fn () => $components->render('form-field', $field + ['type' => 'password', 'value' => 'synthetic-password-marker']));
        $input = $openingTag($components->render('form-field', $field + ['type' => 'password']), 'input');
        $expect($attribute($input, 'type') === 'password', 'Password fields lost their native type.');
        $expect(!$hasAttribute($input, 'value') || $attribute($input, 'value') === '', 'Password field contains a persisted value.');
    },
    'native field attributes retain their form semantics' => static function () use ($components, $field, $openingTag, $attribute, $hasAttribute, $expect): void {
        $html = $components->render('form-field', $field + ['type' => 'email', 'required' => true, 'disabled' => true, 'autocomplete' => 'email', 'placeholder' => 'autor@example.test']);
        $input = $openingTag($html, 'input');
        $expect($attribute($input, 'type') === 'email', 'Native input type changed.');
        $expect($hasAttribute($input, 'required') && $hasAttribute($input, 'disabled'), 'Required or disabled semantics are missing.');
        $expect($attribute($input, 'autocomplete') === 'email', 'Autocomplete hint changed.');
        $expect($attribute($input, 'placeholder') === 'autor@example.test', 'Placeholder changed.');
    },
    'field identifiers and supported control types are validated' => static function () use ($components, $field, $invalid): void {
        foreach ([['id' => 'not a valid id'], ['id' => '" onfocus="alert(1)'], ['type' => 'script'], ['type' => 'file']] as $override) {
            $invalid(static fn () => $components->render('form-field', array_replace($field, $override)));
        }
    },
    'type-specific field parameters cannot silently change their meaning' => static function () use ($components, $field, $invalid): void {
        foreach ([['rows' => 5], ['checked' => true], ['options' => []], ['type' => 'textarea', 'rows' => 0], ['type' => 'textarea', 'rows' => 21]] as $override) {
            $invalid(static fn () => $components->render('form-field', array_replace($field, $override)));
        }
    },
    'select options use a strict list of text value and label pairs' => static function () use ($components, $field, $invalid): void {
        foreach ([['key' => 'label'], [['value' => 1, 'label' => 'Jeden']], [['value' => '1']], [['value' => '1', 'label' => 'Jeden', 'onclick' => 'alert(1)']]] as $options) {
            $invalid(static fn () => $components->render('form-field', $field + ['type' => 'select', 'options' => $options]));
        }
    },
    'alert variants expose suitable notification semantics' => static function () use ($components, $expect): void {
        foreach (['info' => 'status', 'success' => 'status', 'warning' => 'alert', 'error' => 'alert'] as $variant => $role) {
            $html = $components->render('alert', ['variant' => $variant, 'message' => 'Informacja']);
            $expect(preg_match('~<[^>]+\srole="' . $role . '"[^>]*>~', $html) === 1, 'Notification role is missing for ' . $variant . '.');
        }
    },
    'explicitly announced alerts retain their existing notification roles' => static function () use ($components, $openingTag, $attribute, $expect): void {
        foreach (['info' => 'status', 'success' => 'status', 'warning' => 'alert', 'error' => 'alert'] as $variant => $role) {
            $html = $components->render('alert', ['variant' => $variant, 'message' => 'Informacja', 'announce' => true]);
            $expect($attribute($openingTag($html, 'div'), 'role') === $role, 'Explicit announcement changed the role for ' . $variant . '.');
        }
    },
    'static alert examples keep their styling and escaped text without live announcements' => static function () use ($components, $openingTag, $attribute, $hasAttribute, $payload, $escapedPayload, $expect): void {
        foreach (['info', 'success', 'warning', 'error'] as $variant) {
            $html = $components->render('alert', ['variant' => $variant, 'title' => $payload, 'message' => $payload, 'announce' => false]);
            $tag = $openingTag($html, 'div');
            $expect(str_contains($attribute($tag, 'class'), 'alert--' . $variant), 'The static example lost its visual variant.');
            $expect(!$hasAttribute($tag, 'role') && !$hasAttribute($tag, 'aria-live'), 'A static alert still announces itself.');
            $expect(substr_count($html, $escapedPayload) === 2 && !str_contains($html, '<script>'), 'Static mode bypassed title or message escaping.');
        }
    },
    'alert announcement accepts only a boolean flag' => static function () use ($components, $invalid): void {
        foreach ([null, 0, 1, 'false', 'true', [], ['false']] as $announce) {
            $invalid(static fn () => $components->render('alert', ['message' => 'Informacja', 'announce' => $announce]));
        }
    },
    'notification titles and messages are plain escaped text' => static function () use ($components, $payload, $escapedPayload, $contains, $expect): void {
        $html = $components->render('alert', ['title' => $payload, 'message' => $payload]);
        $contains($html, $escapedPayload);
        $expect(substr_count($html, $escapedPayload) === 2 && !str_contains($html, '<script>'), 'An alert accepted raw markup.');
    },
    'card text and metadata are escaped with an explicit heading level' => static function () use ($components, $payload, $escapedPayload, $contains, $expect): void {
        $html = $components->render('card', ['title' => $payload, 'text' => $payload, 'meta' => $payload, 'headingLevel' => 2]);
        $contains($html, '<h2');
        $contains($html, '</h2>');
        $expect(substr_count($html, $escapedPayload) === 3 && !str_contains($html, '<script>'), 'Card text became raw markup.');
    },
    'card actions are rendered as safe nested button components' => static function () use ($components, $payload, $escapedPayload, $openingTag, $attribute, $expect, $contains): void {
        $html = $components->render('card', ['title' => 'Świat', 'actions' => [['label' => $payload, 'href' => '/worlds/1'], ['label' => 'Zapisz', 'type' => 'submit']]]);
        $expect($attribute($openingTag($html, 'a'), 'href') === '/worlds/1', 'Nested card action URL changed.');
        $expect($attribute($openingTag($html, 'button'), 'type') === 'submit', 'Nested card action type changed.');
        $contains($html, $escapedPayload);
        $expect(!str_contains($html, '<script>'), 'A nested action bypassed escaping.');
    },
    'card actions and headings reject invalid nested presentation data' => static function () use ($components, $invalid): void {
        foreach ([
            ['title' => 'Test', 'headingLevel' => 1],
            ['title' => 'Test', 'headingLevel' => 7],
            ['title' => 'Test', 'actions' => ['label' => 'Test']],
            ['title' => 'Test', 'actions' => [['label' => 'Test', 'href' => 'javascript:alert(1)']]],
            ['title' => 'Test', 'actions' => [['label' => 'Test', 'onclick' => 'alert(1)']]],
        ] as $props) {
            $invalid(static fn () => $components->render('card', $props));
        }
    },
    'repeated rendering does not retain previous component parameters' => static function () use ($components, $openingTag, $hasAttribute, $expect): void {
        $components->render('button', ['label' => 'Pierwszy', 'disabled' => true, 'icon' => 'synthetic-icon-marker']);
        $html = $components->render('button', ['label' => 'Drugi']);
        $expect(!str_contains($html, 'Pierwszy') && !str_contains($html, 'synthetic-icon-marker'), 'A component retained stale text.');
        $expect(!$hasAttribute($openingTag($html, 'button'), 'disabled'), 'A component retained stale disabled state.');
        $components->render('form-field', ['id' => 'first', 'name' => 'first', 'label' => 'Pierwsze', 'error' => 'synthetic-error-marker']);
        $html = $components->render('form-field', ['id' => 'second', 'name' => 'second', 'label' => 'Drugie']);
        $expect(!str_contains($html, 'synthetic-error-marker'), 'A field retained a previous error.');
    },
    'failed nested rendering preserves prior caller output and subsequent rendering' => static function () use ($components, $expect, $contains): void {
        $initialLevel = ob_get_level();
        ob_start();
        try {
            echo 'outer-marker';
            try {
                $components->render('card', ['title' => 'Test', 'actions' => [['label' => 'Dobry'], ['label' => 'Zły', 'href' => '//outside.test']]]);
                throw new RuntimeException('An unsafe nested action was accepted.');
            } catch (InvalidArgumentException) {
            }
            $expect(ob_get_level() === $initialLevel + 1 && ob_get_contents() === 'outer-marker', 'Nested failure leaked or changed the caller output.');
            $contains($components->render('button', ['label' => 'Ponów']), 'Ponów');
            $expect(ob_get_contents() === 'outer-marker', 'Rendering after failure emitted output directly.');
        } finally {
            while (ob_get_level() > $initialLevel) {
                ob_end_clean();
            }
        }
    },
    'guest home shows an empty public list and offers sign-in and registration' => static function () use ($expect): void {
        $initialLevel = ob_get_level();
        ob_start();
        try {
            (new HomeController())->index([], []);
            $html = ob_get_contents();
            $expect(is_string($html), 'The home controller returned no HTML.');
            $expect(preg_match('~<main\b[^>]*>(.*?)</main>~s', $html, $main) === 1, 'The main content is missing.');
            $expect(str_contains($main[1], 'Nie ma jeszcze publicznych światów'), 'The empty public list is missing.');
            foreach (['/login', '/register'] as $path) {
                $expect(preg_match('~<a\b(?=[^>]*\bhref="' . $path . '")[^>]*\bclass="[^"]*\bbutton\b~', $main[1]) === 1,
                    'Missing guest action button for ' . $path);
            }
        } finally {
            while (ob_get_level() > $initialLevel) {
                ob_end_clean();
            }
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
    fprintf(STDERR, "Component tests: %d failures across %d scenarios.\n", count($failures), count($tests));
    exit(1);
}

printf("Component tests: %d scenarios passed.\n", count($tests));
