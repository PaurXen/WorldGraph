<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$heading = $data['sent'] ? 'auth.verify.sent_title' : 'auth.forgot.title';

?>
<section class="auth-page container" aria-labelledby="forgot-title">
    <header class="auth-heading">
        <p class="eyebrow"><?= $escape($translator->t('auth.verify.eyebrow')) ?></p>
        <h1 id="forgot-title"><?= $escape($translator->t($heading)) ?></h1>
    </header>
<?php if ($data['sent']): ?>
    <?= $components->render('alert', ['message' => $translator->t('auth.forgot.sent')]) ?>
    <p><?= $escape($translator->t('auth.forgot.limits')) ?></p>
<?php else:
    $formId = 'forgot-password';
    $submitLabel = $translator->t('auth.forgot.action');
    $fields = [
        'email' => [
            'label' => 'auth.email', 'type' => 'email', 'autocomplete' => 'email',
            'value' => $data['email'], 'help' => $translator->t('auth.forgot.description'),
        ],
    ];
    require __DIR__ . '/fields.php';
endif; ?>
    <div class="auth-links">
<?php if ($data['sent']): ?>
        <p><a href="<?= $escape($translator->url('/forgot-password')) ?>"><?= $escape($translator->t('auth.reset.retry')) ?></a></p>
<?php endif; ?>
        <p>
            <?= $escape($translator->t('auth.forgot.unverified')) ?>
            <a href="<?= $escape($translator->url('/verify-email')) ?>"><?= $escape($translator->t('auth.verify.link')) ?></a>
        </p>
        <p><a href="<?= $escape($translator->url('/login')) ?>"><?= $escape($translator->t('auth.verify.back')) ?></a></p>
    </div>
</section>
