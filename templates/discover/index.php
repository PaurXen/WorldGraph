<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content container" aria-labelledby="discover-title">
    <header class="preview-heading preview-heading--split">
        <div>
            <p class="preview-eyebrow">Opowieści czekają na odkrycie</p>
            <h1 id="discover-title"><?= $escape($data['heading']) ?></h1>
            <p>Przykładowy układ katalogu światów. Docelowo pojawią się tutaj wyłącznie opublikowane projekty.</p>
        </div>
        <?= $components->render('button', ['label' => 'Podgląd biblioteki', 'href' => $data['links']['library'], 'variant' => 'secondary']) ?>
    </header>
    <fieldset class="preview-filters" disabled>
        <legend class="preview-fieldset-title">Wyszukiwanie i sortowanie — podgląd</legend>
        <?= $components->render('form-field', ['id' => 'discover-search', 'name' => 'search', 'label' => 'Szukaj świata', 'type' => 'search', 'placeholder' => 'Nazwa lub opis świata', 'disabled' => true]) ?>
        <?= $components->render('form-field', ['id' => 'discover-sort', 'name' => 'sort', 'label' => 'Sortowanie', 'type' => 'select', 'value' => 'recent', 'options' => [['value' => 'recent', 'label' => 'Ostatnio aktualizowane'], ['value' => 'name', 'label' => 'Nazwa świata']], 'disabled' => true]) ?>
    </fieldset>
    <p class="preview-muted">Wszystkie przykłady prowadzą do tego samego podglądu projektu Asteria.</p>
    <div class="preview-grid">
<?php foreach ($data['worlds'] as $world): ?>
        <?= $components->render('card', [
            'title' => $world['name'], 'text' => $world['description'], 'meta' => $world['meta'], 'headingLevel' => 2,
            'actions' => [['label' => 'Zobacz podgląd świata', 'href' => $data['links']['world-about'], 'icon' => '↗']],
        ]) ?>
<?php endforeach; ?>
    </div>
</section>
