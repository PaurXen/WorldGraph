<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="preview-content container" aria-labelledby="preview-title">
    <header class="preview-heading">
        <p class="preview-eyebrow">Interfejs WorldGraph</p>
        <h1 id="preview-title"><?= $escape($data['heading']) ?></h1>
        <p>Wybierz ekran, aby obejrzeć jego układ i przejścia między stronami. Przykładowe dane nie są zapisywane, a formularze pozostają nieaktywne.</p>
    </header>
    <div class="preview-grid">
<?php foreach ($data['pages'] as $page): ?>
        <?= $components->render('card', [
            'title' => $page['label'], 'text' => $page['description'], 'headingLevel' => 2,
            'meta' => 'Podgląd interfejsu',
            'actions' => [['label' => 'Otwórz podgląd', 'href' => $page['path'], 'icon' => '↗']],
        ]) ?>
<?php endforeach; ?>
    </div>
</section>
