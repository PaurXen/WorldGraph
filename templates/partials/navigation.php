<?php

declare(strict_types=1);

$navigationLinks = [
    ['label' => 'common.nav.start', 'href' => '/'],
    ['label' => 'common.nav.discover', 'href' => '/preview/discover'],
    ['label' => 'common.nav.library', 'href' => '/preview/library'],
    ['label' => 'common.nav.world', 'href' => '/preview/world'],
    ['label' => 'common.nav.account', 'href' => '/preview/account/settings'],
    ['label' => 'common.nav.previews', 'href' => '/preview'],
];
if (!($data['isPreview'] ?? false)) {
    $navigationLinks[] = ['label' => 'auth.register.link', 'href' => '/register'];
}
$currentPath = is_string($data['currentPath'] ?? null) ? $data['currentPath'] : null;
$escapeNavigation = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
        <nav class="main-nav" id="main-navigation" aria-label="<?= $escapeNavigation($translator->t('common.nav.label')) ?>">
            <ul class="main-nav__list">
<?php foreach ($navigationLinks as $navigationLink): ?>
                <li><a href="<?= $escapeNavigation($translator->url($navigationLink['href'])) ?>"<?php if ($currentPath === $navigationLink['href']): ?> aria-current="page"<?php endif; ?>><?= $escapeNavigation($translator->t($navigationLink['label'])) ?></a></li>
<?php endforeach; ?>
            </ul>
        </nav>
