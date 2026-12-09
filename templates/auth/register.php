<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content preview-auth container" aria-labelledby="register-title">
    <header class="preview-heading">
        <p class="preview-eyebrow"><?= $escape($translator->t('preview.register.eyebrow')) ?></p>
        <h1 id="register-title"><?= $escape($data['heading']) ?></h1>
        <p><?= $escape($translator->t('preview.register.introduction')) ?></p>
    </header>
    <div class="preview-panel preview-form">
        <fieldset class="preview-fieldset" disabled>
            <legend class="preview-fieldset-title"><?= $escape($translator->t('preview.register.fields')) ?></legend>
            <?= $components->render('form-field', ['id' => 'register-name', 'name' => 'display_name', 'label' => $translator->t('preview.shared.display-name'), 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('form-field', ['id' => 'register-email', 'name' => 'email', 'label' => $translator->t('preview.shared.email'), 'type' => 'email', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('form-field', ['id' => 'register-password', 'name' => 'password', 'label' => $translator->t('preview.shared.password'), 'type' => 'password', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('form-field', ['id' => 'register-password-repeat', 'name' => 'password_repeat', 'label' => $translator->t('preview.register.repeat-password'), 'type' => 'password', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('button', ['label' => $translator->t('preview.register.submit'), 'disabled' => true]) ?>
        </fieldset>
        <p class="preview-muted"><?= $escape($translator->t('preview.register.note')) ?></p>
    </div>
    <p class="preview-copy"><?= $escape($translator->t('preview.register.existing-account')) ?> <a class="preview-text-link" href="<?= $escape($translator->url($data['links']['login'])) ?>"><?= $escape($translator->t('preview.register.login-link')) ?></a>.</p>
</section>
