<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-consistency-title">
    <header class="preview-section-heading">
        <h2 id="world-consistency-title"><?= $escape($data['heading']) ?></h2>
        <p><?= $escape($translator->t('preview.consistency.introduction')) ?></p>
    </header>
    <?= $components->render('alert', ['title' => $translator->t('preview.consistency.tbi-title'), 'message' => $translator->t('preview.consistency.tbi-description')]) ?>
    <div class="preview-placeholder">
        <span class="preview-placeholder-symbol" aria-hidden="true">✧</span>
        <h3><?= $escape($translator->t('preview.consistency.placeholder-title')) ?></h3>
        <p><?= $escape($translator->t('preview.consistency.placeholder-description')) ?></p>
        <?= $components->render('button', ['label' => $translator->t('preview.consistency.run'), 'disabled' => true]) ?>
    </div>
</section>
