<?php

declare(strict_types=1);

use WorldGraph\Domain\User\User;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$now = new DateTimeImmutable();
$valid = 'ada@example.invalid';
$maxEmail = str_repeat('a', 64) . '@' . str_repeat('b', 63) . '.' . str_repeat('c', 63) . '.' . str_repeat('d', 61);
$cases = [
    'zero ID' => [0, $valid, 'Ada'],
    'zero session version' => [1, $valid, 'Ada', 0],
    'missing email' => [1, ' ', 'Ada'],
    'missing domain' => [1, 'ada@', 'Ada'],
    'control in email' => [1, "a\0da@example.invalid", 'Ada'],
    'email over 254' => [1, $maxEmail . 'd', 'Ada'],
    'blank name' => [1, $valid, " \t\u{00a0} "],
    'control in name' => [1, $valid, "Ada\nDemo"],
    'name over 100' => [1, $valid, str_repeat('ó', 101)],
    'invalid UTF-8' => [1, $valid, "\xff"],
];
foreach ($cases as $label => $case) {
    [$id, $email, $name] = $case;
    try {
        new User($id, $email, $name, $now, $case[3] ?? 1);
    } catch (InvalidArgumentException) {
        continue;
    }
    fwrite(STDERR, "User test failed - $label accepted.\n");
    exit(1);
}

$user = new User(1, ' Ada@Example.invalid ', "\tŻ\u{00a0}", $now, 1);
if ($user->email !== 'Ada@Example.invalid' || $user->displayName !== 'Ż') {
    fwrite(STDERR, "User test failed - whitespace or one-character name.\n");
    exit(1);
}
$maxName = str_repeat('Ł', 100);
$user = new User(2, $maxEmail, $maxName, $now, 2);
if ($user->email !== $maxEmail || $user->displayName !== $maxName) {
    fwrite(STDERR, "User test failed - upper limits.\n");
    exit(1);
}

$verified = new User(3, $valid, 'Ada', $now, 1, emailVerifiedAt: $now);
$demo = new User(4, $valid, 'Ada', $now, 1, isDemo: true);
if ($user->canSignIn() || !$verified->canSignIn() || !$demo->canSignIn() || $demo->emailVerifiedAt !== null) {
    fwrite(STDERR, "User test failed - sign-in requires verification or a demo account.\n");
    exit(1);
}

echo 'User tests: ' . (count($cases) + 3) . " scenarios passed.\n";
