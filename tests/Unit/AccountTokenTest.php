<?php

declare(strict_types=1);

use WorldGraph\Domain\User\AccountToken;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$token = AccountToken::generate();
$value = $token->linkValue();
if (preg_match('/\A[0-9a-f]{64}\z/', $value) !== 1
    || $value === AccountToken::generate()->linkValue()
    || $token->digest() === $value
    || AccountToken::fromLink($value)?->digest() !== $token->digest()
    || str_contains(print_r($token, true), $value)
    || str_contains(json_encode($token, JSON_THROW_ON_ERROR), $value)
) {
    throw new RuntimeException('Invalid token format, conversion or diagnostics.');
}

foreach ([null, false, 1, [], [$value], '', substr($value, 1), $value . '0', $value . "\n", str_repeat('g', 64)] as $invalid) {
    if (AccountToken::fromLink($invalid) !== null) {
        throw new RuntimeException('Malformed verification token accepted.');
    }
}

echo "Account token tests passed.\n";
