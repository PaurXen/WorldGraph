<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-consistency-title">
    <header class="preview-section-heading">
        <h2 id="world-consistency-title"><?= $escape($data['heading']) ?></h2>
        <p>Zaplanowane rozszerzenie analizy danych świata.</p>
    </header>
    <?= $components->render('alert', ['title' => 'Spójność — TBI', 'message' => 'Kontrola spójności należy do extended MVP, etap 10. W podstawowym MVP zakładka pozostaje placeholderem.']) ?>
    <div class="preview-placeholder">
        <span class="preview-placeholder-symbol" aria-hidden="true">✧</span>
        <h3>Miejsce na wyniki przyszłej analizy</h3>
        <p>Moduł będzie analizował już utworzone karty, relacje, grafy i wydarzenia, wskazując nieścisłości oraz potencjalne naciągnięcia fabularne. W tym podglądzie analiza nie jest wykonywana.</p>
        <?= $components->render('button', ['label' => 'Uruchom analizę', 'disabled' => true]) ?>
    </div>
</section>
