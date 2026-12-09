<?php

declare(strict_types=1);

namespace WorldGraph\Core\I18n;

use InvalidArgumentException;
use RuntimeException;

final class Translator
{
    private readonly array $messages;
    private readonly array $fallback;

    public function __construct(
        private readonly string $language = 'pl',
        ?array $messages = null,
        ?array $fallback = null,
        private readonly bool $explicit = false,
    ) {
        if (!self::supports($language)) {
            throw new InvalidArgumentException('Unsupported interface language.');
        }
        $this->fallback = $fallback ?? $this->load('pl');
        $this->messages = $messages ?? ($language === 'pl' ? $this->fallback : $this->load($language));
        foreach ([$this->messages, $this->fallback] as $catalog) {
            foreach ($catalog as $key => $message) {
                if (!is_string($key) || !is_string($message)) {
                    throw new InvalidArgumentException('Translations require string keys and messages.');
                }
            }
        }
    }

    public static function supports(mixed $value): bool
    {
        return is_string($value) && in_array($value, ['pl', 'en'], true);
    }

    public function locale(): string
    {
        return $this->language;
    }

    public function t(string $key, array $parameters = []): string
    {
        $message = $this->messages[$key] ?? $this->fallback[$key] ?? $key;
        $replacements = [];
        foreach ($parameters as $name => $value) {
            if (!is_string($name) || !is_string($value) && !is_int($value) && !is_float($value)) {
                throw new InvalidArgumentException('Translation parameters must be named text or numbers.');
            }
            $replacements['{' . $name . '}'] = (string) $value;
        }
        return strtr($message, $replacements);
    }

    public function url(string $path): string
    {
        $this->validatePath($path);
        return $this->explicit && !str_starts_with($path, '#') ? $this->switchUrl($path, $this->language) : $path;
    }

    public function switchUrl(string $path, string $language): string
    {
        $this->validatePath($path);
        if (!self::supports($language)) {
            throw new InvalidArgumentException('Unsupported interface language.');
        }
        [$target, $fragment] = array_pad(explode('#', $path, 2), 2, null);
        [$route, $query] = array_pad(explode('?', $target, 2), 2, '');
        parse_str($query, $parameters);
        $parameters['lang'] = $language;
        return $route . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986)
            . ($fragment === null ? '' : '#' . $fragment);
    }

    private function validatePath(string $path): void
    {
        if ((!str_starts_with($path, '/') && !str_starts_with($path, '#'))
            || str_starts_with($path, '//') || preg_match('~[\x00-\x20\x7f\\\\]~', $path) === 1
        ) {
            throw new InvalidArgumentException('Language links require a local path or fragment.');
        }
    }

    private function load(string $language): array
    {
        $file = dirname(__DIR__, 3) . '/resources/lang/' . $language . '.php';
        if (!is_file($file) || !is_readable($file)) {
            throw new RuntimeException('Translation catalog is unavailable.');
        }
        $messages = require $file;
        if (!is_array($messages)) {
            throw new RuntimeException('Translation catalog must return an array.');
        }
        return $messages;
    }
}
