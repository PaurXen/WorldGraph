<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$state = $data['state'];
$heading = match ($state) {
    'valid' => 'auth.verify.title',
    'sent' => 'auth.verify.sent_title',
    'request', 'expired', 'invalid' => 'auth.verify.request_title',
};
$confirm = $state === 'valid';

?>
<section class="auth-page container" aria-labelledby="verify-title">
    <header class="auth-heading">
        <p class="eyebrow"><?= $escape($translator->t('auth.verify.eyebrow')) ?></p>
        <h1 id="verify-title"><?= $escape($translator->t($heading)) ?></h1>
    </header>
<?php if ($state === 'sent'): ?>
    <?= $components->render('alert', ['message' => $translator->t('auth.verify.sent')]) ?>
<?php else: ?>
    <form class="auth-panel" action="<?= $escape($translator->url($confirm ? '/verify-email' : '/verify-email/resend')) ?>" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $escape($data['token']) ?>">
<?php if ($data['message'] !== null): ?>
        <div tabindex="-1" autofocus>
            <?= $components->render('alert', ['variant' => 'error', 'message' => $data['message']]) ?>
        </div>
<?php elseif ($state === 'invalid' || $state === 'expired'): ?>
        <?= $components->render('alert', ['variant' => 'warning', 'message' => $translator->t('auth.verify.' . $state)]) ?>
<?php else: ?>
        <p><?= $escape($translator->t($confirm ? 'auth.verify.confirm' : 'auth.verify.request')) ?></p>
<?php endif; ?>
<?php if ($confirm): ?>
        <input type="hidden" name="confirmation" value="<?= $escape($data['confirmation']) ?>">
<?php else: ?>
        <?= $components->render('form-field', [
            'id' => 'verify-email', 'name' => 'email', 'label' => $translator->t('auth.email'),
            'type' => 'email', 'autocomplete' => 'email', 'required' => true,
            'value' => $data['email'], 'error' => $data['errors']['email'] ?? '',
        ]) ?>
<?php endif; ?>
        <?= $components->render('button', [
            'label' => $translator->t($confirm ? 'auth.verify.action' : 'auth.verify.resend'), 'type' => 'submit',
        ]) ?>
    </form>
<?php endif; ?>
    <div class="auth-links">
<?php if ($confirm || $state === 'sent'): ?>
        <p><a href="<?= $escape($translator->url('/verify-email')) ?>"><?= $escape($translator->t('auth.verify.link')) ?></a></p>
<?php endif; ?>
        <p><a href="<?= $escape($translator->url('/login')) ?>"><?= $escape($translator->t('auth.verify.back')) ?></a></p>
    </div>
</section>
