<?php

declare(strict_types=1);

namespace WorldGraph\Core\View;

use InvalidArgumentException;
use RuntimeException;

final class ComponentRenderer
{
    public function render(string $name, array $props = []): string
    {
        $props = match ($name) {
            'button' => $this->button($props),
            'form-field' => $this->field($props),
            'alert' => $this->alert($props),
            'card' => $this->card($props),
            default => throw new InvalidArgumentException('Unknown UI component.'),
        };

        $directory = realpath(dirname(__DIR__, 3) . '/templates/components');
        $file = $directory === false ? false : realpath($directory . '/' . $name . '.php');
        if ($directory === false || $file === false
            || !str_starts_with($file, $directory . DIRECTORY_SEPARATOR)
            || !is_file($file) || !is_readable($file)
        ) {
            throw new RuntimeException('Component template is not available.');
        }

        $level = ob_get_level();
        ob_start();
        try {
            (static function (string $file, array $props, self $components): void {
                $escape = static fn (string $text): string => htmlspecialchars(
                    $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8',
                );
                require $file;
            })($file, $props, $this);

            if (ob_get_level() !== $level + 1) {
                throw new RuntimeException('Component did not preserve output buffering.');
            }
            $output = ob_get_contents();
            if ($output === false) {
                throw new RuntimeException('Could not read component output.');
            }
            return $output;
        } finally {
            while (ob_get_level() > $level) {
                if (!ob_end_clean()) {
                    throw new RuntimeException('Could not close component output buffer.');
                }
            }
        }
    }

    private function button(array $props): array
    {
        $this->keys($props, ['label', 'href', 'variant', 'type', 'disabled', 'icon']);
        $href = $this->nullableText($props, 'href');
        if ($href !== null && (preg_match('~[\x00-\x20\x7f\\\\]~', $href) === 1
            || (!str_starts_with($href, '/') && !str_starts_with($href, '#'))
            || str_starts_with($href, '//')
        )) {
            throw new InvalidArgumentException('Component links require a local path or fragment.');
        }
        $type = $this->choice($props, 'type', 'button', ['button', 'submit', 'reset']);
        if ($href !== null && $type !== 'button') {
            throw new InvalidArgumentException('A component link cannot submit or reset a form.');
        }
        return [
            'label' => $this->text($props, 'label', required: true),
            'href' => $href,
            'variant' => $this->choice($props, 'variant', 'primary', ['primary', 'secondary', 'danger']),
            'type' => $type,
            'disabled' => $this->flag($props, 'disabled'),
            'icon' => $this->nullableText($props, 'icon'),
        ];
    }

    private function field(array $props): array
    {
        $this->keys($props, [
            'id', 'name', 'label', 'type', 'value', 'help', 'error', 'required',
            'disabled', 'placeholder', 'autocomplete', 'rows', 'checked', 'options',
        ]);
        $type = $this->choice($props, 'type', 'text', [
            'text', 'email', 'password', 'search', 'textarea', 'select', 'checkbox',
        ]);
        $id = $this->text($props, 'id', required: true);
        if (preg_match('~\A[A-Za-z][A-Za-z0-9_-]*\z~', $id) !== 1) {
            throw new InvalidArgumentException('Invalid form field identifier.');
        }
        foreach (['rows' => 'textarea', 'checked' => 'checkbox', 'options' => 'select'] as $key => $supportedType) {
            if (array_key_exists($key, $props) && $type !== $supportedType) {
                throw new InvalidArgumentException('Field parameter does not match the control type.');
            }
        }
        $value = $this->text($props, 'value', $type === 'checkbox' ? '1' : '');
        if ($type === 'password' && $value !== '') {
            throw new InvalidArgumentException('Password fields cannot restore a value.');
        }
        $rows = $props['rows'] ?? 4;
        if (!is_int($rows) || $rows < 1 || $rows > 20 || (array_key_exists('rows', $props) && $props['rows'] === null)) {
            throw new InvalidArgumentException('Textarea rows must be an integer from 1 to 20.');
        }
        $options = $props['options'] ?? [];
        if (!is_array($options) || !array_is_list($options)
            || (array_key_exists('options', $props) && $props['options'] === null)
        ) {
            throw new InvalidArgumentException('Select options must be a list.');
        }
        foreach ($options as &$option) {
            if (!is_array($option)) {
                throw new InvalidArgumentException('Invalid select option.');
            }
            $this->keys($option, ['value', 'label']);
            if (!array_key_exists('value', $option)) {
                throw new InvalidArgumentException('Select options require a value.');
            }
            $option = [
                'value' => $this->text($option, 'value'),
                'label' => $this->text($option, 'label', required: true),
            ];
        }
        unset($option);
        return [
            'id' => $id,
            'name' => $this->text($props, 'name', required: true),
            'label' => $this->text($props, 'label', required: true),
            'type' => $type,
            'value' => $value,
            'help' => $this->text($props, 'help'),
            'error' => $this->text($props, 'error'),
            'required' => $this->flag($props, 'required'),
            'disabled' => $this->flag($props, 'disabled'),
            'placeholder' => $this->text($props, 'placeholder'),
            'autocomplete' => $this->nullableText($props, 'autocomplete'),
            'rows' => $rows,
            'checked' => $this->flag($props, 'checked'),
            'options' => $options,
        ];
    }

