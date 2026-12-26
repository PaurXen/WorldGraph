<?php

declare(strict_types=1);

$isPreview = $data['isPreview'] ?? false;
$user = $isPreview ? null : ($data['user'] ?? null);
if ($isPreview) {
    $navigationLinks = [
        '/' => 'common.nav.start',
        '/preview/discover' => 'common.nav.discover',
        '/preview/library' => 'common.nav.library',
        '/preview/world' => 'common.nav.world',
        '/preview/account/settings' => 'common.nav.account',
        '/preview' => 'common.nav.previews',
    ];
} else {
    $navigationLinks = ['/' => 'common.nav.discover', '/preview' => 'common.nav.previews'];
    // Error pages must work without loading an account or opening a database connection.
    if (!isset($data['status'])) {
        $navigationLinks += $user === null
            ? ['/login' => 'auth.login.link', '/register' => 'auth.register.link']
            : ['/library' => 'common.nav.library'];
    }
}
$currentPath = is_string($data['currentPath'] ?? null) ? $data['currentPath'] : null;
$escapeNavigation = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
        <nav class="main-nav" id="main-navigation" aria-label="<?= $escapeNavigation($translator->t('common.nav.label')) ?>">
            <ul class="main-nav__list">
<?php foreach ($navigationLinks as $href => $label): ?>
                <li><a href="<?= $escapeNavigation($translator->url($href)) ?>"<?php if ($currentPath === $href): ?> aria-current="page"<?php endif; ?>><?= $escapeNavigation($translator->t($label)) ?></a></li>
<?php endforeach; ?>
            </ul>
        </nav>
<?php if ($user !== null): ?>
        <details class="account-menu">
            <summary aria-label="<?= $escapeNavigation($translator->t('auth.account.menu', ['name' => $user->displayName])) ?>">
                <svg class="account-menu__icon" width="44" height="44" viewBox="0 0 44 44" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="22" cy="17" r="4.5"/>
                    <path d="M13 31.5c0-4.5 4-7 9-7s9 2.5 9 7" stroke-linecap="round"/>
                </svg>
                <svg class="account-menu__chevron" width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                    <path d="M3 5l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </summary>
            <div class="account-menu__panel">
                <p><bdi><?= $escapeNavigation($user->displayName) ?></bdi></p>
<?php foreach (['/library' => 'common.nav.library', '/account/settings' => 'common.nav.account'] as $href => $label): ?>
                <a href="<?= $escapeNavigation($translator->url($href)) ?>"<?php if ($currentPath === $href): ?> aria-current="page"<?php endif; ?>><?= $escapeNavigation($translator->t($label)) ?></a>
<?php endforeach; ?>
                <form action="<?= $escapeNavigation($translator->url('/logout')) ?>" method="post">
                    <input type="hidden" name="csrf_token" value="<?= $escapeNavigation($data['token']) ?>">
                    <button type="submit"><?= $escapeNavigation($translator->t('auth.logout')) ?></button>
                </form>
            </div>
        </details>
<?php endif; ?>
