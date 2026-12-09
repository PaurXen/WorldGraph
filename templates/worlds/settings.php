<?php

declare(strict_types=1);

require dirname(__DIR__) . '/partials/world-header.php';

?>
<section class="preview-content container" aria-labelledby="world-settings-title">
    <header class="preview-section-heading">
        <h2 id="world-settings-title"><?= $escape($data['heading']) ?></h2>
        <p>Układ ustawień projektu. Kontrola dostępu i zapis zostaną podłączone w module światów.</p>
    </header>
    <div class="preview-columns">
        <div class="preview-panel preview-form">
            <fieldset class="preview-fieldset" disabled>
                <legend class="preview-fieldset-title">Podstawowe informacje</legend>
                <?= $components->render('form-field', ['id' => 'world-name', 'name' => 'name', 'label' => 'Nazwa świata', 'value' => $data['world']['name'], 'required' => true, 'disabled' => true]) ?>
                <?= $components->render('form-field', ['id' => 'world-summary', 'name' => 'summary', 'label' => 'Krótki opis', 'type' => 'textarea', 'value' => $data['world']['summary'], 'rows' => 4, 'disabled' => true]) ?>
                <?= $components->render('form-field', ['id' => 'world-privacy', 'name' => 'privacy', 'label' => 'Przykład ustawienia prywatności', 'type' => 'select', 'value' => 'private', 'options' => [['value' => 'private', 'label' => 'Prywatny'], ['value' => 'restricted', 'label' => 'Ograniczony'], ['value' => 'public', 'label' => 'Publiczny']], 'help' => 'Wybór w podglądzie nie określa dostępu do rzeczywistego świata.', 'disabled' => true]) ?>
                <?= $components->render('button', ['label' => 'Zapisz ustawienia', 'disabled' => true]) ?>
            </fieldset>
        </div>
        <div class="preview-stack">
            <?= $components->render('card', ['title' => 'Członkowie projektu', 'text' => 'Docelowo znajdzie się tutaj nadawanie dostępu i zarządzanie rolami zgodnie z uprawnieniami. Podgląd nie przypisuje użytkownikowi żadnej roli.', 'actions' => [['label' => 'Zarządzaj członkami', 'variant' => 'secondary', 'disabled' => true]]]) ?>
            <?= $components->render('card', ['title' => 'Usunięcie świata', 'text' => 'Operacja zostanie udostępniona wyłącznie Twórcy, z potwierdzeniem i wpisem w historii zmian.', 'actions' => [['label' => 'Usuń świat', 'variant' => 'danger', 'disabled' => true]]]) ?>
        </div>
    </div>
</section>
