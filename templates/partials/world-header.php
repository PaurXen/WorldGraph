<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$worldTabs = [
    'about' => ['common.world.about', 'world-about'],
    'graph' => ['common.world.graph', 'world-graph'],
    'entities' => ['common.world.entities', 'world-entities'],
    'events' => ['common.world.events', 'world-events'],
    'consistency' => ['common.world.consistency', 'world-consistency'],
];

?>
<div class="preview-world-header container">
    <header class="preview-heading preview-heading--split">
        <div>
            <p class="preview-eyebrow"><?= $escape($translator->t('common.world.preview')) ?></p>
            <h1><?= $escape($data['world']['name']) ?></h1>
            <p><?= $escape($data['world']['summary']) ?></p>
            <p class="preview-muted"><?= $escape($translator->t('common.world.author', ['name' => $data['world']['author']])) ?></p>
        </div>
        <a class="preview-settings-link" href="<?= $escape($translator->url($data['links']['world-settings'])) ?>"<?php if ($data['currentPath'] === $data['links']['world-settings']): ?> aria-current="page"<?php endif; ?>><?= $escape($translator->t('common.world.settings')) ?></a>
    </header>
    <nav class="preview-world-tabs" aria-label="<?= $escape($translator->t('common.world.tabs')) ?>">
<?php foreach ($worldTabs as $tab => [$label, $link]): ?>
        <a href="<?= $escape($translator->url($data['links'][$link])) ?>"<?php if ($data['worldTab'] === $tab): ?> aria-current="page"<?php endif; ?>><?= $escape($translator->t($label)) ?></a>
<?php endforeach; ?>
    </nav>
</div>
