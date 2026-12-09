<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content preview-auth container" aria-labelledby="register-title">
    <header class="preview-heading">
        <p class="preview-eyebrow">Miejsce na nową opowieść</p>
        <h1 id="register-title"><?= $escape($data['heading']) ?></h1>
        <p>Podgląd układu rejestracji. Nie tworzy konta i nie zapisuje danych.</p>
    </header>
    <div class="preview-panel preview-form">
        <fieldset class="preview-fieldset" disabled>
            <legend class="preview-fieldset-title">Nowe konto — pola nieaktywne</legend>
            <?= $components->render('form-field', ['id' => 'register-name', 'name' => 'display_name', 'label' => 'Nazwa wyświetlana', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('form-field', ['id' => 'register-email', 'name' => 'email', 'label' => 'Adres e-mail', 'type' => 'email', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('form-field', ['id' => 'register-password', 'name' => 'password', 'label' => 'Hasło', 'type' => 'password', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('form-field', ['id' => 'register-password-repeat', 'name' => 'password_repeat', 'label' => 'Powtórz hasło', 'type' => 'password', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('button', ['label' => 'Utwórz konto', 'disabled' => true]) ?>
        </fieldset>
        <p class="preview-muted">Obsługa rejestracji powstanie w etapie 3. Podgląd nie wysyła zawartości pól.</p>
    </div>
    <p class="preview-copy">Masz już konto? <a class="preview-text-link" href="<?= $escape($data['links']['login']) ?>">Zobacz podgląd logowania</a>.</p>
</section>
