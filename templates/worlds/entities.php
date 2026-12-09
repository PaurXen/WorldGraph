<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-entities-title">
    <header class="preview-section-heading preview-heading--split">
        <div>
            <h2 id="world-entities-title"><?= $escape($data['heading']) ?></h2>
            <p>Przykładowe elementy encyklopedii świata. Szczegóły i edycja powstaną w etapie 5.</p>
        </div>
        <?= $components->render('button', ['label' => 'Dodaj kartę', 'disabled' => true]) ?>
    </header>
    <fieldset class="preview-filters" disabled>
        <legend class="preview-fieldset-title">Wyszukiwanie i filtrowanie — podgląd</legend>
        <?= $components->render('form-field', ['id' => 'entity-search', 'name' => 'search', 'label' => 'Szukaj karty', 'type' => 'search', 'placeholder' => 'Nazwa lub opis elementu', 'disabled' => true]) ?>
        <?= $components->render('form-field', ['id' => 'entity-type', 'name' => 'type', 'label' => 'Typ elementu', 'type' => 'select', 'value' => 'all', 'options' => [['value' => 'all', 'label' => 'Wszystkie typy'], ['value' => 'character', 'label' => 'Postacie'], ['value' => 'location', 'label' => 'Lokacje'], ['value' => 'faction', 'label' => 'Frakcje'], ['value' => 'race', 'label' => 'Rasy / gatunki'], ['value' => 'artifact', 'label' => 'Artefakty']], 'disabled' => true]) ?>
    </fieldset>
    <div class="preview-grid">
<?php foreach ($data['entities'] as $entity): ?>
        <?= $components->render('card', ['title' => $entity['name'], 'text' => $entity['summary'], 'meta' => $entity['type'] . ' · przykład']) ?>
<?php endforeach; ?>
    </div>
</section>
