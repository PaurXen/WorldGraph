<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content container" aria-labelledby="account-settings-title">
    <header class="preview-heading">
        <p class="preview-eyebrow">Preferencje konta · podgląd</p>
        <h1 id="account-settings-title"><?= $escape($data['heading']) ?></h1>
        <p>Układ edycji danych własnego konta. Nie odczytuje profilu ani danych zalogowanego użytkownika.</p>
    </header>
    <div class="preview-columns">
        <div class="preview-panel preview-form">
            <fieldset class="preview-fieldset" disabled>
                <legend class="preview-fieldset-title">Nazwa wyświetlana</legend>
                <?= $components->render('form-field', ['id' => 'account-display-name', 'name' => 'display_name', 'label' => 'Nazwa wyświetlana', 'value' => 'Autor przykładowy', 'disabled' => true]) ?>
                <?= $components->render('button', ['label' => 'Zapisz nazwę', 'disabled' => true]) ?>
            </fieldset>
        </div>
        <div class="preview-panel preview-form">
            <fieldset class="preview-fieldset" disabled>
                <legend class="preview-fieldset-title">Zmiana hasła</legend>
                <?= $components->render('form-field', ['id' => 'account-current-password', 'name' => 'current_password', 'label' => 'Obecne hasło', 'type' => 'password', 'autocomplete' => 'off', 'disabled' => true]) ?>
                <?= $components->render('form-field', ['id' => 'account-new-password', 'name' => 'new_password', 'label' => 'Nowe hasło', 'type' => 'password', 'autocomplete' => 'off', 'disabled' => true]) ?>
                <?= $components->render('button', ['label' => 'Zmień hasło', 'disabled' => true]) ?>
            </fieldset>
        </div>
    </div>
    <p class="preview-muted">Pola są nieaktywne. Nie wpisuj rzeczywistych danych dostępowych; obsługa kont powstanie w etapie 3.</p>
</section>
