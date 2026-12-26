<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="auth-page container" aria-labelledby="account-title">
    <h1 id="account-title"><?= $escape($translator->t('auth.account.title')) ?></h1>
    <div class="auth-panel">
        <dl class="account-details">
            <dt><?= $escape($translator->t('auth.name')) ?></dt>
            <dd><bdi><?= $escape($data['user']->displayName) ?></bdi></dd>
            <dt><?= $escape($translator->t('auth.email')) ?></dt>
            <dd><?= $escape($data['user']->email) ?></dd>
        </dl>
        <p><?= $escape($translator->t('auth.account.pending')) ?></p>
    </div>
    <p class="auth-links"><a href="<?= $escape($translator->url('/library')) ?>"><?= $escape($translator->t('common.nav.library')) ?></a></p>
</section>
