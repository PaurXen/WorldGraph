<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content container" aria-labelledby="account-settings-title">
    <header class="preview-heading">
        <p class="preview-eyebrow"><?= $escape($translator->t('preview.account.eyebrow')) ?></p>
        <h1 id="account-settings-title"><?= $escape($data['heading']) ?></h1>
        <p><?= $escape($translator->t('preview.account.introduction')) ?></p>
    </header>
    <div class="preview-columns">
        <div class="preview-panel preview-form">
            <fieldset class="preview-fieldset" disabled>
                <legend class="preview-fieldset-title"><?= $escape($translator->t('preview.shared.display-name')) ?></legend>
                <?= $components->render('form-field', ['id' => 'account-display-name', 'name' => 'display_name', 'label' => $translator->t('preview.shared.display-name'), 'value' => 'Autor przykładowy', 'disabled' => true]) ?>
                <?= $components->render('button', ['label' => $translator->t('preview.account.save-name'), 'disabled' => true]) ?>
            </fieldset>
        </div>
        <div class="preview-panel preview-form">
            <fieldset class="preview-fieldset" disabled>
                <legend class="preview-fieldset-title"><?= $escape($translator->t('preview.account.change-password')) ?></legend>
                <?= $components->render('form-field', ['id' => 'account-current-password', 'name' => 'current_password', 'label' => $translator->t('preview.account.current-password'), 'type' => 'password', 'autocomplete' => 'off', 'disabled' => true]) ?>
                <?= $components->render('form-field', ['id' => 'account-new-password', 'name' => 'new_password', 'label' => $translator->t('preview.account.new-password'), 'type' => 'password', 'autocomplete' => 'off', 'disabled' => true]) ?>
                <?= $components->render('button', ['label' => $translator->t('preview.account.save-password'), 'disabled' => true]) ?>
            </fieldset>
        </div>
    </div>
    <p class="preview-muted"><?= $escape($translator->t('preview.account.note')) ?></p>
</section>
