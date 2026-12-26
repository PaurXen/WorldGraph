<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$signedIn = isset($data['user']);

?>
<section class="auth-page container" aria-labelledby="login-title">
<?php if ($signedIn): ?>
    <h1 id="login-title"><?= $escape($translator->t('auth.logout')) ?></h1>
    <div tabindex="-1" autofocus>
        <?= $components->render('alert', ['variant' => 'error', 'message' => $data['message']]) ?>
    </div>
    <p class="auth-links"><a href="<?= $escape($translator->url('/library')) ?>"><?= $escape($translator->t('common.nav.library')) ?></a></p>
<?php else: ?>
    <header class="auth-heading">
        <p class="eyebrow"><?= $escape($translator->t('auth.login.eyebrow')) ?></p>
        <h1 id="login-title"><?= $escape($translator->t('auth.login.title')) ?></h1>
    </header>
<?php
    $formId = 'login';
    $submitLabel = $translator->t('auth.login.link');
    $fields = [
        'email' => ['label' => 'auth.email', 'type' => 'email', 'autocomplete' => 'username', 'value' => $data['email']],
        'password' => ['label' => 'auth.password', 'type' => 'password', 'autocomplete' => 'current-password'],
    ];
    require __DIR__ . '/fields.php';
?>
    <p class="auth-links">
        <?= $escape($translator->t('auth.login.new')) ?>
        <a href="<?= $escape($translator->url('/register')) ?>"><?= $escape($translator->t('auth.register.link')) ?></a>
    </p>
<?php endif; ?>
</section>
