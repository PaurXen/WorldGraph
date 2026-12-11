<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content preview-auth container" aria-labelledby="login-title">
    <header class="preview-heading">
        <p class="preview-eyebrow"><?= $escape($translator->t('preview.login.eyebrow')) ?></p>
        <h1 id="login-title"><?= $escape($data['heading']) ?></h1>
        <p><?= $escape($translator->t('preview.login.introduction')) ?></p>
    </header>
    <div class="preview-panel preview-form">
        <fieldset class="preview-fieldset" disabled>
            <legend class="preview-fieldset-title"><?= $escape($translator->t('preview.login.fields')) ?></legend>
            <?= $components->render('form-field', ['id' => 'login-email', 'name' => 'email', 'label' => $translator->t('preview.shared.email'), 'type' => 'email', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('form-field', ['id' => 'login-password', 'name' => 'password', 'label' => $translator->t('preview.shared.password'), 'type' => 'password', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('button', ['label' => $translator->t('preview.login.submit'), 'disabled' => true]) ?>
        </fieldset>
        <p class="preview-muted"><?= $escape($translator->t('preview.login.note')) ?></p>
    </div>
    <p class="preview-copy"><?= $escape($translator->t('preview.login.first-visit')) ?> <a class="preview-text-link" href="<?= $escape($translator->url($data['links']['register'])) ?>"><?= $escape($translator->t('preview.login.register-link')) ?></a>.</p>
</section>
