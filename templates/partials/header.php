<?php

declare(strict_types=1);

$escapeHeader = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$languagePath = $data['languagePath'] ?? $data['currentPath'] ?? '/';

?>
    <header class="site-header container" data-navigation>
        <div class="header-identity">
            <a class="brand" href="<?= $escapeHeader($translator->url('/')) ?>" aria-label="<?= $escapeHeader($translator->t('common.brand.label')) ?>">
                <svg class="brand-mark" viewBox="0 0 40 40" fill="none" aria-hidden="true">
                    <path d="M10 29 20 10l10 19H10Z" stroke="currentColor" stroke-width="1.5"/>
                    <circle cx="20" cy="10" r="4" fill="currentColor"/>
                    <circle cx="10" cy="29" r="4" fill="currentColor"/>
                    <circle cx="30" cy="29" r="4" fill="currentColor"/>
                </svg>
                <span>WorldGraph<span class="brand-dot">.</span></span>
            </a>
<?php if (!($data['isAuth'] ?? false)): ?>
            <span class="template-label"><span class="status-dot" aria-hidden="true"></span> <?= $escapeHeader($translator->t(($data['isPreview'] ?? false) === true ? 'common.badge.preview' : 'common.badge.demo')) ?></span>
<?php endif; ?>
        </div>
        <button class="button button--secondary theme-toggle" id="theme-toggle" type="button" aria-pressed="false" hidden>
            <svg class="theme-toggle__icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M16.5 12.5A7 7 0 0 1 7.5 3.5a7 7 0 1 0 9 9Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
            </svg>
            <span class="theme-toggle__label"><?= $escapeHeader($translator->t('common.theme.dark')) ?></span>
        </button>
        <button class="button button--secondary nav-toggle" id="nav-toggle" type="button" aria-controls="main-navigation" aria-expanded="false" hidden>
            <svg class="nav-toggle__icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M3 5h14M3 10h14M3 15h14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
            <span><?= $escapeHeader($translator->t('common.menu')) ?></span>
        </button>
        <div class="language-switcher" id="language-switcher" role="group" aria-label="<?= $escapeHeader($translator->t('common.language.label')) ?>">
<?php foreach (['pl' => 'PL', 'en' => 'EN'] as $language => $label): ?>
            <a href="<?= $escapeHeader($translator->switchUrl($languagePath, $language)) ?>" lang="<?= $language ?>" hreflang="<?= $language ?>" aria-label="<?= $escapeHeader($label . ' — ' . $translator->t('common.language.' . $language)) ?>"<?php if ($translator->locale() === $language): ?> aria-current="true"<?php endif; ?>><?= $label ?></a>
<?php endforeach; ?>
        </div>
<?php require __DIR__ . '/navigation.php'; ?>
    </header>
