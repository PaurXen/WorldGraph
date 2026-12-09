<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content container" aria-labelledby="library-title">
    <header class="preview-heading preview-heading--split">
        <div>
            <p class="preview-eyebrow">Twoja przestrzeń do tworzenia</p>
            <h1 id="library-title"><?= $escape($data['heading']) ?></h1>
            <p>Układ biblioteki własnych i udostępnionych światów. Lista poniżej zawiera wyłącznie przykładowe projekty.</p>
        </div>
        <?= $components->render('button', ['label' => 'Utwórz świat', 'disabled' => true]) ?>
    </header>
    <section class="preview-panel preview-continue" aria-labelledby="continue-title">
        <div>
            <p class="preview-eyebrow">Kontynuuj odkrywanie podglądów</p>
            <h2 id="continue-title"><?= $escape($data['world']['name']) ?></h2>
            <p class="preview-copy"><?= $escape($data['world']['summary']) ?></p>
        </div>
        <?= $components->render('button', ['label' => 'Otwórz podgląd projektu', 'href' => $data['links']['world-about'], 'icon' => '↗']) ?>
    </section>
    <fieldset class="preview-filters" disabled>
        <legend class="preview-fieldset-title">Przeglądanie biblioteki — podgląd</legend>
        <?= $components->render('form-field', ['id' => 'library-search', 'name' => 'search', 'label' => 'Szukaj w bibliotece', 'type' => 'search', 'placeholder' => 'Nazwa świata', 'disabled' => true]) ?>
        <?= $components->render('form-field', ['id' => 'library-scope', 'name' => 'scope', 'label' => 'Pokaż światy', 'type' => 'select', 'value' => 'all', 'options' => [['value' => 'all', 'label' => 'Wszystkie'], ['value' => 'own', 'label' => 'Własne'], ['value' => 'shared', 'label' => 'Udostępnione']], 'disabled' => true]) ?>
    </fieldset>
    <div class="preview-grid">
<?php foreach ($data['worlds'] as $world): ?>
        <?= $components->render('card', [
            'title' => $world['name'], 'text' => $world['description'], 'meta' => $world['meta'], 'headingLevel' => 2,
            'actions' => [['label' => 'Zobacz podgląd świata', 'href' => $data['links']['world-about']]],
        ]) ?>
<?php endforeach; ?>
    </div>
    <p class="preview-muted">Każda karta otwiera ten sam przykładowy projekt. Podgląd nie określa członkostwa ani uprawnień użytkownika.</p>
</section>
