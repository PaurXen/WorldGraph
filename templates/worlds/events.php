<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-events-title">
    <header class="preview-section-heading preview-heading--split">
        <div>
            <h2 id="world-events-title"><?= $escape($data['heading']) ?></h2>
            <p>Układ listy wydarzeń i informacji o ich opracowaniu. Zapis i chronologia powstaną w etapie 9.</p>
        </div>
        <?= $components->render('button', ['label' => 'Dodaj wydarzenie', 'disabled' => true]) ?>
    </header>
    <?= $components->render('alert', ['title' => 'Przykłady bez ustalonej daty', 'message' => 'Kolejność poniższych kart służy prezentacji układu. Nie definiuje chronologii ani kalendarza fikcyjnego świata.']) ?>
    <div class="preview-stack">
<?php foreach ($data['events'] as $event): ?>
        <?= $components->render('card', ['title' => $event['name'], 'text' => $event['summary'], 'meta' => $event['status']]) ?>
<?php endforeach; ?>
    </div>
</section>
