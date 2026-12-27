<?php

declare(strict_types=1);

namespace WorldGraph\Core\Http;

use RuntimeException;

final class Session
{
    private const string NAME = 'worldgraph_session';
    private const int IDLE_LIMIT = 2 * 3600;
    private const int ABSOLUTE_LIMIT = 24 * 3600;

    public static function hasCookie(): bool
    {
        return is_string($_COOKIE[self::NAME] ?? null);
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (!session_start([
            'name' => self::NAME,
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'gc_maxlifetime' => self::ABSOLUTE_LIMIT,
            'cookie_lifetime' => 0,
            'cookie_path' => '/',
            'cookie_httponly' => 1,
            'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'cookie_samesite' => 'Lax',
        ])) {
            throw new RuntimeException('Session unavailable.');
        }
        header('Cache-Control: no-store');

        if (isset($_SESSION['user_id'])) {
            $now = time();
            if ($now - ($_SESSION['last_activity'] ?? 0) >= self::IDLE_LIMIT
                || $now - ($_SESSION['signed_in_at'] ?? 0) >= self::ABSOLUTE_LIMIT
            ) {
                self::reset();
            } else {
                $_SESSION['last_activity'] = $now;
            }
        }
    }

    public static function userId(): ?int
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function version(): int
    {
        // Sessions created before migration 0002 correspond to the initial database version.
        return $_SESSION['session_version'] ?? 1;
    }

    public static function signIn(int $userId, int $version): void
    {
        self::reset();
        $now = time();
        $_SESSION['user_id'] = $userId;
        $_SESSION['session_version'] = $version;
        $_SESSION['signed_in_at'] = $now;
        $_SESSION['last_activity'] = $now;
    }

    public static function renewAfterPasswordChange(int $version): void
    {
        $userId = $_SESSION['user_id'];
        $signedInAt = $_SESSION['signed_in_at'];
        self::signIn($userId, $version);
        $_SESSION['signed_in_at'] = $signedInAt;
    }

    /** Discard the previous identity, CSRF token and one-time notices together. */
    public static function reset(): void
    {
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Session renewal failed.');
        }
        $_SESSION = [];
    }

    public static function end(): void
    {
        $cookie = session_get_cookie_params();
        $_SESSION = [];
        if (!session_destroy() || !setcookie(self::NAME, '', [
            'expires' => 1,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ])) {
            throw new RuntimeException('Session termination failed.');
        }
    }
}
