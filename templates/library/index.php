<?php

declare(strict_types=1);

?>
<section class="world-list container" aria-labelledby="library-title">
    <h1 id="library-title"><?= htmlspecialchars($translator->t('auth.library.title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    <div class="empty-worlds">
        <svg width="48" height="48" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 8h9v32H5zM14 13h9v27h-9zM24 10l9-2 9 30-9 2zM5 15h9M5 33h9M14 19h9M14 34h9M26 16l9-2M31 34l9-2"/>
        </svg>
        <?= $components->render('card', [
            'headingLevel' => 2,
            'title' => $translator->t('auth.library.empty'),
            'text' => $translator->t('auth.library.description'),
            'actions' => [['label' => $translator->t('common.nav.discover'), 'href' => $translator->url('/')]],
        ]) ?>
    </div>
</section>
