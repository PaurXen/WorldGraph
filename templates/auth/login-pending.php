<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="auth-page container" aria-labelledby="login-title">
    <h1 id="login-title"><?= $escape($translator->t('auth.login.title')) ?></h1>
    <div class="auth-panel">
<?php if ($data['submitted']): ?>
        <?= $components->render('alert', ['message' => $translator->t('auth.register.submitted')]) ?>
<?php endif; ?>
        <p><?= $escape($translator->t('auth.login.pending')) ?></p>
        <?= $components->render('button', [
            'label' => $translator->t('common.nav.start'),
            'href' => $translator->url('/'),
        ]) ?>
    </div>
    <p class="auth-links"><a href="<?= $escape($translator->url('/register')) ?>"><?= $escape($translator->t('auth.register.link')) ?></a></p>
</section>
