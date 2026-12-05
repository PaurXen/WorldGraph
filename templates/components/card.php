<?php

declare(strict_types=1);

$heading = 'h' . $props['headingLevel'];

?>
<article class="card card--<?= $escape($props['variant']) ?>">
<?php if ($props['number'] !== '' || $props['symbol'] !== ''): ?>
    <div class="card__header">
        <span class="card__number"><?= $escape($props['number']) ?></span>
        <span class="card__symbol" aria-hidden="true"><?= $escape($props['symbol']) ?></span>
    </div>
<?php endif; ?>
    <<?= $heading ?> class="card__title"><?= $escape($props['title']) ?></<?= $heading ?>>
<?php if ($props['text'] !== ''): ?>
    <p class="card__text"><?= $escape($props['text']) ?></p>
<?php endif; ?>
<?php if ($props['meta'] !== ''): ?>
    <span class="card__meta"><?= $escape($props['meta']) ?></span>
<?php endif; ?>
<?php if ($props['actions'] !== []): ?>
    <div class="card__actions">
<?php foreach ($props['actions'] as $action): ?>
        <?= $components->render('button', $action) ?>
<?php endforeach; ?>
    </div>
<?php endif; ?>
</article>
