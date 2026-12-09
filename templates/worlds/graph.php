<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-graph-title">
    <header class="preview-section-heading">
        <h2 id="world-graph-title"><?= $escape($data['heading']) ?></h2>
        <p>Planowane sposoby oglądania tych samych danych świata.</p>
    </header>
    <?= $components->render('alert', ['title' => 'Graf — TBI', 'message' => 'Widok prezentuje wyłącznie układ. Wizualizacje relacji, lokacji i wpływu postaci powstaną w etapie 7, a zależności wydarzeń w etapie 9.']) ?>
    <div class="preview-placeholder" aria-label="Miejsce na przyszłą wizualizację grafu">
        <span class="preview-placeholder-symbol" aria-hidden="true">◇</span>
        <h3>Miejsce na wizualizację</h3>
        <p>Wybór elementów, przesuwanie i przybliżanie grafu zostaną podłączone wraz z modułem. Podgląd nie przedstawia wyników ani aktywnego grafu.</p>
    </div>
    <div class="preview-grid preview-grid--two">
        <?= $components->render('card', ['title' => 'Relacje', 'text' => 'Karty świata i opisane powiązania między nimi.']) ?>
        <?= $components->render('card', ['title' => 'Lokacje', 'text' => 'Połączenia między kartami miejsc, wyodrębnione z danych tego samego świata.']) ?>
        <?= $components->render('card', ['title' => 'Los — wpływ postaci', 'text' => 'Wpływ poszczególnych postaci na inne postacie i ich działania w fabule.']) ?>
        <?= $components->render('card', ['title' => 'Wydarzenia', 'text' => 'Wydarzenia oraz ich zależności, współdzielone z zakładką Wydarzenia.']) ?>
    </div>
</section>
