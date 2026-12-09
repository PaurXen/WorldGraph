<?php

declare(strict_types=1);

$navigationLinks = [
    ['label' => 'Start', 'href' => '/'],
    ['label' => 'Odkrywaj', 'href' => '/preview/discover'],
    ['label' => 'Biblioteka', 'href' => '/preview/library'],
    ['label' => 'Świat', 'href' => '/preview/world'],
    ['label' => 'Ustawienia konta', 'href' => '/preview/account/settings'],
    ['label' => 'Podglądy', 'href' => '/preview'],
];
$currentPath = is_string($data['currentPath'] ?? null) ? $data['currentPath'] : null;
$escapeNavigation = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
        <nav class="main-nav" id="main-navigation" aria-label="Główna nawigacja">
            <ul class="main-nav__list">
<?php foreach ($navigationLinks as $navigationLink): ?>
                <li><a href="<?= $escapeNavigation($navigationLink['href']) ?>"<?php if ($currentPath === $navigationLink['href']): ?> aria-current="page"<?php endif; ?>><?= $escapeNavigation($navigationLink['label']) ?></a></li>
<?php endforeach; ?>
            </ul>
        </nav>