    private function alert(array $props): array
    {
        $this->keys($props, ['title', 'message', 'variant', 'announce']);
        return [
            'title' => $this->text($props, 'title'),
            'message' => $this->text($props, 'message', required: true),
            'variant' => $this->choice($props, 'variant', 'info', ['info', 'success', 'warning', 'error']),
            'announce' => $this->flag($props, 'announce', true),
        ];
    }

    private function card(array $props): array
    {
        $this->keys($props, ['title', 'text', 'meta', 'number', 'symbol', 'variant', 'headingLevel', 'actions']);
        $headingLevel = $props['headingLevel'] ?? 3;
        if (!is_int($headingLevel) || $headingLevel < 2 || $headingLevel > 6
            || (array_key_exists('headingLevel', $props) && $props['headingLevel'] === null)
        ) {
            throw new InvalidArgumentException('Card heading level must be an integer from 2 to 6.');
        }
        $actions = $props['actions'] ?? [];
        if (!is_array($actions) || !array_is_list($actions)
            || (array_key_exists('actions', $props) && $props['actions'] === null)
        ) {
            throw new InvalidArgumentException('Card actions must be a list.');
        }
        foreach ($actions as &$action) {
            if (!is_array($action)) {
                throw new InvalidArgumentException('Invalid card action.');
            }
            $action = $this->button($action);
        }
        unset($action);
        return [
            'title' => $this->text($props, 'title', required: true),
            'text' => $this->text($props, 'text'),
            'meta' => $this->text($props, 'meta'),
            'number' => $this->text($props, 'number'),
            'symbol' => $this->text($props, 'symbol'),
            'variant' => $this->choice($props, 'variant', 'default', ['default', 'feature']),
            'headingLevel' => $headingLevel,
            'actions' => $actions,
        ];
    }

    private function keys(array $props, array $allowed): void
    {
        foreach (array_keys($props) as $key) {
            if (!in_array($key, $allowed, true)) {
                throw new InvalidArgumentException('Unknown component parameter.');
            }
        }
    }

    private function text(array $props, string $key, string $default = '', bool $required = false): string
    {
        $value = array_key_exists($key, $props) ? $props[$key] : $default;
        if (!is_string($value) || ($required && trim($value) === '')) {
            throw new InvalidArgumentException('Component parameter requires text.');
        }
        return $value;
    }

    private function nullableText(array $props, string $key): ?string
    {
        if (!array_key_exists($key, $props) || $props[$key] === null) {
            return null;
        }
        return $this->text($props, $key);
    }

    private function choice(array $props, string $key, string $default, array $allowed): string
    {
        $value = $this->text($props, $key, $default);
        if (!in_array($value, $allowed, true)) {
            throw new InvalidArgumentException('Unsupported component option.');
        }
        return $value;
    }

    private function flag(array $props, string $key, bool $default = false): bool
    {
        $value = array_key_exists($key, $props) ? $props[$key] : $default;
        if (!is_bool($value)) {
            throw new InvalidArgumentException('Component parameter requires a boolean.');
        }
        return $value;
    }
}
