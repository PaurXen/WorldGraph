<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-entities-title">
    <header class="preview-section-heading preview-heading--split">
        <div>
            <h2 id="world-entities-title"><?= $escape($data['heading']) ?></h2>
            <p><?= $escape($translator->t('preview.entities.introduction')) ?></p>
        </div>
        <?= $components->render('button', ['label' => $translator->t('preview.entities.add'), 'disabled' => true]) ?>
    </header>
    <fieldset class="preview-filters" disabled>
        <legend class="preview-fieldset-title"><?= $escape($translator->t('preview.entities.filters')) ?></legend>
        <?= $components->render('form-field', ['id' => 'entity-search', 'name' => 'search', 'label' => $translator->t('preview.entities.search'), 'type' => 'search', 'placeholder' => $translator->t('preview.entities.placeholder'), 'disabled' => true]) ?>
        <?= $components->render('form-field', ['id' => 'entity-type', 'name' => 'type', 'label' => $translator->t('preview.entities.type'), 'type' => 'select', 'value' => 'all', 'options' => [['value' => 'all', 'label' => $translator->t('preview.entities.all-types')], ['value' => 'character', 'label' => $translator->t('preview.entities.characters')], ['value' => 'location', 'label' => $translator->t('preview.entities.locations')], ['value' => 'faction', 'label' => $translator->t('preview.entities.factions')], ['value' => 'race', 'label' => $translator->t('preview.entities.races')], ['value' => 'artifact', 'label' => $translator->t('preview.entities.artifacts')]], 'disabled' => true]) ?>
    </fieldset>
    <div class="preview-grid">
<?php foreach ($data['entities'] as $entity): ?>
        <?= $components->render('card', ['title' => $entity['name'], 'text' => $entity['summary'], 'meta' => $entity['type'] . $translator->t('preview.entities.example-suffix')]) ?>
<?php endforeach; ?>
    </div>
</section>
