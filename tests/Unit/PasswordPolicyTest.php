<?php

declare(strict_types=1);

use WorldGraph\Domain\User\PasswordPolicy;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$cases = [
    'missing password' => ['', false],
    '14 Unicode characters' => [str_repeat('ż', 14), false],
    '15 characters without required character classes' => [str_repeat('a', 15), true],
    'spaces count at both ends' => [' ' . str_repeat('ą', 13) . ' ', true],
    '128 four-byte characters' => [str_repeat('🌍', 128), true],
    '129 characters' => [str_repeat('ą', 129), false],
    'oversized input' => [str_repeat('🌍', 129), false],
    'invalid UTF-8' => [str_repeat('a', 15) . "\xff", false],
];
foreach ($cases as $label => [$input, $expected]) {
    if (PasswordPolicy::accepts($input) !== $expected) {
        fwrite(STDERR, "Password policy failed - $label.\n");
        exit(1);
    }
}
echo 'Password policy: ' . count($cases) . " scenarios passed.\n";
