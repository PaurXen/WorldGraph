<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-events-title">
    <header class="preview-section-heading preview-heading--split">
        <div>
            <h2 id="world-events-title"><?= $escape($data['heading']) ?></h2>
            <p><?= $escape($translator->t('preview.events.introduction')) ?></p>
        </div>
        <?= $components->render('button', ['label' => $translator->t('preview.events.add'), 'disabled' => true]) ?>
    </header>
    <?= $components->render('alert', ['title' => $translator->t('preview.events.notice-title'), 'message' => $translator->t('preview.events.notice-description')]) ?>
    <div class="preview-stack">
<?php foreach ($data['events'] as $event): ?>
        <?= $components->render('card', ['title' => $event['name'], 'text' => $event['summary'], 'meta' => $event['status']]) ?>
<?php endforeach; ?>
    </div>
</section>
