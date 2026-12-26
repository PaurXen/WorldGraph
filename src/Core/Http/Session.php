<?php

declare(strict_types=1);

namespace WorldGraph\Core\Http;

use RuntimeException;

final class Session
{
    public static function start(): void
    {
        if (!session_start([
            'name' => 'worldgraph_session',
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'cookie_path' => '/',
            'cookie_httponly' => 1,
            'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'cookie_samesite' => 'Lax',
        ])) {
            throw new RuntimeException('Session unavailable.');
        }
        header('Cache-Control: no-store');
    }
}
