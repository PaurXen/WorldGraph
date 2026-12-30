<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$formId = 'register';
$submitLabel = $translator->t('auth.register.title');
$fields = [
    'display_name' => ['label' => 'auth.name', 'autocomplete' => 'nickname', 'value' => $data['name']],
    'email' => ['label' => 'auth.email', 'type' => 'email', 'autocomplete' => 'email', 'value' => $data['email']],
    'password' => ['label' => 'auth.password', 'type' => 'password', 'autocomplete' => 'new-password', 'help' => $data['help']],
    'password_repeat' => ['label' => 'auth.repeat', 'type' => 'password', 'autocomplete' => 'new-password'],
];

?>
<section class="auth-page container" aria-labelledby="register-title">
    <header class="auth-heading">
        <p class="eyebrow"><?= $escape($translator->t('auth.register.eyebrow')) ?></p>
        <h1 id="register-title"><?= $escape($translator->t('auth.register.title')) ?></h1>
    </header>
<?php require __DIR__ . '/fields.php'; ?>
    <p class="auth-links">
        <?= $escape($translator->t('auth.existing')) ?>
        <a href="<?= $escape($translator->url('/login')) ?>"><?= $escape($translator->t('auth.login.link')) ?></a>
    </p>
</section>
