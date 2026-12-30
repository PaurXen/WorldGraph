<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$valid = $data['state'] === 'valid';

?>
<section class="auth-page container" aria-labelledby="reset-title">
    <header class="auth-heading">
        <p class="eyebrow"><?= $escape($translator->t('auth.verify.eyebrow')) ?></p>
        <h1 id="reset-title"><?= $escape($translator->t($valid ? 'auth.reset.title' : 'auth.forgot.title')) ?></h1>
    </header>
<?php if ($valid):
    $formId = 'reset-password';
    $submitLabel = $translator->t('auth.account.save_password');
    $fields = [
        'new_password' => [
            'label' => 'auth.account.new_password', 'type' => 'password',
            'autocomplete' => 'new-password', 'help' => $data['help'],
        ],
        'password_repeat' => [
            'label' => 'auth.account.password_repeat', 'type' => 'password', 'autocomplete' => 'new-password',
        ],
    ];
    require __DIR__ . '/fields.php';
?>
    <p><?= $escape($translator->t('auth.reset.description')) ?></p>
<?php else: ?>
    <div tabindex="-1" autofocus>
        <?= $components->render('alert', [
            'variant' => 'warning',
            'message' => $data['message'] ?? $translator->t($data['state'] === 'expired' ? 'auth.reset.expired' : 'auth.reset.invalid'),
        ]) ?>
    </div>
<?php endif; ?>
    <div class="auth-links">
<?php if (!$valid): ?>
        <p><a href="<?= $escape($translator->url('/forgot-password')) ?>"><?= $escape($translator->t('auth.reset.retry')) ?></a></p>
<?php endif; ?>
        <p><a href="<?= $escape($translator->url('/login')) ?>"><?= $escape($translator->t('auth.verify.back')) ?></a></p>
    </div>
</section>
