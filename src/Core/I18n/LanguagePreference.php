<?php

declare(strict_types=1);

namespace WorldGraph\Core\I18n;

final class LanguagePreference
{
    public const string COOKIE = 'worldgraph_language';

    public static function fromRequest(array $query, array $cookies): string
    {
        if (Translator::supports($query['lang'] ?? null)) {
            return $query['lang'];
        }
        return Translator::supports($cookies[self::COOKIE] ?? null) ? $cookies[self::COOKIE] : 'pl';
    }
}
