<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
    <form class="auth-panel" action="<?= $escape($translator->url('/register')) ?>" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $escape($data['token']) ?>">
<?php if ($data['message'] !== null): ?>
        <div tabindex="-1" autofocus>
            <?= $components->render('alert', ['variant' => 'error', 'message' => $data['message']]) ?>
        </div>
<?php endif; ?>
<?php foreach ($fields as $name => $field): ?>
        <?= $components->render('form-field', [
            ...$field,
            'id' => 'register-' . $name,
            'name' => $name,
            'label' => $translator->t($field['label']),
            'required' => true,
            'error' => $data['errors'][$name] ?? '',
        ]) ?>
<?php endforeach; ?>
        <?= $components->render('button', ['label' => $translator->t('auth.register.title'), 'type' => 'submit']) ?>
    </form>
    <p class="auth-links">
        <?= $escape($translator->t('auth.existing')) ?>
        <a href="<?= $escape($translator->url('/login')) ?>"><?= $escape($translator->t('auth.login.title')) ?></a>
    </p>
</section>
