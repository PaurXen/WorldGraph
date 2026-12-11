<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content container" aria-labelledby="discover-title">
    <header class="preview-heading preview-heading--split">
        <div>
            <p class="preview-eyebrow"><?= $escape($translator->t('preview.discover.eyebrow')) ?></p>
            <h1 id="discover-title"><?= $escape($data['heading']) ?></h1>
            <p><?= $escape($translator->t('preview.discover.introduction')) ?></p>
        </div>
        <?= $components->render('button', ['label' => $translator->t('preview.discover.library'), 'href' => $translator->url($data['links']['library']), 'variant' => 'secondary']) ?>
    </header>
    <fieldset class="preview-filters" disabled>
        <legend class="preview-fieldset-title"><?= $escape($translator->t('preview.discover.filters')) ?></legend>
        <?= $components->render('form-field', ['id' => 'discover-search', 'name' => 'search', 'label' => $translator->t('preview.discover.search'), 'type' => 'search', 'placeholder' => $translator->t('preview.discover.placeholder'), 'disabled' => true]) ?>
        <?= $components->render('form-field', ['id' => 'discover-sort', 'name' => 'sort', 'label' => $translator->t('preview.discover.sort'), 'type' => 'select', 'value' => 'recent', 'options' => [['value' => 'recent', 'label' => $translator->t('preview.discover.recent')], ['value' => 'name', 'label' => $translator->t('preview.shared.world-name')]], 'disabled' => true]) ?>
    </fieldset>
    <p class="preview-muted"><?= $escape($translator->t('preview.discover.note')) ?></p>
    <div class="preview-grid">
<?php foreach ($data['worlds'] as $world): ?>
        <?= $components->render('card', [
            'title' => $world['name'], 'text' => $world['description'], 'meta' => $world['meta'], 'headingLevel' => 2,
            'actions' => [['label' => $translator->t('preview.shared.view-world'), 'href' => $translator->url($data['links']['world-about']), 'icon' => '↗']],
        ]) ?>
<?php endforeach; ?>
    </div>
</section>
