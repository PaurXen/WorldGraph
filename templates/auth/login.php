<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content preview-auth container" aria-labelledby="login-title">
    <header class="preview-heading">
        <p class="preview-eyebrow">Wróć do swoich historii</p>
        <h1 id="login-title"><?= $escape($data['heading']) ?></h1>
        <p>Podgląd układu logowania. Nie tworzy sesji i nie weryfikuje danych.</p>
    </header>
    <div class="preview-panel preview-form">
        <fieldset class="preview-fieldset" disabled>
            <legend class="preview-fieldset-title">Dane logowania — pola nieaktywne</legend>
            <?= $components->render('form-field', ['id' => 'login-email', 'name' => 'email', 'label' => 'Adres e-mail', 'type' => 'email', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('form-field', ['id' => 'login-password', 'name' => 'password', 'label' => 'Hasło', 'type' => 'password', 'autocomplete' => 'off', 'disabled' => true]) ?>
            <?= $components->render('button', ['label' => 'Zaloguj się', 'disabled' => true]) ?>
        </fieldset>
        <p class="preview-muted">Logowanie zostanie podłączone w etapie 3. Nie wpisuj rzeczywistych danych dostępowych.</p>
    </div>
    <p class="preview-copy">Pierwsza wizyta? <a class="preview-text-link" href="<?= $escape($data['links']['register']) ?>">Zobacz podgląd rejestracji</a>.</p>
</section>
