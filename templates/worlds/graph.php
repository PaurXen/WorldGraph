<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-graph-title">
    <header class="preview-section-heading">
        <h2 id="world-graph-title"><?= $escape($data['heading']) ?></h2>
        <p><?= $escape($translator->t('preview.graph.introduction')) ?></p>
    </header>
    <?= $components->render('alert', ['title' => $translator->t('preview.graph.tbi-title'), 'message' => $translator->t('preview.graph.tbi-description')]) ?>
    <div class="preview-placeholder" aria-label="<?= $escape($translator->t('preview.graph.placeholder-label')) ?>">
        <span class="preview-placeholder-symbol" aria-hidden="true">◇</span>
        <h3><?= $escape($translator->t('preview.graph.placeholder-title')) ?></h3>
        <p><?= $escape($translator->t('preview.graph.placeholder-description')) ?></p>
    </div>
    <div class="preview-grid preview-grid--two">
        <?= $components->render('card', ['title' => $translator->t('preview.graph.relationships-title'), 'text' => $translator->t('preview.graph.relationships-description')]) ?>
        <?= $components->render('card', ['title' => $translator->t('preview.graph.locations-title'), 'text' => $translator->t('preview.graph.locations-description')]) ?>
        <?= $components->render('card', ['title' => $translator->t('preview.graph.influences-title'), 'text' => $translator->t('preview.graph.influences-description')]) ?>
        <?= $components->render('card', ['title' => $translator->t('preview.pages.world-events.heading'), 'text' => $translator->t('preview.graph.events-description')]) ?>
    </div>
</section>
