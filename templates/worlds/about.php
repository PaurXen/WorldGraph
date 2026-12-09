<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-about-title">
    <header class="preview-section-heading">
        <h2 id="world-about-title"><?= $escape($data['heading']) ?></h2>
        <p>Wprowadzenie do projektu i miejsce na jego założenia.</p>
    </header>
    <div class="preview-columns">
        <article class="preview-panel preview-copy">
            <p class="preview-eyebrow">Wstęp do świata</p>
            <h3>Wiele historii pod wspólnym niebem</h3>
            <p><?= $escape($data['world']['summary']) ?></p>
            <p>Postacie, miejsca i wydarzenia tworzą wspólną opowieść. Ten przykładowy opis pokazuje miejsce na wstęp autora, kierunek fabuły i najważniejsze tematy świata.</p>
            <p>Układ zakładek pozwala przechodzić od wprowadzenia do kart, powiązań i wydarzeń. Obecne podglądy nie zapisują treści ani nie udostępniają danych rzeczywistych projektów.</p>
            <?= $components->render('button', ['label' => 'Edytuj wprowadzenie', 'variant' => 'secondary', 'disabled' => true]) ?>
        </article>
        <aside class="preview-stack" aria-label="Informacje o podglądzie świata">
            <?= $components->render('card', ['title' => 'Poznaj elementy świata', 'text' => 'Przykładowe karty pokazują postać, miejsce i artefakt z demonstracyjnego projektu.', 'actions' => [['label' => 'Podgląd kart', 'href' => $data['links']['world-entities']]]]) ?>
            <?= $components->render('card', ['title' => 'Zaplanuj historię', 'text' => 'Zakładka wydarzeń przedstawia układ przyszłej listy. Chronologia i zapis zostaną dodane w odpowiednim module.', 'actions' => [['label' => 'Podgląd wydarzeń', 'href' => $data['links']['world-events']]]]) ?>
        </aside>
    </div>
</section>
