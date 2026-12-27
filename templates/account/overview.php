<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$feedback = $data['message'] ?? $data['success'];
$passwordFields = [
    'current_password' => 'current-password',
    'new_password' => 'new-password',
    'password_repeat' => 'new-password',
];

?>
<section class="auth-page account-settings container" aria-labelledby="account-title">
    <header class="account-heading">
        <h1 id="account-title"><?= $escape($translator->t('auth.account.title')) ?></h1>
        <a href="<?= $escape($translator->url('/library')) ?>">
            <span aria-hidden="true">←</span> <?= $escape($translator->t('common.nav.library')) ?>
        </a>
    </header>
    <div class="account-forms">
<?php foreach (['profile', 'password'] as $section): ?>
        <form class="auth-panel" action="<?= $escape($translator->url('/account/settings/' . $section)) ?>" method="post" aria-labelledby="account-<?= $section ?>-title" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $escape($data['token']) ?>">
            <h2 id="account-<?= $section ?>-title">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
<?php if ($section === 'profile'): ?>
                    <circle cx="12" cy="7" r="4"/>
                    <path d="M4 21a8 8 0 0 1 16 0"/>
<?php else: ?>
                    <path d="M12 2l8 3v6c0 5-4 9-8 11-4-2-8-6-8-11V5l8-3Z M8.5 11.5l2.5 2.5 5-5"/>
<?php endif; ?>
                </svg>
                <?= $escape($translator->t('auth.account.' . $section)) ?>
            </h2>
<?php if ($data['section'] === $section && $feedback !== null): ?>
            <div tabindex="-1" autofocus>
                <?= $components->render('alert', [
                    'variant' => $data['message'] !== null ? 'error' : 'success',
                    'message' => $feedback,
                ]) ?>
            </div>
<?php endif; ?>
<?php if ($section === 'profile'): ?>
            <dl class="account-details">
                <dt><?= $escape($translator->t('auth.email')) ?></dt>
                <dd><bdi><?= $escape($data['user']->email) ?></bdi></dd>
            </dl>
            <?= $components->render('form-field', [
                'id' => 'account-display-name',
                'name' => 'display_name',
                'label' => $translator->t('auth.name'),
                'autocomplete' => 'nickname',
                'value' => $data['name'],
                'required' => true,
                'error' => $data['errors']['display_name'] ?? '',
            ]) ?>
<?php else: ?>
<?php foreach ($passwordFields as $name => $autocomplete): ?>
            <?= $components->render('form-field', [
                'id' => 'account-' . str_replace('_', '-', $name),
                'name' => $name,
                'type' => 'password',
                'label' => $translator->t('auth.account.' . $name),
                'autocomplete' => $autocomplete,
                'help' => $name === 'new_password' ? $data['help'] : '',
                'required' => true,
                'error' => $data['errors'][$name] ?? '',
            ]) ?>
<?php endforeach; ?>
            <p class="account-password-note"><?= $escape($translator->t('auth.account.password_note')) ?></p>
<?php endif; ?>
            <?= $components->render('button', [
                'type' => 'submit',
                'label' => $translator->t('auth.account.save_' . $section),
            ]) ?>
        </form>
<?php endforeach; ?>
    </div>
</section>
