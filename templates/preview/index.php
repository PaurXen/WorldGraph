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
</section>
