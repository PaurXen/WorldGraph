<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$worldTabs = [
    'about' => ['O świecie', 'world-about'],
    'graph' => ['Graf', 'world-graph'],
    'entities' => ['Karty', 'world-entities'],
    'events' => ['Wydarzenia', 'world-events'],
    'consistency' => ['Spójność', 'world-consistency'],
];

?>
<div class="preview-world-header container">
    <header class="preview-heading preview-heading--split">
        <div>
            <p class="preview-eyebrow">Projekt świata · dane przykładowe</p>
            <h1><?= $escape($data['world']['name']) ?></h1>
            <p><?= $escape($data['world']['summary']) ?></p>
            <p class="preview-muted">Autor: <?= $escape($data['world']['author']) ?></p>
        </div>
        <a class="preview-settings-link" href="<?= $escape($data['links']['world-settings']) ?>"<?php if ($data['currentPath'] === $data['links']['world-settings']): ?> aria-current="page"<?php endif; ?>>Ustawienia świata</a>
    </header>
    <nav class="preview-world-tabs" aria-label="Zakładki podglądu świata">
<?php foreach ($worldTabs as $tab => [$label, $link]): ?>
        <a href="<?= $escape($data['links'][$link]) ?>"<?php if ($data['worldTab'] === $tab): ?> aria-current="page"<?php endif; ?>><?= $escape($label) ?></a>
<?php endforeach; ?>
    </nav>
</div>
