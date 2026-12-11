<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-settings-title">
    <header class="preview-section-heading">
        <h2 id="world-settings-title"><?= $escape($data['heading']) ?></h2>
        <p><?= $escape($translator->t('preview.world-settings.introduction')) ?></p>
    </header>
    <div class="preview-columns">
        <div class="preview-panel preview-form">
            <fieldset class="preview-fieldset" disabled>
                <legend class="preview-fieldset-title"><?= $escape($translator->t('preview.world-settings.basics')) ?></legend>
                <?= $components->render('form-field', ['id' => 'world-name', 'name' => 'name', 'label' => $translator->t('preview.shared.world-name'), 'value' => $data['world']['name'], 'required' => true, 'disabled' => true]) ?>
                <?= $components->render('form-field', ['id' => 'world-summary', 'name' => 'summary', 'label' => $translator->t('preview.world-settings.summary'), 'type' => 'textarea', 'value' => $data['world']['summary'], 'rows' => 4, 'disabled' => true]) ?>
                <?= $components->render('form-field', ['id' => 'world-privacy', 'name' => 'privacy', 'label' => $translator->t('preview.world-settings.privacy'), 'type' => 'select', 'value' => 'private', 'options' => [['value' => 'private', 'label' => $translator->t('preview.world-settings.private')], ['value' => 'restricted', 'label' => $translator->t('preview.world-settings.restricted')], ['value' => 'public', 'label' => $translator->t('preview.world-settings.public')]], 'help' => $translator->t('preview.world-settings.privacy-help'), 'disabled' => true]) ?>
                <?= $components->render('button', ['label' => $translator->t('preview.world-settings.save'), 'disabled' => true]) ?>
            </fieldset>
        </div>
        <div class="preview-stack">
            <?= $components->render('card', ['title' => $translator->t('preview.world-settings.members-title'), 'text' => $translator->t('preview.world-settings.members-description'), 'actions' => [['label' => $translator->t('preview.world-settings.members-action'), 'variant' => 'secondary', 'disabled' => true]]]) ?>
            <?= $components->render('card', ['title' => $translator->t('preview.world-settings.delete-title'), 'text' => $translator->t('preview.world-settings.delete-description'), 'actions' => [['label' => $translator->t('preview.world-settings.delete-action'), 'variant' => 'danger', 'disabled' => true]]]) ?>
        </div>
    </div>
</section>
