<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content container" aria-labelledby="library-title">
    <header class="preview-heading preview-heading--split">
        <div>
            <p class="preview-eyebrow"><?= $escape($translator->t('preview.library.eyebrow')) ?></p>
            <h1 id="library-title"><?= $escape($data['heading']) ?></h1>
            <p><?= $escape($translator->t('preview.library.introduction')) ?></p>
        </div>
        <?= $components->render('button', ['label' => $translator->t('preview.library.create'), 'disabled' => true]) ?>
    </header>
    <section class="preview-panel preview-continue" aria-labelledby="continue-title">
        <div>
            <p class="preview-eyebrow"><?= $escape($translator->t('preview.library.continue')) ?></p>
            <h2 id="continue-title"><?= $escape($data['world']['name']) ?></h2>
            <p class="preview-copy"><?= $escape($data['world']['summary']) ?></p>
        </div>
        <?= $components->render('button', ['label' => $translator->t('preview.library.open-project'), 'href' => $translator->url($data['links']['world-about']), 'icon' => '↗']) ?>
    </section>
    <fieldset class="preview-filters" disabled>
        <legend class="preview-fieldset-title"><?= $escape($translator->t('preview.library.filters')) ?></legend>
        <?= $components->render('form-field', ['id' => 'library-search', 'name' => 'search', 'label' => $translator->t('preview.library.search'), 'type' => 'search', 'placeholder' => $translator->t('preview.shared.world-name'), 'disabled' => true]) ?>
        <?= $components->render('form-field', ['id' => 'library-scope', 'name' => 'scope', 'label' => $translator->t('preview.library.scope'), 'type' => 'select', 'value' => 'all', 'options' => [['value' => 'all', 'label' => $translator->t('preview.library.all')], ['value' => 'own', 'label' => $translator->t('preview.library.own')], ['value' => 'shared', 'label' => $translator->t('preview.library.shared')]], 'disabled' => true]) ?>
    </fieldset>
    <div class="preview-grid">
<?php foreach ($data['worlds'] as $world): ?>
        <?= $components->render('card', [
            'title' => $world['name'], 'text' => $world['description'], 'meta' => $world['meta'], 'headingLevel' => 2,
            'actions' => [['label' => $translator->t('preview.shared.view-world'), 'href' => $translator->url($data['links']['world-about'])]],
        ]) ?>
<?php endforeach; ?>
    </div>
    <p class="preview-muted"><?= $escape($translator->t('preview.library.note')) ?></p>
</section>
