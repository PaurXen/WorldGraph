<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content container" aria-labelledby="preview-title">
    <header class="preview-heading">
        <p class="preview-eyebrow"><?= $escape($translator->t('preview.index.eyebrow')) ?></p>
        <h1 id="preview-title"><?= $escape($data['heading']) ?></h1>
        <p><?= $escape($translator->t('preview.index.introduction')) ?></p>
    </header>
    <div class="preview-grid">
<?php foreach ($data['pages'] as $page): ?>
        <?= $components->render('card', [
            'title' => $page['label'], 'text' => $page['description'], 'headingLevel' => 2,
            'meta' => $translator->t('preview.shared.interface'),
            'actions' => [['label' => $translator->t('preview.shared.open'), 'href' => $translator->url($page['path']), 'icon' => '↗']],
        ]) ?>
<?php endforeach; ?>
    </div>
    <section class="state-examples" id="interface-states" aria-labelledby="interface-states-title">
        <header class="state-examples__header">
            <h2 id="interface-states-title"><?= $escape($translator->t('states.heading')) ?></h2>
            <p><?= $escape($translator->t('states.introduction')) ?></p>
        </header>
        <div class="state-examples__grid">
            <div class="state-examples__item" data-state-example="empty">
                <h3 class="state-examples__label"><?= $escape($translator->t('states.empty.label')) ?></h3>
                <?= $components->render('card', [
                    'title' => $translator->t('states.empty.title'),
                    'text' => $translator->t('states.empty.message'),
                    'headingLevel' => 4,
                ]) ?>
                <p class="state-examples__note"><?= $escape($translator->t('states.empty.search-note')) ?></p>
            </div>
            <div class="state-examples__item" data-state-example="loading">
                <h3 class="state-examples__label"><?= $escape($translator->t('states.loading.label')) ?></h3>
                <span class="state-loading-indicator" aria-hidden="true"></span>
                <?= $components->render('card', [
                    'title' => $translator->t('states.loading.title'),
                    'text' => $translator->t('states.loading.message'),
                    'headingLevel' => 4,
                ]) ?>
            </div>
            <div class="state-examples__item" data-state-example="success">
                <h3 class="state-examples__label"><?= $escape($translator->t('states.success.label')) ?></h3>
                <?= $components->render('alert', [
                    'title' => $translator->t('states.success.title'),
                    'message' => $translator->t('states.success.message'),
                    'variant' => 'success', 'announce' => false,
                ]) ?>
            </div>
            <div class="state-examples__item" data-state-example="error">
                <h3 class="state-examples__label"><?= $escape($translator->t('states.error.label')) ?></h3>
                <?= $components->render('alert', [
                    'title' => $translator->t('states.error.title'),
                    'message' => $translator->t('states.error.message'),
                    'variant' => 'error', 'announce' => false,
                ]) ?>
            </div>
        </div>
        <p class="state-examples__note"><?= $escape($translator->t('states.scope-note')) ?></p>
    </section>
</section>
