<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-about-title">
    <header class="preview-section-heading">
        <h2 id="world-about-title"><?= $escape($data['heading']) ?></h2>
        <p><?= $escape($translator->t('preview.about.introduction')) ?></p>
    </header>
    <div class="preview-columns">
        <article class="preview-panel preview-copy">
            <p class="preview-eyebrow"><?= $escape($translator->t('preview.about.eyebrow')) ?></p>
            <h3>Wiele historii pod wspólnym niebem</h3>
            <p><?= $escape($data['world']['summary']) ?></p>
            <p><?= $escape($translator->t('preview.about.explanation')) ?></p>
            <p><?= $escape($translator->t('preview.about.navigation-note')) ?></p>
            <?= $components->render('button', ['label' => $translator->t('preview.about.edit'), 'variant' => 'secondary', 'disabled' => true]) ?>
        </article>
        <aside class="preview-stack" aria-label="<?= $escape($translator->t('preview.about.aside-label')) ?>">
            <?= $components->render('card', ['title' => $translator->t('preview.about.cards-title'), 'text' => $translator->t('preview.about.cards-description'), 'actions' => [['label' => $translator->t('preview.about.cards-link'), 'href' => $translator->url($data['links']['world-entities'])]]]) ?>
            <?= $components->render('card', ['title' => $translator->t('preview.about.events-title'), 'text' => $translator->t('preview.about.events-description'), 'actions' => [['label' => $translator->t('preview.about.events-link'), 'href' => $translator->url($data['links']['world-events'])]]]) ?>
        </aside>
    </div>
</section>
